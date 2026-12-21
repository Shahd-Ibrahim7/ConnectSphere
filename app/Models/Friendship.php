<?php

namespace App\Models;

use App\Enums\FriendshipStatus;
use Database\Factories\FriendshipFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per unordered pair of users: user_one_id < user_two_id (enforced by a CHECK).
 * Always create rows through request() so the ordering is handled for you.
 */
class Friendship extends Model
{
    /** @use HasFactory<FriendshipFactory> */
    use HasFactory;

    protected $fillable = ['user_one_id', 'user_two_id', 'requester_id', 'status', 'responded_at'];

    protected function casts(): array
    {
        return ['status' => FriendshipStatus::class, 'responded_at' => 'datetime'];
    }

    public function userOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_one_id');
    }

    public function userTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_two_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function otherUser(User $me): User
    {
        return $this->user_one_id === $me->id ? $this->userTwo : $this->userOne;
    }

    public function scopeInvolving(Builder $q, User|int $user): Builder
    {
        $id = $user instanceof User ? $user->id : $user;

        return $q->where(fn (Builder $w) => $w->where('user_one_id', $id)->orWhere('user_two_id', $id));
    }

    public function scopeAccepted(Builder $q): Builder
    {
        return $q->where('status', FriendshipStatus::Accepted->value);
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', FriendshipStatus::Pending->value);
    }

    public static function between(User|int $a, User|int $b): ?self
    {
        [$one, $two] = self::order($a, $b);

        return self::query()->where('user_one_id', $one)->where('user_two_id', $two)->first();
    }

    /** Sends a request, or re-opens a declined one (the pair row is reused, never duplicated). */
    public static function request(User|int $from, User|int $to): self
    {
        $fromId = $from instanceof User ? $from->id : $from;
        [$one, $two] = self::order($from, $to);
        $row = self::query()->firstOrNew(['user_one_id' => $one, 'user_two_id' => $two]);
        $row->fill(['requester_id' => $fromId, 'status' => FriendshipStatus::Pending, 'responded_at' => null])->save();

        return $row;
    }

    public function accept(): self
    {
        $this->forceFill(['status' => FriendshipStatus::Accepted, 'responded_at' => now()])->save();

        return $this;
    }

    public function decline(): self
    {
        $this->forceFill(['status' => FriendshipStatus::Declined, 'responded_at' => now()])->save();

        return $this;
    }

    /** @return array{int,int} [lower id, higher id] */
    public static function order(User|int $a, User|int $b): array
    {
        $a = $a instanceof User ? $a->id : $a;
        $b = $b instanceof User ? $b->id : $b;

        return $a < $b ? [$a, $b] : [$b, $a];
    }
}
