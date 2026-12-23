<?php

namespace App\Http\Controllers;

use App\Enums\FriendshipStatus;
use App\Exceptions\FriendshipException;
use App\Models\Friendship;
use App\Models\User;
use App\Services\FriendshipService;
use App\Support\Ui;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FriendshipController extends Controller
{
    public function __construct(private readonly FriendshipService $friendships)
    {
    }

    public function index(Request $request): View
    {
        $me = $request->user();

        return view('pages.friends', [
            'friends' => $this->friendships->friends($me)->map(function (User $f) use ($me) {
                $row = Friendship::between($me, $f);

                return Ui::user($f, ['friendship_id' => $row?->id]);
            })->all(),
            'incoming' => $this->friendships->incoming($me)->map(fn (Friendship $f) => ['id' => $f->id, 'user' => Ui::user($f->requester)])->all(),
            'outgoing' => $this->friendships->outgoing($me)->map(fn (Friendship $f) => ['id' => $f->id, 'user' => Ui::user($f->otherUser($me))])->all(),
            'suggestions' => $this->friendships->suggestions($me, 6)->map(fn (User $u) => Ui::user($u))->all(),
            'tab' => in_array($request->query('tab'), ['all', 'requests', 'sent', 'suggestions'], true) ? $request->query('tab') : 'all',
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('befriend', $user);

        return $this->attempt(fn () => $this->friendships->request($request->user(), $user), function (Friendship $f) use ($user) {
            return $f->status === FriendshipStatus::Accepted ? 'You and '.$user->name.' are now friends.' : 'Friend request sent to '.$user->name.'.';
        }, 'sent');
    }

    public function accept(Request $request, Friendship $friendship): RedirectResponse
    {
        Gate::authorize('respond', $friendship);

        return $this->attempt(fn () => $this->friendships->accept($friendship, $request->user()), fn () => 'Friend request accepted.', 'requests');
    }

    public function decline(Request $request, Friendship $friendship): RedirectResponse
    {
        Gate::authorize('respond', $friendship);

        return $this->attempt(fn () => $this->friendships->decline($friendship, $request->user()), fn () => 'Friend request declined.', 'requests');
    }

    /** DELETE: cancels your pending request, or removes an accepted friend, depending on the row's state. */
    public function destroy(Request $request, Friendship $friendship): RedirectResponse
    {
        if ($friendship->status === FriendshipStatus::Pending) {
            Gate::authorize('cancel', $friendship);

            return $this->attempt(fn () => $this->friendships->cancel($friendship, $request->user()), fn () => 'Friend request cancelled.', 'sent');
        }

        Gate::authorize('remove', $friendship);

        return $this->attempt(fn () => $this->friendships->remove($friendship, $request->user()), fn () => 'Friend removed.', 'all');
    }

    private function attempt(callable $action, callable $message, string $tab): RedirectResponse
    {
        try {
            $result = $action();
        } catch (FriendshipException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $message($result))->with('tab', $tab);
    }
}
