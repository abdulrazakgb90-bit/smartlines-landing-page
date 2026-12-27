<?php

namespace App\Http\Requests\Admin;

use App\Models\Setting;
use App\Rules\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;

class ContactSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Applied by the route's `can:` middleware.
    }

    protected function prepareForValidation(): void
    {
        $number = $this->input('whatsapp_number');

        $this->merge([
            // Accepts +966 50 123 4567, 00966..., 0501234567 and Arabic digits; stored as digits only (wa.me form).
            'whatsapp_number' => is_string($number) ? MobileNumber::normalize($number) : $number,
            'email' => is_string($this->input('email')) ? trim($this->input('email')) : $this->input('email'),
            'recipient_email' => is_string($this->input('recipient_email')) ? (trim($this->input('recipient_email')) ?: null) : null,
            'address' => collect((array) $this->input('address', []))->filter(fn ($l) => is_string($l) && trim($l) !== '')->map(fn ($l) => trim($l))->values()->all(),
            'socials' => collect((array) $this->input('socials', []))->map(fn ($u) => is_string($u) && trim($u) !== '' ? trim($u) : null)->all(),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $icons = array_column((array) Setting::get('social', 'items', []), 'icon');

        return [
            'whatsapp_number' => ['required', 'string', new MobileNumber],
            'whatsapp_message' => ['required', 'string', 'max:300'],
            'whatsapp_label' => ['required', 'string', 'max:60'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'recipient_email' => ['nullable', 'string', 'email', 'max:150'],
            'address' => ['required', 'array', 'min:1', 'max:5'],
            'address.*' => ['string', 'max:150'],
            'socials' => ['array'],
            'socials.*' => ['nullable', 'string', 'max:300', 'url:http,https'],
            // Only the networks that already exist can be filled in.
        ] + collect(array_keys((array) $this->input('socials', [])))
            ->reject(fn ($k) => in_array($k, $icons, true))
            ->mapWithKeys(fn ($k) => ["socials.{$k}" => ['prohibited']])->all();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return (array) __('admin.settings.fields');
    }
}
