<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Applied by the route's `can:` middleware.
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['url' => $this->input('url') ?: null, 'image_id' => $this->input('image_id') ?: null]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'type' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'is_visible' => ['required', 'boolean'],
            'is_placeholder' => ['required', 'boolean'],
        ];
    }
}
