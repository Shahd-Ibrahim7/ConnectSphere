<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function update(User $user, Comment $comment): bool
    {
        return $user->id === $comment->user_id && $user->can('view', $comment->post);
    }

    public function delete(User $user, Comment $comment): bool
    {
        return in_array($user->id, [$comment->user_id, $comment->post->user_id]) || $user->isAdmin();
    }
}
