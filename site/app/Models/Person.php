<?php

namespace App\Models;

use App\Models\Concerns\HasArchiveLinks;
use App\Models\Concerns\HasReview;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A person in Kasawo's history, with a biography. */
class Person extends Model
{
    use HasArchiveLinks, HasReview;

    protected $table = 'people';

    protected $fillable = [
        'name', 'slug', 'other_names', 'born_label', 'born_year', 'died_label', 'died_year', 'role', 'summary',
        'biography', 'portrait_media_id', 'contributor_id', 'status', 'published_at', 'review_note',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function portrait(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class, 'portrait_media_id');
    }

    public function contributor(): BelongsTo
    {
        return $this->belongsTo(Contributor::class);
    }

    public function historicalEvents(): BelongsToMany
    {
        return $this->belongsToMany(HistoricalEvent::class, 'historical_event_person')->withPivot('role');
    }

    public function oralHistories(): HasMany
    {
        return $this->hasMany(OralHistory::class, 'narrator_person_id');
    }
}
