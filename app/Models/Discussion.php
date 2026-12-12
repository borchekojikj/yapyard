<?php

namespace App\Models;

use App\Models\Concerns\Likeable;
use App\Models\Concerns\Reportable;
use App\Support\Photos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;

class Discussion extends Model
{
    use HasFactory, Likeable, Reportable;

    protected $fillable = [
        'title',
        'photo',
        'desc',
        'category_id',
        'user_id',
    ];

    protected $casts = [
        'approved' => 'boolean',
        'rejected_at' => 'datetime',
        'pinned_at' => 'datetime',
        'locked_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Discussion $discussion) {
            // The database refuses to delete a discussion that still has comments.
            $discussion->comments()->get()->each->delete();
            $discussion->likes()->delete();
            $discussion->reports()->delete();
            $discussion->bookmarks()->delete();
            DatabaseNotification::where('data->discussion_id', $discussion->id)->delete();
        });

        // If the deletion is undone, the photo must still be there.
        static::deleted(fn (Discussion $discussion) => DB::afterCommit(fn () => Photos::delete($discussion->photo)));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function bestComment(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'best_comment_id');
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('approved', 1);
    }

    /**
     * Sent in and not yet decided on by an admin.
     */
    public function scopeWaiting(Builder $query): void
    {
        $query->where('approved', 0)->whereNull('rejected_at');
    }

    /**
     * Approved discussions, plus the user's own whatever their state.
     */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        $query->where(fn ($query) => $query->where('approved', 1)
            ->when($user, fn ($query) => $query->orWhere('user_id', $user->id)));
    }

    /**
     * Everything a discussion card shows.
     */
    public function scopeForCards(Builder $query, ?User $user): void
    {
        $query->with(['category', 'user'])
            ->withCount(['comments' => fn ($query) => $query->visible()])
            ->withLikes($user);
    }

    public function scopeSearch(Builder $query, string $words): void
    {
        foreach (preg_split('/\s+/', trim($words), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word) . '%';

            $query->where(fn ($query) => $query
                ->whereRaw("title LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw($query->getGrammar()->wrap('desc') . " LIKE ? ESCAPE '!'", [$like])
                ->orWhereHas('comments', fn ($query) => $query->visible()->whereRaw("comment LIKE ? ESCAPE '!'", [$like])));
        }
    }

    public function photoUrl(): string
    {
        return Photos::url($this->photo);
    }

    public function isRejected(): bool
    {
        return !$this->approved && $this->rejected_at !== null;
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }
}
