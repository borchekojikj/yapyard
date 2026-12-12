<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Something happened in a discussion that a member should know about.
 */
class ForumActivity extends Notification
{
    public const COMMENT = 'comment';
    public const REPLY = 'reply';
    public const BEST_ANSWER = 'best_answer';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    public function __construct(
        private string $kind,
        private Discussion $discussion,
        private ?User $actor = null,
        private ?Comment $comment = null,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'discussion_id' => $this->discussion->id,
            'comment_id' => $this->comment?->id,
            'title' => $this->discussion->title,
            'actor' => $this->actor?->name,
            'text' => $this->kind === self::REJECTED
                ? $this->discussion->rejection_reason
                : ($this->comment ? Str::limit($this->comment->comment, 140) : null),
        ];
    }

    /**
     * The sentence shown for a stored notification.
     *
     * @param  array<string, mixed>  $data
     */
    public static function describe(array $data): string
    {
        $title = "“{$data['title']}”";

        return match ($data['kind']) {
            self::COMMENT => "{$data['actor']} commented on $title",
            self::REPLY => "{$data['actor']} replied to you in $title",
            self::BEST_ANSWER => "Your comment was picked as the best answer in $title",
            self::APPROVED => "$title was approved and is now public",
            self::REJECTED => "$title was not approved",
            default => $title,
        };
    }
}
