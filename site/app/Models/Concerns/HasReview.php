<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The draft -> in_review -> published -> archived workflow shared by archive records. */
trait HasReview
{
    public const STATUSES = ['draft', 'in_review', 'published', 'archived'];

    public function initializeHasReview(): void
    {
        $this->mergeCasts(['published_at' => 'datetime', 'reviewed_at' => 'datetime']);
        $this->attributes['status'] ??= 'draft';
    }

    /** Visible to the public: published, and the publish date has arrived. */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where($this->qualifyColumn('status'), 'published')
            ->whereNotNull($this->qualifyColumn('published_at'))
            ->where($this->qualifyColumn('published_at'), '<=', now());
    }

    public function scopeAwaitingReview(Builder $q): Builder
    {
        return $q->where($this->qualifyColumn('status'), 'in_review');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at !== null && $this->published_at->isPast();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function publish(?User $reviewer = null, ?string $note = null): static
    {
        $this->forceFill([
            'status' => 'published',
            'published_at' => $this->published_at ?? now(),
            'reviewed_by' => $reviewer?->id ?? $this->reviewed_by,
            'reviewed_at' => $reviewer ? now() : $this->reviewed_at,
            'review_note' => $note ?? $this->review_note,
        ])->save();

        return $this;
    }
}
