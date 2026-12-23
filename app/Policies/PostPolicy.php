<?php

namespace App\Policies;

use App\Enums\Visibility;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /** Admins may read everything (moderation). */
    public function before(User $user, string $ability): ?bool
    {
        return $ability === 'view' && $user->isAdmin() ? true : null;
    }

    public function view(User $user, Post $post): bool
    {
        if ($post->user_id === $user->id) {
            return true;
        }
        if (in_array($post->user_id, $user->hiddenIds())) {
            return false;
        }
        if ($post->group_id !== null) {
            return $post->group->memberships()->where('user_id', $user->id)->exists();
        }

        return match ($post->visibility) {
            Visibility::Public => true,
            Visibility::Friends => $user->isFriendsWith($post->user),
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    /** Only the author can edit a post. */
    public function update(User $user, Post $post): bool
    {
        return $post->user_id === $user->id;
    }

    /** The author, or an admin moderating content, can delete a post. */
    public function delete(User $user, Post $post): bool
    {
        return $post->user_id === $user->id || $user->isAdmin()
            || ($post->group_id !== null && $user->can('manage', $post->group));
    }
}
