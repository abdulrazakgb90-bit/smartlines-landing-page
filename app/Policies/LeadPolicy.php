<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

/** Incoming requests contain personal data: admins only (PRD section 3). Leads are never created from the admin. */
class LeadPolicy extends AdminOnlyPolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function addNote(User $user, Lead $lead): bool
    {
        return $user->isAdmin();
    }

    public function export(User $user): bool
    {
        return $user->isAdmin();
    }
}
