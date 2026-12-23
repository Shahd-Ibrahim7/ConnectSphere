<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ModerationController extends Controller
{
    public function report(Request $request, string $type, int $id)
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
        $target = match ($type) {
            'post' => Post::findOrFail($id), 'comment' => Comment::findOrFail($id), 'user' => User::findOrFail($id),
        };
        if ($type !== 'user') {
            Gate::authorize('view', $type === 'post' ? $target : $target->post);
        }
        $owner = $type === 'user' ? $target->id : $target->user_id;
        abort_if($owner === $request->user()->id, 422, 'You cannot report yourself.');
        // One open report per reporter and target.
        DB::table('reports')->updateOrInsert([
            'reporter_id' => $request->user()->id, 'reported_user_id' => $owner, 'target' => $type, 'status' => 'pending',
            'post_id' => $type === 'post' ? $id : null, 'comment_id' => $type === 'comment' ? $id : null,
        ], ['reason' => $reason, 'created_at' => now(), 'updated_at' => now()]);

        return $request->expectsJson() ? response()->noContent() : back()->with('status', 'Report sent.');
    }

    public function block(Request $request, User $user)
    {
        $me = $request->user();
        abort_if($user->is($me), 422);
        DB::transaction(function () use ($me, $user) {
            DB::table('user_blocks')->insertOrIgnore(['blocker_id' => $me->id, 'blocked_id' => $user->id]);
            // Ends friendships and pending requests in both directions.
            DB::table('friendships')->where(['user_one_id' => min($me->id, $user->id), 'user_two_id' => max($me->id, $user->id)])->delete();
        });

        return redirect()->route('account')->with('status', 'User blocked.');
    }

    public function unblock(Request $request, User $user)
    {
        DB::table('user_blocks')->where(['blocker_id' => $request->user()->id, 'blocked_id' => $user->id])->delete();

        return back()->with('status', 'User unblocked.');
    }
}
