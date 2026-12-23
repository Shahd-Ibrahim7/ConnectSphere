<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Group;
use App\Models\Message;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);

        return view('pages.admin', [
            'stats' => ['Users' => User::count(), 'Posts' => Post::count(), 'Comments' => Comment::count(), 'Groups' => Group::count(),
                'Messages' => Message::count(), 'Posts this week' => Post::where('created_at', '>', now()->subWeek())->count()],
            'users' => User::orderBy('username')->paginate(20),
            'reports' => DB::table('reports')->join('users', 'users.id', '=', 'reports.reported_user_id')
                ->select('reports.*', 'users.username')->orderByRaw("status = 'pending' desc")->latest('reports.id')->limit(50)->get(),
        ]);
    }

    public function toggle(Request $request, User $user)
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_if($user->isAdmin(), 422, 'Admin accounts cannot be disabled here.');
        $this->setActive($user, ! $user->is_active);

        return back();
    }

    public function review(Request $request, int $report)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $decision = $request->validate(['decision' => ['required', 'in:dismiss,resolve,remove,disable']])['decision'];
        DB::transaction(function () use ($request, $report, $decision) {
            $row = DB::table('reports')->where(['id' => $report, 'status' => 'pending'])->lockForUpdate()->first();
            abort_unless($row, 404);
            $action = 'none';
            if ($decision === 'remove' && ($row->post_id || $row->comment_id)) {
                ($row->post_id ? Post::find($row->post_id) : Comment::find($row->comment_id))?->delete();
                $action = 'content_removed';
            } elseif ($decision === 'disable') {
                $user = User::findOrFail($row->reported_user_id);
                abort_if($user->isAdmin(), 422);
                $this->setActive($user, false);
                $action = 'account_disabled';
            }
            DB::table('reports')->where('id', $report)->update([
                'status' => $decision === 'dismiss' ? 'dismissed' : 'resolved', 'action' => $action,
                'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back();
    }

    private function setActive(User $user, bool $active): void
    {
        $user->forceFill(['is_active' => $active, 'remember_token' => null])->save();
        if (! $active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
    }
}
