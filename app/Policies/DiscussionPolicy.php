<?php

namespace App\Policies;

use App\Models\Discussion;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DiscussionPolicy
{
    /**
     * Everyone can read approved discussions. Until then only the author and
     * admins can, and others get a 404 so the discussion's existence stays hidden.
     */
    public function view(?User $user, Discussion $discussion): Response
    {
        $allowed = $discussion->approved || ($user && $this->update($user, $discussion));

        return $allowed ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Authors can edit their own discussions, admins can edit any.
     */
    public function update(User $user, Discussion $discussion): bool
    {
        return $user->isAdmin() || $user->id == $discussion->user_id;
    }

    /**
     * Authors can delete their own discussions, admins can delete any.
     */
    public function delete(User $user, Discussion $discussion): bool
    {
        return $this->update($user, $discussion);
    }

    /**
     * Nobody but admins can add to a locked discussion.
     */
    public function comment(User $user, Discussion $discussion): Response
    {
        $view = $this->view($user, $discussion);

        if ($view->denied()) {
            return $view;
        }

        return !$discussion->isLocked() || $user->isAdmin()
            ? Response::allow()
            : Response::deny('This discussion is locked.');
    }

    /**
     * Members can like and report what others wrote, not their own.
     */
    public function react(User $user, Discussion $discussion): bool
    {
        return $discussion->approved && $user->id != $discussion->user_id;
    }

    /**
     * The author of the discussion, or an admin, picks its best answer.
     */
    public function pickBestAnswer(User $user, Discussion $discussion): bool
    {
        return $this->update($user, $discussion);
    }
}
