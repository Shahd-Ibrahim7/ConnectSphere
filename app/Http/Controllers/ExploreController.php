<?php

namespace App\Http\Controllers;

use App\Models\Hashtag;
use App\Models\Post;
use App\Models\User;
use App\Services\FriendshipService;
use App\Services\SearchService;
use App\Support\Ui;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExploreController extends Controller
{
    public function __construct(private readonly SearchService $search, private readonly FriendshipService $friendships)
    {
    }

    public function index(Request $request): View
    {
        $me = $request->user();
        $tab = $request->query('tab') === 'people' ? 'people' : 'posts';
        $q = (string) $request->query('q', '');
        $filter = (string) $request->query('filter', 'all');
        $sort = (string) $request->query('sort', 'latest');
        $tag = $request->query('tag');

        $data = ['tab' => $tab, 'q' => $q, 'filter' => $filter, 'sort' => $sort, 'tag' => $tag];

        if ($tab === 'people') {
            $people = $this->search->people($me, $q, $filter);
            $relations = $this->friendships->relations($me, $people->getCollection()->pluck('id'));
            $data['paginator'] = $people;
            $data['people'] = $people->getCollection()->map(fn (User $u) => Ui::user($u, [
                'relation' => $relations[$u->id]['state'], 'friendship_id' => $relations[$u->id]['friendship']?->id,
            ]))->all();
        } else {
            $posts = $this->search->posts($me, $q, $filter, $sort, is_string($tag) ? $tag : null);
            $data['paginator'] = $posts;
            $data['cards'] = $posts->getCollection()->map(fn (Post $p) => Ui::post($p, $me))->all();
        }

        return view('pages.explore', $data);
    }

    /** JSON for the top-bar search box. */
    public function suggest(Request $request)
    {
        $users = $this->search->suggestUsers($request->user(), $request->query('q'));

        return response()->json($users->map(fn (User $u) => [
            'name' => $u->name,
            'username' => $u->username,
            'job' => $u->profile?->job_title,
            'avatar' => Ui::url($u->profile?->avatar_path, Ui::DEFAULT_AVATAR),
            'url' => route('profile', $u->username),
        ])->values());
    }
}
