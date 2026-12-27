<?php

namespace App\Http\Requests\Admin;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Support\Slug;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Applied by the route's `can:` middleware.
    }

    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));

        $this->merge([
            'slug' => $slug !== '' ? Str::lower($slug) : Slug::make((string) $this->input('title')),
            'category_id' => $this->input('category_id') ?: null,
            'cover_id' => $this->input('cover_id') ?: null,
            'published_at' => $this->input('published_at') ?: null,
            'tags' => collect($this->input('tags', []))
                ->filter(fn ($t) => is_string($t) && trim($t) !== '')
                ->map(fn (string $t) => trim(preg_replace('/\s+/u', ' ', $t)))
                ->unique(fn (string $t) => Str::lower($t))
                ->values()->all(),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Post|null $post */
        $post = $this->route('post');

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u', Rule::unique('posts', 'slug')->ignore($post)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:200000'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'cover_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'tags' => ['array', 'max:15'],
            'tags.*' => ['string', 'max:50'],
            'status' => ['required', Rule::enum(PostStatus::class)],
            // Wall-clock time in Riyadh, as typed in the form: `2026-12-30T09:30`.
            'published_at' => ['nullable', 'date_format:Y-m-d\TH:i', Rule::requiredIf(fn () => $this->input('status') === PostStatus::Scheduled->value)],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || $this->input('status') !== PostStatus::Scheduled->value) {
                return;
            }

            /** @var Post|null $post */
            $post = $this->route('post');
            $unchanged = $post?->status === PostStatus::Scheduled
                && $post->published_at?->setTimezone(config('site.timezone'))->format('Y-m-d\TH:i') === $this->input('published_at');

            if (! $unchanged && $this->publishAt()?->lte(now())) {
                $validator->errors()->add('published_at', __('validation.published_at_future'));
            }
        }];
    }

    /** The publish time in the app timezone, read from the Riyadh wall-clock the form sent. */
    public function publishAt(): ?CarbonImmutable
    {
        $value = $this->input('published_at');

        return $value ? CarbonImmutable::createFromFormat('Y-m-d\TH:i', $value, config('site.timezone'))->setTimezone(config('app.timezone')) : null;
    }
}
