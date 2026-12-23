<?php

namespace App\Support;

use App\Models\Notification;
use App\Services\FriendshipService;

/** Sidebar badges, computed once per request (the sidebar is rendered twice: desktop + drawer). */
class NavCounts
{
    private ?int $requests = null;

    private ?int $notifications = null;

    public function requests(): int
    {
        $user = auth()->user();

        return $this->requests ??= $user ? app(FriendshipService::class)->incomingCount($user) : 0;
    }

    /** Unread messages across all my conversations. */
    public function messages(): int
    {
        $id = auth()->id();

        return \App\Models\Message::query()
            ->join('conversation_participants as cp', 'cp.conversation_id', '=', 'messages.conversation_id')
            ->where('cp.user_id', $id)->where('messages.sender_id', '!=', $id)
            ->where(fn ($q) => $q->whereNull('cp.last_read_at')->orWhereColumn('messages.created_at', '>', 'cp.last_read_at'))
            ->count();
    }

    public function notifications(): int
    {
        $user = auth()->user();

        return $this->notifications ??= $user ? Notification::query()->where('user_id', $user->id)->whereNull('read_at')->count() : 0;
    }
}
