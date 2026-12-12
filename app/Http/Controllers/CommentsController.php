<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use App\Notifications\ForumActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentsController extends Controller
{
    public function post(Request $request)
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'comment' => ['required', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'integer'],
            'spot_x' => ['nullable', 'required_with:spot_y', 'numeric', 'between:0,100'],
            'spot_y' => ['nullable', 'required_with:spot_x', 'numeric', 'between:0,100'],
        ]);

        $user = $request->user();
        $discussion = Discussion::findOrFail($data['id']);
        $this->authorize('comment', $discussion);

        $repliedTo = isset($data['parent_id'])
            ? $discussion->comments()->visible()->findOrFail($data['parent_id'])
            : null;

        $comment = $discussion->comments()->create([
            'comment' => $data['comment'],
            'user_id' => $user->id,
            // Threads are one level deep: a reply to a reply joins the same thread.
            'parent_id' => $repliedTo ? ($repliedTo->parent_id ?? $repliedTo->id) : null,
            'spot_x' => $repliedTo ? null : $data['spot_x'] ?? null,
            'spot_y' => $repliedTo ? null : $data['spot_y'] ?? null,
        ]);

        $this->notify($comment, $discussion, $repliedTo, $user);

        return $this->backTo($comment, 'Your comment was posted.');
    }

    public function update(Request $request, string $id)
    {
        $comment = Comment::findOrFail($id);
        $this->authorize('update', $comment);

        $data = $request->validateWithBag("edit$id", ['comment' => ['required', 'string', 'max:2000']]);

        if ($data['comment'] !== $comment->comment) {
            $comment->update($data + ['edited_at' => now()]);
        }

        return $this->backTo($comment, 'Your comment was changed.');
    }

    public function destory(string $id)
    {
        $comment = Comment::findOrFail($id);
        $this->authorize('delete', $comment);

        $comment->remove();

        return redirect()->route('discussions.show', ['id' => $comment->discussion_id])->with('status', 'The comment was deleted.');
    }

    /**
     * Mark a comment as the best answer, or take the mark away again.
     */
    public function best(Request $request, string $id)
    {
        $comment = Comment::visible()->findOrFail($id);
        $discussion = $comment->discussion;
        $this->authorize('pickBestAnswer', $discussion);

        $picked = $discussion->best_comment_id != $comment->id;
        $discussion->forceFill(['best_comment_id' => $picked ? $comment->id : null])->save();

        if ($picked && $comment->user_id != $request->user()->id) {
            $comment->user->notify(new ForumActivity(ForumActivity::BEST_ANSWER, $discussion, $request->user(), $comment));
        }

        return $this->backTo($comment, $picked ? 'You picked the best answer.' : 'The discussion has no best answer now.');
    }

    /**
     * Tell the person who was replied to and the author of the discussion. Nobody
     * hears about their own comment, or twice about the same one.
     */
    private function notify(Comment $comment, Discussion $discussion, ?Comment $repliedTo, User $user): void
    {
        if ($repliedTo && $repliedTo->user_id != $user->id) {
            $repliedTo->user->notify(new ForumActivity(ForumActivity::REPLY, $discussion, $user, $comment));
        }

        if ($discussion->user_id != $user->id && $discussion->user_id != $repliedTo?->user_id) {
            $discussion->user->notify(new ForumActivity(ForumActivity::COMMENT, $discussion, $user, $comment));
        }
    }

    private function backTo(Comment $comment, string $status): RedirectResponse
    {
        return redirect()
            ->to(route('discussions.show', ['id' => $comment->discussion_id]) . "#comment-{$comment->id}")
            ->with('status', $status);
    }
}
