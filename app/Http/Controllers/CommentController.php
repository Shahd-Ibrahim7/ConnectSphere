<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function store(Request $request, Post $post)
    {
        Gate::authorize('view', $post);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000'], 'parent_id' => ['nullable', 'integer']]);
        if ($data['parent_id'] ?? null) {
            // Parent must be on this post; replies stay one level deep.
            $parent = $post->comments()->findOrFail($data['parent_id']);
            abort_if(in_array($parent->user_id, $request->user()->hiddenIds()), 403);
            $data['parent_id'] = $parent->parent_id ?? $parent->id;
        }
        $post->comments()->create($data + ['user_id' => $request->user()->id]);

        return back()->with('open_post', $post->id);
    }

    public function update(Request $request, Comment $comment)
    {
        Gate::authorize('update', $comment);
        $comment->update($request->validate(['body' => ['required', 'string', 'max:2000']]));

        return back()->with('open_post', $comment->post_id);
    }

    public function destroy(Comment $comment)
    {
        Gate::authorize('delete', $comment);
        $comment->delete();

        return back()->with('open_post', $comment->post_id);
    }

    public function like(Request $request, Comment $comment)
    {
        Gate::authorize('view', $comment->post);
        abort_if(in_array($comment->user_id, $request->user()->hiddenIds()), 403);
        $comment->likedBy()->toggle($request->user()->id);

        return back()->with('open_post', $comment->post_id);
    }
}
