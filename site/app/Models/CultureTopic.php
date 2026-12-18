<?php

namespace App\Models;

use App\Models\Concerns\HasArchiveLinks;
use App\Models\Concerns\HasReview;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Culture and traditions: ceremonies, language, food, music, crafts, clans. */
class CultureTopic extends Model
{
    use HasArchiveLinks, HasReview;

    public const KINDS = ['tradition', 'ceremony', 'language', 'food', 'music', 'craft', 'clan', 'other'];

    protected $fillable = ['title', 'slug', 'kind', 'summary', 'body', 'cover_media_id', 'contributor_id', 'status', 'published_at', 'review_note'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class, 'cover_media_id');
    }

    public function contributor(): BelongsTo
    {
        return $this->belongsTo(Contributor::class);
    }
}
