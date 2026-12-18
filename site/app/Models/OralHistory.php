<?php

namespace App\Models;

use App\Models\Concerns\HasArchiveLinks;
use App\Models\Concerns\HasReview;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A recorded interview, with its audio file and transcript. */
class OralHistory extends Model
{
    use HasArchiveLinks, HasReview;

    protected $fillable = [
        'title', 'slug', 'summary', 'narrator_person_id', 'narrator_name', 'interviewer', 'recorded_on', 'language',
        'audio_media_id', 'transcript', 'place_id', 'contributor_id', 'status', 'published_at', 'review_note',
    ];

    protected function casts(): array
    {
        return ['recorded_on' => 'date'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function narrator(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'narrator_person_id');
    }

    public function audio(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class, 'audio_media_id');
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    public function contributor(): BelongsTo
    {
        return $this->belongsTo(Contributor::class);
    }

    public function narratorName(): ?string
    {
        return $this->narrator?->name ?? $this->narrator_name;
    }
}
