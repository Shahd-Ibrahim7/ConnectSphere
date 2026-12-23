<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Post;
use App\Services\PostService;
use App\Support\Ui;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(private readonly PostService $posts)
    {
    }

    public function create(): View
    {
        Gate::authorize('create', Post::class);

        return view('pages.posts-create');
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        $post = $this->posts->create($request->user(), $request->validated(), $request->file('image'));

        return ($request->input('_next') === 'post' ? redirect()->route('posts.show', $post) : redirect()->route('home'))
            ->with('status', $post->visibility->value === 'friends' ? 'Posted for your friends.' : 'Your post is live.');
    }

    public function show(Request $request, Post $post): View
    {
        Gate::authorize('view', $post);
        $post->load(['user.profile', 'images', 'comments.user.profile', 'group'])->loadCount(['reactions', 'comments', 'sharedBy']);

        return view('pages.post-show', ['card' => Ui::post($post, $request->user(), allComments: true)]);
    }

    public function edit(Request $request, Post $post): View
    {
        Gate::authorize('update', $post);
        $post->load('images');

        return view('pages.post-edit', ['post' => $post, 'image' => Ui::url($post->images->first()?->path)]);
    }

    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        Gate::authorize('update', $post);
        $this->posts->update($post, $request->validated(), $request->file('image'), $request->boolean('remove_image'));

        return redirect()->route('posts.show', $post)->with('status', 'Post updated.');
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('delete', $post);
        $this->posts->delete($post);

        $back = $request->boolean('from_show') ? redirect()->route('home') : redirect()->back(fallback: route('home'));

        return $back->with('status', 'Post deleted.');
    }
}
