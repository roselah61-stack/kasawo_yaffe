<?php

namespace App\Models;

use App\Models\Concerns\HasArchiveLinks;
use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Place extends Model
{
    use HasArchiveLinks; // media(), sources() and tags()

    protected $fillable = ['name', 'slug', 'type', 'summary', 'description', 'image', 'duration', 'meta', 'is_featured', 'sort'];

    /** Timeline entries that happened here. */
    public function historicalEvents(): HasMany
    {
        return $this->hasMany(HistoricalEvent::class);
    }

    public function oralHistories(): HasMany
    {
        return $this->hasMany(OralHistory::class);
    }

    /** Archive files recorded at this place (photos taken here, documents about it). */
    public function mediaItems(): HasMany
    {
        return $this->hasMany(MediaItem::class);
    }

    protected function casts(): array
    {
        return ['is_featured' => 'boolean'];
    }

    public function imageUrl(): string
    {
        return Media::url($this->image);
    }
}
