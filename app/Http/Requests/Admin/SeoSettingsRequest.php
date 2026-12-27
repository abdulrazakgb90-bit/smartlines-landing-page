<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Site-wide SEO defaults. The analytics field takes an ID only (a GA4 measurement ID or a Tag
 * Manager container ID); the page builds the snippet itself, so no script text is ever stored.
 */
class SeoSettingsRequest extends FormRequest
{
    public const ANALYTICS_PATTERN = '/^(G-[A-Z0-9]{4,14}|GTM-[A-Z0-9]{4,10})$/';

    public function authorize(): bool
    {
        return true; // Applied by the route's `can:` middleware.
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'analytics_id' => strtoupper(trim((string) $this->input('analytics_id'))),
            'default_og_image_id' => $this->input('default_og_image_id') ?: null,
            'twitter_site' => ltrim(trim((string) $this->input('twitter_site')), '@'),
            'robots_disallow' => collect(preg_split('/\R/u', (string) $this->input('robots_disallow')) ?: [])
                ->map(fn ($l) => trim($l))->filter()->values()->all(),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'default_description' => ['nullable', 'string', 'max:300'],
            'default_og_image_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'twitter_site' => ['nullable', 'string', 'max:15', 'regex:/^[A-Za-z0-9_]+$/'],
            'analytics_id' => ['nullable', 'string', 'regex:'.self::ANALYTICS_PATTERN],
            'robots_block_all' => ['required', 'boolean'],
            'robots_disallow' => ['array', 'max:50'],
            'robots_disallow.*' => ['string', 'max:200', 'regex:~^/[^\s#]*$~'],
        ];
    }
}
