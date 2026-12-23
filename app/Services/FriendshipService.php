<?php

namespace App\Services;

use App\Enums\FriendshipStatus;
use App\Exceptions\FriendshipException;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * All friendship rules live here. One row per pair (see the Friendship model); every
 * state change happens inside a transaction on the locked pair row.
 */
class FriendshipService
{
    public const NONE = 'none';

    public const FRIENDS = 'friends';

    public const SENT = 'sent';

    public const RECEIVED = 'received';

    /**
     * Sends a friend request. If the other person already asked you, the two requests are
     * treated as agreement and the friendship is accepted.
     */
    public function request(User $from, User $to): Friendship
    {
        if ($from->is($to)) {
            throw new FriendshipException('You cannot send a friend request to yourself.');
        }
        if (! $to->is_active || in_array($to->id, $from->hiddenIds())) {
            throw new FriendshipException('This account is not available.');
        }

        try {
            return DB::transaction(function () use ($from, $to) {
                $row = Friendship::query()->lockForUpdate()
                    ->where('user_one_id', min($from->id, $to->id))->where('user_two_id', max($from->id, $to->id))->first();

                if ($row === null) {
                    return Friendship::request($from, $to);
                }
                if ($row->status === FriendshipStatus::Accepted) {
                    throw new FriendshipException('You are already friends.');
                }
                if ($row->status === FriendshipStatus::Pending) {
                    if ($row->requester_id === $from->id) {
                        throw new FriendshipException('Your friend request is already waiting for a response.');
                    }

                    return $row->accept(); // they already asked you
                }

                return Friendship::request($from, $to); // declined earlier: re-open the same row
            });
        } catch (QueryException $e) {
            // two requests at the same instant: the UNIQUE(pair) index lets only one row through
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new FriendshipException('Your friend request is already waiting for a response.');
            }
            throw $e;
        }
    }

    public function accept(Friendship $friendship, User $actor): Friendship
    {
        return $this->respond($friendship, $actor, true);
    }

    public function decline(Friendship $friendship, User $actor): Friendship
    {
        return $this->respond($friendship, $actor, false);
    }

    /** The sender takes their pending request back; the row is removed so they can ask again later. */
    public function cancel(Friendship $friendship, User $actor): void
    {
        DB::transaction(function () use ($friendship, $actor) {
            $row = Friendship::query()->lockForUpdate()->findOrFail($friendship->id);
            if ($row->status !== FriendshipStatus::Pending || $row->requester_id !== $actor->id) {
                throw new FriendshipException('There is no pending request of yours to cancel.');
            }
            $row->delete();
        });
    }

    /** Either friend can end an accepted friendship. */
    public function remove(Friendship $friendship, User $actor): void
    {
        DB::transaction(function () use ($friendship, $actor) {
            $row = Friendship::query()->lockForUpdate()->findOrFail($friendship->id);
            if ($row->status !== FriendshipStatus::Accepted || ! in_array($actor->id, [$row->user_one_id, $row->user_two_id], true)) {
                throw new FriendshipException('You are not friends with this person.');
            }
            $row->delete();
        });
    }

    private function respond(Friendship $friendship, User $actor, bool $accept): Friendship
    {
        return DB::transaction(function () use ($friendship, $actor, $accept) {
            $row = Friendship::query()->lockForUpdate()->findOrFail($friendship->id);
            if ($row->status !== FriendshipStatus::Pending) {
                throw new FriendshipException('This request has already been answered.');
            }
            if ($row->requester_id === $actor->id || ! in_array($actor->id, [$row->user_one_id, $row->user_two_id], true)) {
                throw new FriendshipException('Only the person who received the request can answer it.');
            }

            return $accept ? $row->accept() : $row->decline();
        });
    }

    // ---- lookups used by the pages ----

    /** @return Collection<int,User> accepted friends, newest friendship first */
    public function friends(User $user, ?int $limit = null): Collection
    {
        $rows = Friendship::query()->accepted()->involving($user)->orderByDesc('responded_at')->when($limit, fn ($q) => $q->limit($limit))->get();
        $ids = $rows->map(fn (Friendship $f) => $f->user_one_id === $user->id ? $f->user_two_id : $f->user_one_id);
        $users = User::query()->with('profile')->whereIn('id', $ids)->get()->keyBy('id');

        return $ids->map(fn ($id) => $users[$id] ?? null)->filter()->values();
    }

    /** @return Collection<int,Friendship> pending requests addressed to the user, with the sender loaded */
    public function incoming(User $user): Collection
    {
        return $user->incomingFriendRequests()->with('requester.profile')->latest()->get();
    }

    /** @return Collection<int,Friendship> pending requests the user sent, with the receiver loaded */
    public function outgoing(User $user): Collection
    {
        return $user->outgoingFriendRequests()->with(['userOne.profile', 'userTwo.profile'])->latest()->get();
    }

    public function incomingCount(User $user): int
    {
        return $user->incomingFriendRequests()->count();
    }

    /**
     * Relationship of $viewer to each of the given users.
     *
     * @param  iterable<int>  $userIds
     * @return array<int,array{state:string,friendship:?Friendship}>
     */
    public function relations(User $viewer, iterable $userIds): array
    {
        $ids = collect($userIds)->unique()->values();
        $out = $ids->mapWithKeys(fn ($id) => [$id => ['state' => self::NONE, 'friendship' => null]])->all();
        if ($ids->isEmpty()) {
            return $out;
        }

        Friendship::query()->involving($viewer)->where(function ($q) use ($ids) {
            $q->whereIn('user_one_id', $ids)->orWhereIn('user_two_id', $ids);
        })->get()->each(function (Friendship $f) use ($viewer, &$out) {
            $other = $f->user_one_id === $viewer->id ? $f->user_two_id : $f->user_one_id;
            if (! isset($out[$other])) {
                return;
            }
            $state = match ($f->status) {
                FriendshipStatus::Accepted => self::FRIENDS,
                FriendshipStatus::Pending => $f->requester_id === $viewer->id ? self::SENT : self::RECEIVED,
                default => self::NONE, // declined: can be requested again
            };
            $out[$other] = ['state' => $state, 'friendship' => $f];
        });

        return $out;
    }

    public function relation(User $viewer, User $other): array
    {
        return $this->relations($viewer, [$other->id])[$other->id];
    }

    /**
     * "People you may know": friends of friends first (most mutual friends first), then other
     * users, never anyone you already have a friendship row with.
     *
     * @return Collection<int,User> each with a mutual_count attribute
     */
    public function suggestions(User $user, int $limit = 3): Collection
    {
        $friendIds = $user->friendIds();
        $related = Friendship::query()->involving($user)->get(['user_one_id', 'user_two_id'])
            ->flatMap(fn ($f) => [$f->user_one_id, $f->user_two_id])->push($user->id)->unique()->values()->all();

        $mutual = collect();
        if ($friendIds) {
            $mutual = Friendship::query()->accepted()
                ->where(fn ($q) => $q->whereIn('user_one_id', $friendIds)->orWhereIn('user_two_id', $friendIds))
                ->get(['user_one_id', 'user_two_id'])
                ->map(fn ($f) => in_array($f->user_one_id, $friendIds, true) ? $f->user_two_id : $f->user_one_id)
                ->reject(fn ($id) => in_array($id, $related, true))
                ->countBy()->sortDesc()->take($limit);
        }

        $ids = $mutual->keys()->all();
        if (count($ids) < $limit) {
            $filler = User::query()->where('is_active', true)->whereNotIn('id', array_merge($related, $ids, $user->hiddenIds()))
                ->inRandomOrder()->limit($limit - count($ids))->pluck('id')->all();
            $ids = array_merge($ids, $filler);
        }

        $users = User::query()->with('profile')->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(function ($id) use ($users, $mutual) {
            $u = $users[$id] ?? null;
            if ($u) {
                $u->mutual_count = (int) ($mutual[$id] ?? 0);
            }

            return $u;
        })->filter()->values();
    }

    public function mutualCount(User $a, User $b): int
    {
        return count(array_intersect($a->friendIds(), $b->friendIds()));
    }
}
