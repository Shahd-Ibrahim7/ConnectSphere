<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\Ui;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Chronological newsfeed: own posts + accepted friends' posts, respecting privacy. */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $posts = Post::query()->feedFor($user)->orderByDesc('posts.id')
            ->with(['user.profile', 'images', 'comments.user.profile'])
            ->withCount(['reactions', 'comments', 'sharedBy'])
            ->simplePaginate(10);

        return view('pages.home', [
            'posts' => $posts,
            'cards' => $posts->getCollection()->map(fn (Post $p) => Ui::post($p, $user))->all(),
        ]);
    }
}
