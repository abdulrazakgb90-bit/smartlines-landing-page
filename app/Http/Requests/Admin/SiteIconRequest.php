<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class SiteIconRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Applied by the route's `can:` middleware.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'icon' => ['required', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(2 * 1024), 'mimetypes:image/jpeg,image/png,image/webp'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['icon.max' => __('admin.settings.icon_errors.too_heavy')];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['icon' => __('validation.attributes.icon')];
    }
}
