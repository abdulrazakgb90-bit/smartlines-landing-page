<?php

namespace App\Http\Requests\Admin;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Search and filters shared by the leads list and the CSV export, so both always agree. */
class LeadFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Applied by the route's `can:` middleware.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(LeadStatus::class)],
            'interest' => ['nullable', 'string', 'max:60'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /** @return Builder<Lead> */
    public function leads(): Builder
    {
        $filters = $this->safe();

        return Lead::query()
            ->when(filled($filters['q'] ?? null), function (Builder $query) use ($filters) {
                // `!` is the escape character, so a typed % or _ is searched literally (works on MySQL and SQLite).
                $term = '%'.strtr(trim($filters['q']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

                $query->where(function (Builder $q) use ($term) {
                    foreach (['name', 'phone', 'email', 'company', 'message'] as $column) {
                        $q->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$term]);
                    }
                });
            })
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(filled($filters['interest'] ?? null), fn (Builder $q) => $q->where('interest', $filters['interest']))
            ->when(filled($filters['from'] ?? null), fn (Builder $q) => $q->where('created_at', '>=', $filters['from'].' 00:00:00'))
            ->when(filled($filters['to'] ?? null), fn (Builder $q) => $q->where('created_at', '<=', $filters['to'].' 23:59:59'))
            ->latest('id');
    }
}
