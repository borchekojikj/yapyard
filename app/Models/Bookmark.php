<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bookmark extends Model
{
    protected $fillable = ['user_id', 'discussion_id'];

    public function discussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class);
    }
}
