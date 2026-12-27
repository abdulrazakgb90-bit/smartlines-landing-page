<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class MediaUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Applied by the route's `can:` middleware.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['alt' => ['required', 'string', 'min:2', 'max:255']];
    }
}
