<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discussion;
use App\Notifications\ForumActivity;
use Illuminate\Http\Request;

class DiscussionController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.waiting', [
            'discussions' => Discussion::forCards($request->user())->waiting()->oldest()->paginate(10),
        ]);
    }

    public function approve(Request $request, string $id)
    {
        $discussion = Discussion::findOrFail($id);
        $wasApproved = $discussion->approved;

        $discussion->forceFill(['approved' => true, 'rejected_at' => null, 'rejection_reason' => null])->save();

        if (!$wasApproved && $discussion->user_id != $request->user()->id) {
            $discussion->user->notify(new ForumActivity(ForumActivity::APPROVED, $discussion));
        }

        return back()->with('status', "“{$discussion->title}” is public now.");
    }

    public function reject(Request $request, string $id)
    {
        $data = $request->validateWithBag("reject$id", ['reason' => ['required', 'string', 'max:500']]);

        $discussion = Discussion::findOrFail($id);
        $discussion->forceFill(['approved' => false, 'rejected_at' => now(), 'rejection_reason' => $data['reason']])->save();

        if ($discussion->user_id != $request->user()->id) {
            $discussion->user->notify(new ForumActivity(ForumActivity::REJECTED, $discussion));
        }

        return back()->with('status', "“{$discussion->title}” was rejected. The author can read why and send it again.");
    }

    /**
     * Keep a discussion at the top of the list, or let it go.
     */
    public function pin(string $id)
    {
        $discussion = Discussion::findOrFail($id);
        $discussion->forceFill(['pinned_at' => $discussion->pinned_at ? null : now()])->save();

        return back()->with('status', $discussion->pinned_at ? 'The discussion stays at the top of the list.' : 'The discussion is no longer kept at the top.');
    }

    /**
     * Stop new comments, or allow them again.
     */
    public function lock(string $id)
    {
        $discussion = Discussion::findOrFail($id);
        $discussion->forceFill(['locked_at' => $discussion->locked_at ? null : now()])->save();

        return back()->with('status', $discussion->locked_at ? 'The discussion is locked.' : 'The discussion is open again.');
    }
}
