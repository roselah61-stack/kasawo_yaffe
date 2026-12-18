<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/** A historical source or reference (book, archive file, newspaper, interview, website). */
class Source extends Model
{
    public const KINDS = ['book', 'article', 'archive', 'newspaper', 'interview', 'website', 'oral', 'other'];

    protected $fillable = ['title', 'kind', 'author', 'publisher', 'date_label', 'year', 'url', 'archive_reference', 'notes'];

    public function historicalEvents(): MorphToMany
    {
        return $this->morphedByMany(HistoricalEvent::class, 'citable', 'citations')->withPivot('locator', 'note');
    }

    public function people(): MorphToMany
    {
        return $this->morphedByMany(Person::class, 'citable', 'citations')->withPivot('locator', 'note');
    }

    public function articles(): MorphToMany
    {
        return $this->morphedByMany(Article::class, 'citable', 'citations')->withPivot('locator', 'note');
    }
}
