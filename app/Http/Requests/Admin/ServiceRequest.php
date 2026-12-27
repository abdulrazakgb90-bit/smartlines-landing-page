<?php

namespace App\Http\Requests\Admin;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    public const ARTS = ['team', 'chart', 'idea', 'dashboard', 'shield', 'phone'];

    public function authorize(): bool
    {
        return true; // Applied by the route's `can:` middleware.
    }

    protected function prepareForValidation(): void
    {
        $bullets = $this->input('bullets');

        $this->merge([
            'art' => $this->input('art') ?: null,
            'bullets' => is_array($bullets) ? array_values(array_filter($bullets, fn ($b) => $b !== null && (! is_string($b) || trim($b) !== ''))) : $bullets,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Service|null $service */
        $service = $this->route('service');

        return [
            'slug' => $service ? ['prohibited'] : ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('services', 'slug')],
            'name' => ['required', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'bullets' => ['nullable', 'array', 'max:12'],
            'bullets.*' => ['string', 'max:255'],
            'art' => ['nullable', Rule::in(self::ARTS)],
            'is_visible' => ['required', 'boolean'],
        ];
    }
}
