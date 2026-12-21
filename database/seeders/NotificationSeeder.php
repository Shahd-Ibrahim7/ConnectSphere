<?php

namespace Database\Seeders;

use App\Enums\GroupRole;
use App\Enums\NotificationType;
use App\Models\Comment;
use App\Models\Friendship;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Notification;
use App\Models\Post;
use App\Models\Reaction;
use Illuminate\Support\Carbon;

/**
 * ~255 notifications, every one derived from a real event already in the database
 * (a reaction, comment, friend request, group join...), addressed to the right recipient.
 */
class NotificationSeeder extends BaseSeeder
{
    public function run(): void
    {
        $now = self::now();
        $yasmin = self::id('yasmin');

        // ---- the demo user's five unread notifications (match the Phase 1 UI) ----
        $post = Post::query()->where('user_id', $yasmin)->where('body', 'like', 'Moodboard for the new ConnectSphere%')->first();
        $sarahReaction = Reaction::query()->where('post_id', $post->id)->where('user_id', self::id('sarah'))->first();
        $dinaComment = Comment::query()->where('post_id', $post->id)->where('user_id', self::id('dina'))->where('body', 'Love this layout!')->first();
        $hanaComment = Comment::query()->where('post_id', $post->id)->where('user_id', self::id('hana'))->first();
        $karimRequest = Friendship::between(self::id('karim'), $yasmin);
        $cyber = Group::query()->where('slug', 'cyber-defenders')->first();

        $this->make($yasmin, self::id('sarah'), NotificationType::Reaction, Carbon::parse($sarahReaction->created_at), ['post_id' => $post->id], false);
        $this->make($yasmin, self::id('dina'), NotificationType::Comment, Carbon::parse($dinaComment->created_at), ['post_id' => $post->id, 'comment_id' => $dinaComment->id], false);
        $this->make($yasmin, self::id('karim'), NotificationType::FriendRequest, Carbon::parse($karimRequest->created_at), ['friendship_id' => $karimRequest->id], false);
        $this->make($yasmin, self::id('hana'), NotificationType::Mention, Carbon::parse($hanaComment->created_at), ['post_id' => $post->id, 'comment_id' => $hanaComment->id], false);
        $this->make($yasmin, self::id('mostafa'), NotificationType::GroupInvite, $now->copy()->subHours(5), ['group_id' => $cyber->id], false);
        $omarReaction = Reaction::query()->where('post_id', $post->id)->where('user_id', self::id('omar'))->first();
        $this->make($yasmin, self::id('omar'), NotificationType::Reaction, Carbon::parse($omarReaction->created_at), ['post_id' => $post->id], true);

        // ---- reactions: ~80 ----
        $reactions = Reaction::query()->with('post:id,user_id')->get()->filter(fn ($r) => $r->post->user_id !== $r->user_id && $r->post->user_id !== $yasmin);
        foreach (self::sample($reactions->all(), 80) as $r) {
            $this->make($r->post->user_id, $r->user_id, NotificationType::Reaction, Carbon::parse($r->created_at)->addSeconds(2), ['post_id' => $r->post_id]);
        }

        // ---- comments: ~70 (and replies notify the post owner too) ----
        $comments = Comment::query()->with('post:id,user_id')->get()->filter(fn ($c) => $c->post->user_id !== $c->user_id && $c->post->user_id !== $yasmin);
        foreach (self::sample($comments->all(), 70) as $c) {
            $this->make($c->post->user_id, $c->user_id, NotificationType::Comment, Carbon::parse($c->created_at)->addSeconds(2), ['post_id' => $c->post_id, 'comment_id' => $c->id]);
        }

        // ---- friend requests: one per pending request not already covered (~42) ----
        foreach (Friendship::query()->pending()->get() as $f) {
            $recipient = $f->requester_id === $f->user_one_id ? $f->user_two_id : $f->user_one_id;
            if ($recipient === $yasmin && $f->requester_id === self::id('karim')) {
                continue; // already created above
            }
            if ($recipient === $yasmin) {
                continue; // keep yasmin's unread count exactly as in the demo
            }
            $this->make($recipient, $f->requester_id, NotificationType::FriendRequest, Carbon::parse($f->created_at)->addSeconds(1), ['friendship_id' => $f->id]);
        }

        // ---- friend accepted: ~30 (recipient = the person who sent the request) ----
        $accepted = Friendship::query()->accepted()->where('requester_id', '<>', $yasmin)->get()->filter(fn ($f) => $f->user_one_id !== $yasmin && $f->user_two_id !== $yasmin);
        foreach (self::sample($accepted->all(), 30) as $f) {
            $actor = $f->requester_id === $f->user_one_id ? $f->user_two_id : $f->user_one_id;
            $this->make($f->requester_id, $actor, NotificationType::FriendAccept, Carbon::parse($f->responded_at)->addSeconds(1), ['friendship_id' => $f->id]);
        }

        // ---- someone joined your group: 12 ----
        $joins = GroupMember::query()->with('group:id,created_by')->where('role', GroupRole::Member->value)->get();
        foreach (self::sample($joins->all(), 12) as $m) {
            $this->make($m->group->created_by, $m->user_id, NotificationType::GroupJoin, Carbon::parse($m->joined_at)->addSeconds(1), ['group_id' => $m->group_id]);
        }

        // ---- group invites from admins to non-members: 7 more ----
        $groups = Group::query()->with('memberships')->get();
        $made = 0;
        foreach ($groups as $g) {
            if ($made >= 7) {
                break;
            }
            $adminIds = $g->memberships->where('role', GroupRole::Admin)->pluck('user_id')->all();
            $memberIds = $g->memberships->pluck('user_id')->all();
            $friendsOfAdmin = self::friendMap()[self::pick($adminIds)] ?? [];
            $candidates = array_values(array_diff($friendsOfAdmin, $memberIds, [$yasmin]));
            if ($candidates) {
                $actor = self::pick($adminIds);
                $this->make(self::pick($candidates), $actor, NotificationType::GroupInvite, self::between(self::now()->copy()->subDays(10), self::now()->copy()->subHours(1)), ['group_id' => $g->id]);
                $made++;
            }
        }

        // ---- mentions: 10 (someone mentioned in a comment thread) ----
        foreach (self::sample(Comment::query()->get()->all(), 10) as $c) {
            $audience = self::friendMap()[$c->user_id] ?? [];
            $audience = array_values(array_diff($audience, [$c->user_id, $yasmin]));
            if ($audience) {
                $this->make(self::pick($audience), $c->user_id, NotificationType::Mention, Carbon::parse($c->created_at)->addSeconds(3), ['post_id' => $c->post_id, 'comment_id' => $c->id]);
            }
        }
    }

    /**
     * @param  array<string,int>  $refs  the subject columns required by the CHECK constraint
     * @param  bool|null  $read  null = decide by age (old notifications are mostly read)
     */
    private function make(int $recipient, int $actor, NotificationType $type, Carbon $at, array $refs, ?bool $read = null): void
    {
        $now = self::now();
        $at = $at->greaterThan($now) ? $now->copy()->subMinute() : $at;
        $read ??= self::chance($at->lessThan($now->copy()->subDays(3)) ? 0.88 : 0.35);

        Notification::factory()->create([
            'user_id' => $recipient, 'actor_id' => $actor, 'type' => $type,
            'post_id' => $refs['post_id'] ?? null, 'comment_id' => $refs['comment_id'] ?? null,
            'friendship_id' => $refs['friendship_id'] ?? null, 'group_id' => $refs['group_id'] ?? null,
            'read_at' => $read ? self::between($at, $now) : null, 'created_at' => $at, 'updated_at' => $at,
        ]);
    }
}
