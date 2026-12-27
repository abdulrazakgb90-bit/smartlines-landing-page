<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy extends AdminOnlyPolicy
{
    /** An admin cannot delete their own account (it would lock the site out). */
    public function delete(User $user, mixed $model): bool
    {
        return $user->isAdmin() && ! $user->is($model);
    }
}
