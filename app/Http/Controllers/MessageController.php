<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MessageController extends Controller
{
    public function index(Request $request, ?Conversation $conversation = null)
    {
        $me = $request->user();
        if ($conversation) {
            $this->participant($me, $conversation)->update(['last_read_at' => now()]);
        }
        $chats = Conversation::whereHas('participants', fn ($q) => $q->where('user_id', $me->id))
            ->with(['users.profile', 'latestMessage'])->latest('updated_at')->latest('id')->get()
            ->each(function (Conversation $c) use ($me) {
                $read = $c->participants()->where('user_id', $me->id)->value('last_read_at');
                $c->unread = $c->messages()->where('sender_id', '!=', $me->id)
                    ->when($read, fn ($q) => $q->where('created_at', '>', $read))->count();
            });

        return view('pages.messages', [
            'me' => $me, 'chats' => $chats, 'active' => $conversation,
            // Latest 100, shown oldest first.
            'log' => $conversation?->messages()->with('sender')->latest('id')->limit(100)->get()->reverse(),
        ]);
    }

    /** One username without a title = direct chat; a title = group chat. Friends only. */
    public function store(Request $request)
    {
        $data = $request->validate(['usernames' => ['required', 'string', 'max:500'], 'title' => ['nullable', 'string', 'max:100']]);
        $me = $request->user();
        $names = collect(explode(',', $data['usernames']))->map(fn ($n) => ltrim(trim($n), '@'))->filter()->unique();
        $users = User::whereIn('username', $names)->get();
        $title = $data['title'] ?? null;

        if ($users->isEmpty() || $users->count() !== $names->count() || ! $users->every(fn ($u) => $me->isFriendsWith($u))) {
            throw ValidationException::withMessages(['usernames' => 'Enter the usernames of your friends.']);
        }
        if (! $title && $users->count() > 1) {
            throw ValidationException::withMessages(['title' => 'A group chat needs a name.']);
        }

        $conversation = DB::transaction(function () use ($me, $users, $title) {
            $conversation = $title
                ? Conversation::create(['type' => 'group', 'title' => $title, 'created_by' => $me->id])
                : Conversation::between($me, $users->first());
            foreach ($users->pluck('id')->push($me->id) as $id) {
                $conversation->participants()->firstOrCreate(['user_id' => $id]);
            }

            return $conversation;
        });

        return redirect()->route('messages', $conversation);
    }

    public function send(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        $mine = $this->participant($me, $conversation);
        if ($conversation->getRawOriginal('type') === 'direct') {
            $other = $conversation->users()->where('users.id', '!=', $me->id)->first();
            abort_unless($other && $me->isFriendsWith($other), 403, 'You can only message friends.');
        }
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        DB::transaction(function () use ($conversation, $me, $mine, $data) {
            $conversation->messages()->create($data + ['sender_id' => $me->id]);
            $conversation->touch();
            $mine->update(['last_read_at' => now()]);
        });

        return redirect()->route('messages', $conversation);
    }

    /** Non-members get 404 so conversations cannot be probed. */
    private function participant(User $user, Conversation $conversation)
    {
        return $conversation->participants()->where('user_id', $user->id)->firstOrFail();
    }
}
