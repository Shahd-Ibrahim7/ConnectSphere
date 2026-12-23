<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\Post;
use App\Models\User;
use App\Services\FriendshipService;
use App\Services\ProfileService;
use App\Support\Ui;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly FriendshipService $friendships, private readonly ProfileService $profiles)
    {
    }

    public function show(Request $request, ?User $user = null): View
    {
        $viewer = $request->user();
        $owner = $user ?? $viewer;
        abort_if(in_array($owner->id, $viewer->hiddenIds()), 404);
        abort_if(! $owner->is_active && ! $viewer->isAdmin() && ! $owner->is($viewer), 404);
        $owner->load('profile');
        $isMe = $owner->is($viewer);

        $posts = Post::query()->visibleTo($viewer)->where('posts.user_id', $owner->id)->whereNull('posts.group_id')
            ->with(['user.profile', 'images', 'comments.user.profile'])->withCount(['reactions', 'comments', 'sharedBy'])
            ->latest('posts.created_at')->orderByDesc('posts.id')->simplePaginate(8);

        $photos = Post::query()->visibleTo($viewer)->where('posts.user_id', $owner->id)->whereNull('posts.group_id')
            ->whereHas('images')->with('images')->latest('posts.created_at')->limit(12)->get();

        $friends = $this->friendships->friends($owner);
        $relation = $isMe ? null : $this->friendships->relation($viewer, $owner);

        return view('pages.profile', [
            'profile' => Ui::user($owner, ['mutual' => $isMe ? 0 : $this->friendships->mutualCount($viewer, $owner)]),
            'isMe' => $isMe,
            'owner' => $owner,
            'relation' => $relation,
            'posts' => $posts,
            'cards' => $posts->getCollection()->map(fn (Post $p) => Ui::post($p, $viewer))->all(),
            'photos' => $photos,
            'friends' => $friends->map(fn (User $f) => Ui::user($f))->all(),
            'joined' => $owner->created_at,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        Gate::authorize('update', $request->user());
        $this->profiles->update($request->user(), $request->validated(), $request->file('avatar'), $request->file('cover'), $request->boolean('remove_avatar'));

        return redirect()->route('profile')->with('status', 'Profile updated.');
    }
}
