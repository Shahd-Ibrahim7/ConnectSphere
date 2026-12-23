<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function manage(User $user, Group $group): bool
    {
        return $group->memberships()->where(['user_id' => $user->id, 'role' => 'admin'])->exists();
    }
}
