<?php

namespace App\Models;

use App\Enums\ContactMethod;
use App\Enums\LeadStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property LeadStatus $status
 * @property ContactMethod|null $contact_method
 */
#[Fillable(['name', 'phone', 'email', 'company', 'interest', 'contact_method', 'message', 'status', 'privacy_accepted_at', 'ip_address', 'user_agent'])]
class Lead extends Model
{
    protected function casts(): array
    {
        return [
            'status' => LeadStatus::class,
            'contact_method' => ContactMethod::class,
            'privacy_accepted_at' => 'datetime',
        ];
    }

    /** @return HasMany<LeadNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(LeadNote::class)->latest();
    }
}
