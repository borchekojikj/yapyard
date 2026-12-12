<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('notifications', ['notifications' => $request->user()->notifications()->paginate(20)]);
    }

    /**
     * Mark one as read and go to what it is about.
     */
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $fragment = $notification->data['comment_id'] ? "#comment-{$notification->data['comment_id']}" : '';

        return redirect()->to(route('discussions.show', ['id' => $notification->data['discussion_id']]) . $fragment);
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
