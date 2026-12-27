<?php

namespace App\Policies;

use App\Models\User;

/** Base for resources only admins may touch. Guests never reach here (no user = denied). */
abstract class AdminOnlyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, mixed $model): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, mixed $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, mixed $model): bool
    {
        return $user->isAdmin();
    }

    /** Saving a new manual order for the whole list. */
    public function reorder(User $user): bool
    {
        return $user->isAdmin();
    }
}
