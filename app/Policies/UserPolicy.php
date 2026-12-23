<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /** A profile can only be edited by its owner. */
    public function update(User $user, User $profileOwner): bool
    {
        return $user->is($profileOwner);
    }

    public function befriend(User $user, User $other): bool
    {
        return ! $user->is($other) && $other->is_active;
    }
}
