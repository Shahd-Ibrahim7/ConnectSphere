<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $mine = Notification::where('user_id', $request->user()->id);

        return view('pages.notifications', [
            'unread' => (clone $mine)->unread()->count(),
            'notes' => $mine->with('actor.profile')->latest()->latest('id')->paginate(20),
        ]);
    }

    public function open(Request $request, Notification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->markAsRead();

        return match (true) {
            $notification->post_id !== null => redirect()->route('posts.show', $notification->post_id),
            $notification->friendship_id !== null => redirect()->route('friends'),
            default => back(),
        };
    }

    public function readAll(Request $request)
    {
        Notification::where('user_id', $request->user()->id)->unread()->update(['read_at' => now()]);

        return back();
    }
}
