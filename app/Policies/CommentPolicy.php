<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    /**
     * Only authors can change their words, and not once the discussion is locked.
     */
    public function update(User $user, Comment $comment): bool
    {
        return $user->id == $comment->user_id && !$comment->removed_at && !$comment->discussion->isLocked();
    }

    /**
     * Authors can delete their own comments, admins can delete any.
     */
    public function delete(User $user, Comment $comment): bool
    {
        return !$comment->removed_at && ($user->isAdmin() || $user->id == $comment->user_id);
    }

    /**
     * Members can like and report what others wrote, not their own.
     */
    public function react(User $user, Comment $comment): bool
    {
        return !$comment->removed_at && $comment->discussion->approved && $user->id != $comment->user_id;
    }
}
