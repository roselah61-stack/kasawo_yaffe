<?php

namespace App\Models\Concerns;

use App\Models\MediaItem;
use App\Models\Source;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/** Lets any record carry photos/documents/audio, cite sources, and be tagged. */
trait HasArchiveLinks
{
    public function media(): MorphToMany
    {
        return $this->morphToMany(MediaItem::class, 'attachable', 'media_attachments')
            ->withPivot('caption', 'sort')->orderByPivot('sort');
    }

    public function sources(): MorphToMany
    {
        return $this->morphToMany(Source::class, 'citable', 'citations')
            ->withPivot('locator', 'note')->withTimestamps();
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
}
