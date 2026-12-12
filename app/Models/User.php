<?php

namespace App\Models;

use App\Support\Photos;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'bio',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'suspended_at' => 'datetime',
        'erased_at' => 'datetime',
    ];

    public function isAdmin()
    {
        return $this->role_id == 2;
    }
    public function discussions()
    {
        return  $this->hasMany(Discussion::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function bookmarks()
    {
        return $this->hasMany(Bookmark::class);
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar ? Photos::url($this->avatar) : null;
    }

    public function receivedLikes(): int
    {
        return Like::where(fn ($query) => $query
            ->where('likeable_type', Discussion::class)->whereIn('likeable_id', $this->discussions()->select('id')))
            ->orWhere(fn ($query) => $query
                ->where('likeable_type', Comment::class)->whereIn('likeable_id', $this->comments()->select('id')))
            ->count();
    }

    /**
     * Admins, and members with enough approved discussions, publish without waiting.
     */
    public function canPublishDirectly(): bool
    {
        $needed = (int) config('forum.trusted_after');

        return $this->isAdmin() || ($needed > 0 && $this->discussions()->approved()->count() >= $needed);
    }

    /**
     * Delete the account with everything the member posted. When others replied to
     * their comments, an empty "Deleted member" stays so those replies keep their place.
     */
    public function erase(): void
    {
        DB::transaction(function () {
            $this->discussions()->get()->each->delete();
            $this->comments()->visible()->get()->each->remove();
            $this->notifications()->delete();
            Like::where('user_id', $this->id)->delete();
            $this->bookmarks()->delete();
            Report::where('user_id', $this->id)->delete();
            $this->tokens()->delete();
            $avatar = $this->avatar;
            DB::afterCommit(fn () => Photos::delete($avatar));

            if (!$this->comments()->exists()) {
                $this->delete();

                return;
            }

            $this->forceFill([
                'name' => 'Deleted member',
                'email' => "deleted-{$this->id}@deleted.invalid",
                'password' => Hash::make(Str::random(40)),
                'remember_token' => null,
                'role_id' => 1,
                'bio' => null,
                'avatar' => null,
                'suspended_at' => now(),
                'erased_at' => now(),
            ])->save();
        });
    }
}
