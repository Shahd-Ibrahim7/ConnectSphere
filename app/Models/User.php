<?php

namespace App\Models;

use App\Enums\FriendshipStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements \Illuminate\Contracts\Auth\MustVerifyEmail
{
    use \Illuminate\Notifications\RoutesNotifications; // mail only; the app has its own notifications table

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $fillable = ['name', 'username', 'email', 'password', 'role', 'is_active', 'last_seen_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    // ---- Profile & content ----

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    /** Ids hidden from me: people I blocked and people who blocked me. */
    public function hiddenIds(): array
    {
        return \Illuminate\Support\Facades\DB::table('user_blocks')->where('blocker_id', $this->id)->pluck('blocked_id')
            ->merge(\Illuminate\Support\Facades\DB::table('user_blocks')->where('blocked_id', $this->id)->pluck('blocker_id'))->all();
    }

    public function stories(): HasMany
    {
        return $this->hasMany(Story::class);
    }

    public function bookmarks(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'bookmarks')->withPivot('created_at');
    }

    public function sharedPosts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_shares')->withPivot('created_at');
    }

    // ---- Friendships (one row per pair, see Friendship) ----

    public function friendshipRows(): Builder
    {
        return Friendship::query()->involving($this);
    }

    public function friendsAsUserOne(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'friendships', 'user_one_id', 'user_two_id')
            ->wherePivot('status', FriendshipStatus::Accepted->value)->withPivot('responded_at');
    }

    public function friendsAsUserTwo(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'friendships', 'user_two_id', 'user_one_id')
            ->wherePivot('status', FriendshipStatus::Accepted->value)->withPivot('responded_at');
    }

    /** All accepted friends (both directions of the stored pair merged). */
    public function friends(): Collection
    {
        return $this->friendsAsUserOne->merge($this->friendsAsUserTwo)->unique('id')->values();
    }

    /** @return list<int> */
    public function friendIds(): array
    {
        return Friendship::query()->accepted()->involving($this)->get(['user_one_id', 'user_two_id'])
            ->map(fn (Friendship $f) => $f->user_one_id === $this->id ? $f->user_two_id : $f->user_one_id)
            ->all();
    }

    public function isFriendsWith(User $other): bool
    {
        return Friendship::between($this, $other)?->status === FriendshipStatus::Accepted;
    }

    public function incomingFriendRequests(): Builder
    {
        return Friendship::query()->pending()->involving($this)->where('requester_id', '<>', $this->id);
    }

    public function outgoingFriendRequests(): Builder
    {
        return Friendship::query()->pending()->where('requester_id', $this->id);
    }

    // ---- Groups, messaging, notifications ----

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members')->withPivot('role', 'joined_at');
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')->withPivot('joined_at', 'last_read_at');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
