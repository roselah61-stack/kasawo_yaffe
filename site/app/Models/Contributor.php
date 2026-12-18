<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Someone who supplied archive material: an elder, a family, a researcher. May or may not have a login. */
class Contributor extends Model
{
    protected $fillable = ['name', 'slug', 'email', 'phone', 'bio', 'user_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mediaItems(): HasMany
    {
        return $this->hasMany(MediaItem::class);
    }

    public function oralHistories(): HasMany
    {
        return $this->hasMany(OralHistory::class);
    }
}
