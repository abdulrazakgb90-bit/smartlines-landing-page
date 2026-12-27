<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/**
 * Editors edit, publish and restore pages. Creating or deleting a page changes
 * the site structure (and its URLs), so that stays with admins.
 */
class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageContent();
    }

    public function view(User $user, Page $page): bool
    {
        return $user->canManageContent();
    }

    public function update(User $user, Page $page): bool
    {
        return $user->canManageContent();
    }

    public function publish(User $user, Page $page): bool
    {
        return $user->canManageContent();
    }

    public function restoreRevision(User $user, Page $page): bool
    {
        return $user->canManageContent();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->isAdmin();
    }
}
