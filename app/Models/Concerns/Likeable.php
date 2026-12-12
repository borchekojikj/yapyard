<?php

namespace App\Models\Concerns;

use App\Models\Like;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait Likeable
{
    public function likes(): MorphMany
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    /**
     * Adds likes_count and liked_by_me to the results.
     */
    public function scopeWithLikes(Builder $query, ?User $user): void
    {
        $query->withCount('likes')
            ->withExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', $user?->id)]);
    }

    /**
     * @return bool Whether the user likes it now.
     */
    public function toggleLike(User $user): bool
    {
        if ($this->likes()->where('user_id', $user->id)->delete()) {
            return false;
        }

        $this->likes()->firstOrCreate(['user_id' => $user->id]);

        return true;
    }
}
