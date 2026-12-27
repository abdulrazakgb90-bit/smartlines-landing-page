<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SeoMetaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Applied by the route's `can:` middleware.
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'canonical_url' => $this->input('canonical_url') ?: null,
            'og_image_id' => $this->input('og_image_id') ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:300'],
            'canonical_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'no_index' => ['required', 'boolean'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:300'],
            'og_image_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
        ];
    }
}
