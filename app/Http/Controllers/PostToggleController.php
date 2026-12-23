<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PostToggleController extends Controller
{
    public function bookmark(Request $request, Post $post)
    {
        Gate::authorize('view', $post);
        $result = $post->bookmarkedBy()->toggle($request->user()->id);

        return response()->json(['on' => (bool) $result['attached']]);
    }

    public function share(Request $request, Post $post)
    {
        Gate::authorize('view', $post);
        $post->sharedBy()->syncWithoutDetaching($request->user()->id);

        return response()->json(['count' => $post->sharedBy()->count()]);
    }
}
