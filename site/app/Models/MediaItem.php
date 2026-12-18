<?php

namespace App\Models;

use App\Models\Concerns\HasArchiveLinks;
use App\Models\Concerns\HasReview;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\Storage;

/** One archive file: a photograph, scanned document, audio recording or video. */
class MediaItem extends Model
{
    use HasArchiveLinks, HasReview;

    public const TYPES = ['photo', 'document', 'audio', 'video'];

    protected $fillable = [
        'type', 'title', 'slug', 'description', 'disk', 'path', 'mime_type', 'size_bytes', 'width', 'height',
        'duration_seconds', 'date_label', 'year', 'place_id', 'contributor_id', 'credit', 'license', 'transcript',
        'status', 'published_at', 'review_note',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    public function contributor(): BelongsTo
    {
        return $this->belongsTo(Contributor::class);
    }

    /** Everything this file is shown on (events, people, places, articles, ...), by type. */
    public function historicalEvents(): MorphToMany
    {
        return $this->morphedByMany(HistoricalEvent::class, 'attachable', 'media_attachments')->withPivot('caption', 'sort');
    }

    public function people(): MorphToMany
    {
        return $this->morphedByMany(Person::class, 'attachable', 'media_attachments')->withPivot('caption', 'sort');
    }

    public function places(): MorphToMany
    {
        return $this->morphedByMany(Place::class, 'attachable', 'media_attachments')->withPivot('caption', 'sort');
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }
}
