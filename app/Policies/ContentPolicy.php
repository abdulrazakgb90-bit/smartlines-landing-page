<?php

namespace App\Policies;

use App\Models\User;

/** Base for day-to-day content that editors and admins both manage. */
abstract class ContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageContent();
    }

    public function view(User $user, mixed $model): bool
    {
        return $user->canManageContent();
    }

    public function create(User $user): bool
    {
        return $user->canManageContent();
    }

    public function update(User $user, mixed $model): bool
    {
        return $user->canManageContent();
    }

    public function delete(User $user, mixed $model): bool
    {
        return $user->canManageContent();
    }

    /** Saving a new manual order for the whole list. */
    public function reorder(User $user): bool
    {
        return $user->canManageContent();
    }
}
