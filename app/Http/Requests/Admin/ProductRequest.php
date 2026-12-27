<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Applied by the route's `can:` middleware.
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['external_url' => $this->input('external_url') ?: null, 'image_id' => $this->input('image_id') ?: null]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            // The slug is the public URL: set once, never changed after creation.
            'slug' => $product ? ['prohibited'] : ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('products', 'slug')],
            'name' => ['required', 'string', 'max:120'],
            'name_latin' => ['required', 'string', 'max:120'],
            'icon' => ['nullable', 'string', 'max:600', 'regex:/^[MmLlHhVvCcSsQqTtAaZz0-9\s.,\-]+$/'],
            'glow' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'card_summary' => ['nullable', 'string', 'max:500'],
            'list_summary' => ['nullable', 'string', 'max:1000'],
            'external_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'image_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'is_visible' => ['required', 'boolean'],
        ];
    }
}
