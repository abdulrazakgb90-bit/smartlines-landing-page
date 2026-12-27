<?php

namespace App\Http\Requests\Admin;

use App\Models\Redirect;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RedirectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Applied by the route's `can:` middleware.
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'from_path' => '/'.ltrim(trim((string) $this->input('from_path')), '/'),
            'to_path' => trim((string) $this->input('to_path')),
            'status_code' => $this->input('status_code') ?: 301,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Redirect|null $redirect */
        $redirect = $this->route('redirect');

        return [
            // A path on this site, without a query string or fragment. Never the admin or the auth screens.
            'from_path' => ['required', 'string', 'max:255', 'regex:~^/[^?#\s]*$~', 'not_regex:~^/(admin|settings|login|logout|two-factor|user|up)(/|$)~i', Rule::unique('redirects', 'from_path')->ignore($redirect)],
            // A path on this site, or a full http(s) address.
            'to_path' => ['required', 'string', 'max:2048', 'regex:~^(/(?!/)\S*|https?://\S+)$~i'],
            'status_code' => ['required', Rule::in([301, 302])],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $from = Redirect::normalise($this->input('from_path'));
            $to = $this->input('to_path');

            // Pointing at itself, or at a path that points straight back, would loop forever.
            if (! str_starts_with($to, 'http') && Redirect::normalise(strtok($to, '?#') ?: '/') === $from) {
                $validator->errors()->add('to_path', __('validation.redirect_loop'));

                return;
            }

            $back = Redirect::query()->where('is_active', true)->get()
                ->first(fn (Redirect $r) => Redirect::normalise($r->from_path) === Redirect::normalise(strtok($to, '?#') ?: '/') && Redirect::normalise($r->to_path) === $from);

            if ($back) {
                $validator->errors()->add('to_path', __('validation.redirect_loop'));
            }
        }];
    }
}
