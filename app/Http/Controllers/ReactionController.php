<?php

namespace App\Http\Controllers;

use App\Enums\ReactionType;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReactionController extends Controller
{
    public function update(Request $request, Post $post): JsonResponse
    {
        Gate::authorize('view', $post);
        $data = $request->validate(['type' => ['required', Rule::enum(ReactionType::class)]]);
        // UNIQUE(user_id, post_id) guarantees one reaction; changing it updates the row.
        $post->reactions()->updateOrCreate(['user_id' => $request->user()->id], $data);

        return response()->json(['count' => $post->reactions()->count()]);
    }

    public function destroy(Request $request, Post $post): JsonResponse
    {
        Gate::authorize('view', $post);
        $post->reactions()->where('user_id', $request->user()->id)->delete();
        \App\Models\Notification::unread()->where(['type' => 'reaction', 'post_id' => $post->id, 'actor_id' => $request->user()->id])->delete();

        return response()->json(['count' => $post->reactions()->count()]);
    }
}
