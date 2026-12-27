<?php

namespace App\Http\Requests;

use App\Blocks\BlockContext;
use App\Enums\ContactMethod;
use App\Rules\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'phone' => is_string($this->phone) ? MobileNumber::normalize($this->phone) : $this->phone,
            'email' => is_string($this->email) ? trim($this->email) : $this->email,
            'interest' => $this->interest ?: null,
            'contact_method' => $this->contact_method ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $interests = array_column(app(BlockContext::class)->productsAndServices(), 'value');

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', new MobileNumber],
            'email' => ['required', 'string', 'email', 'max:150'],
            'company' => ['required', 'string', 'max:150'],
            'interest' => ['nullable', 'string', Rule::in($interests)],
            'contact_method' => ['nullable', Rule::enum(ContactMethod::class)],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
            'privacy' => ['accepted'],
            // Honeypot: real visitors never see or fill it.
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return __('contact.attributes');
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $m = __('contact.messages');

        return [
            'required' => $m['required'],
            'string' => $m['string'],
            'max' => $m['max'],
            'min' => $m['min'],
            'email' => $m['email'],
            'in' => $m['in'],
            'enum' => $m['in'],
            'privacy.accepted' => $m['privacy_accepted'],
        ];
    }

    public function isBot(): bool
    {
        return filled($this->input('website'));
    }
}
