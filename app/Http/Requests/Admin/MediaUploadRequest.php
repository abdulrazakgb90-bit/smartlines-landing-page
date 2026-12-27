<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class MediaUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Applied by the route's `can:` middleware.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:10'],
            // Type is checked on the real content (not the file name): JPEG, PNG or WebP only. No SVG until it can be sanitised.
            'items.*.file' => ['required', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(5 * 1024), 'mimetypes:image/jpeg,image/png,image/webp'],
            'items.*.alt' => ['required', 'string', 'min:2', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['items.*.file' => __('validation.attributes.file'), 'items.*.alt' => __('validation.attributes.alt')];
    }
}
