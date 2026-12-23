<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Friendship;
use App\Models\Notification;
use App\Models\Reaction;
use App\Models\User;

/** Turns model events into notification rows. Nobody is notified about their own action. */
class Notify
{
    public static function register(): void
    {
        Comment::created(function (Comment $c) {
            // The parent author (reply) and the post author, once each, only if they may still see the post.
            $ids = array_unique(array_filter([$c->parent?->user_id, $c->post->user_id]));
            foreach (User::findMany($ids) as $user) {
                if ($user->can('view', $c->post)) {
                    self::send($user->id, $c->user_id, 'comment', ['post_id' => $c->post_id, 'comment_id' => $c->id]);
                }
            }
        });

        Reaction::created(function (Reaction $r) {
            self::send($r->post->user_id, $r->user_id, 'reaction', ['post_id' => $r->post_id]);
        });

        Friendship::saved(function (Friendship $f) {
            if (! $f->wasRecentlyCreated && ! $f->wasChanged(['status', 'requester_id'])) {
                return;
            }
            $status = $f->status instanceof \BackedEnum ? $f->status->value : $f->status;
            $other = $f->requester_id === $f->user_one_id ? $f->user_two_id : $f->user_one_id;
            // An answered or replaced request is no longer actionable.
            Notification::where('friendship_id', $f->id)->delete();
            if ($status === 'pending') {
                self::send($other, $f->requester_id, 'friend_request', ['friendship_id' => $f->id]);
            } elseif ($status === 'accepted') {
                self::send($f->requester_id, $other, 'friend_accept', ['friendship_id' => $f->id]);
            }
        });
    }

    private static function send(int $to, int $actor, string $type, array $target): void
    {
        if ($to !== $actor && ! in_array($actor, User::find($to)->hiddenIds())) {
            // Re-reacting does not stack duplicate unread rows.
            Notification::firstOrCreate(['user_id' => $to, 'actor_id' => $actor, 'type' => $type, 'read_at' => null] + $target);
        }
    }
}
