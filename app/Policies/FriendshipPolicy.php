<?php

namespace App\Policies;

use App\Models\Friendship;
use App\Models\User;

/**
 * Who may do what to a friendship row. The service re-checks the *state* (pending/accepted)
 * inside a transaction; the policy answers "is this person involved in the right role?".
 */
class FriendshipPolicy
{
    private function involved(User $user, Friendship $f): bool
    {
        return in_array($user->id, [$f->user_one_id, $f->user_two_id], true);
    }

    /** Only the receiver can accept or decline. */
    public function respond(User $user, Friendship $f): bool
    {
        return $this->involved($user, $f) && $f->requester_id !== $user->id;
    }

    /** Only the sender can cancel their own pending request. */
    public function cancel(User $user, Friendship $f): bool
    {
        return $f->requester_id === $user->id;
    }

    /** Either friend can end the friendship. */
    public function remove(User $user, Friendship $f): bool
    {
        return $this->involved($user, $f);
    }
}
