<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Save, publish and restore all carry the version the editor loaded; publish may add a note. */
class PageDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route's can: middleware decides; this only has to let the request through.
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'blocks' => [$this->isMethod('PUT') ? 'required' : 'prohibited', 'array'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['version' => 'رقم النسخة', 'blocks' => 'الأقسام', 'note' => 'الملاحظة'];
    }
}
