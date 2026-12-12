<?php

namespace App\Models;

use App\Models\Concerns\Likeable;
use App\Models\Concerns\Reportable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\DatabaseNotification;

class Comment extends Model
{
    use HasFactory, Likeable, Reportable;

    protected $fillable = ['comment', 'discussion_id', 'user_id', 'parent_id', 'spot_x', 'spot_y', 'edited_at'];

    protected $casts = [
        'spot_x' => 'float',
        'spot_y' => 'float',
        'edited_at' => 'datetime',
        'removed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Comment $comment) {
            $comment->forgetTraces();
        });

        // A deleted account only stays as long as it holds a conversation together.
        static::deleted(function (Comment $comment) {
            $author = $comment->user()->whereNotNull('erased_at')->first();

            if ($author && !$author->comments()->exists()) {
                $author->delete();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function discussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    public function scopeVisible(Builder $query): void
    {
        $query->whereNull('removed_at');
    }

    public function hasSpot(): bool
    {
        return $this->spot_x !== null && $this->spot_y !== null;
    }

    /**
     * Delete the comment. If people replied to it, only its content goes, so the
     * conversation below still makes sense.
     */
    public function remove(): void
    {
        $parent = $this->parent;

        if ($this->replies()->exists()) {
            $this->forgetTraces();
            $this->forceFill(['comment' => '', 'spot_x' => null, 'spot_y' => null, 'removed_at' => now()])->save();

            return;
        }

        $this->delete();

        // An emptied comment has no reason to stay once its last reply is gone.
        if ($parent?->removed_at && !$parent->replies()->exists()) {
            $parent->delete();
        }
    }

    /**
     * Remove everything that hangs on the comment, also the notifications that quote it.
     */
    private function forgetTraces(): void
    {
        $this->likes()->delete();
        $this->reports()->delete();
        Discussion::where('best_comment_id', $this->id)->update(['best_comment_id' => null]);
        DatabaseNotification::where('data->comment_id', $this->id)->delete();
    }
}
