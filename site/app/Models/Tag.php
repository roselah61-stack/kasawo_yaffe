<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Tag extends Model
{
    protected $fillable = ['name', 'slug'];

    public function historicalEvents(): MorphToMany
    {
        return $this->morphedByMany(HistoricalEvent::class, 'taggable');
    }

    public function mediaItems(): MorphToMany
    {
        return $this->morphedByMany(MediaItem::class, 'taggable');
    }
}
