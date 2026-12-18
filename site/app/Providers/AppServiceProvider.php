<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\CultureTopic;
use App\Models\HistoricalEvent;
use App\Models\MediaItem;
use App\Models\OralHistory;
use App\Models\Person;
use App\Models\Place;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Short, stable names in the polymorphic link tables (media_attachments, citations, taggables),
        // so renaming a class never orphans links; an unmapped model throws instead of writing a class path.
        Relation::enforceMorphMap([
            'article' => Article::class,
            'place' => Place::class,
            'person' => Person::class,
            'historical_event' => HistoricalEvent::class,
            'culture_topic' => CultureTopic::class,
            'oral_history' => OralHistory::class,
            'media_item' => MediaItem::class,
        ]);
    }
}
