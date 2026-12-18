<?php

namespace App\Models;

use App\Models\Concerns\HasArchiveLinks;
use App\Models\Concerns\HasReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** An entry on Kasawo's history timeline (not an upcoming community event; those are App\Models\Event). */
class HistoricalEvent extends Model
{
    use HasArchiveLinks, HasReview;

    protected $fillable = [
        'title', 'slug', 'date_label', 'year_start', 'year_end', 'summary', 'body', 'place_id', 'cover_media_id',
        'contributor_id', 'sort', 'status', 'published_at', 'review_note',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Oldest first, then by the hand-set order within a year. */
    public function scopeChronological(Builder $q): Builder
    {
        return $q->orderBy('year_start')->orderBy('sort');
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class, 'cover_media_id');
    }

    public function contributor(): BelongsTo
    {
        return $this->belongsTo(Contributor::class);
    }

    public function people(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'historical_event_person')->withPivot('role');
    }
}
