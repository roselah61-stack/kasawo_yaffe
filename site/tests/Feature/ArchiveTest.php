<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Contributor;
use App\Models\CultureTopic;
use App\Models\HistoricalEvent;
use App\Models\MediaItem;
use App\Models\OralHistory;
use App\Models\Person;
use App\Models\Place;
use App\Models\Source;
use App\Models\Tag;
use App\Models\User;
use App\Support\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function photo(array $attrs = []): MediaItem
    {
        return MediaItem::create(['type' => 'photo', 'title' => 'Old market', 'slug' => 'old-market-'.uniqid(), 'disk' => 'public', 'path' => 'archive/market.jpg', ...$attrs]);
    }

    public function test_archive_tables_exist_and_existing_tables_are_untouched(): void
    {
        foreach (['contributors', 'media_items', 'people', 'historical_events', 'historical_event_person', 'culture_topics',
            'oral_histories', 'sources', 'citations', 'media_attachments', 'tags', 'taggables'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "missing table {$table}");
        }
        $this->assertSame(12, DB::table('categories')->count());
        $this->assertFalse(Schema::hasColumn('articles', 'status'));
    }

    public function test_events_link_to_people_places_media_and_sources(): void
    {
        $place = Place::firstOrFail();
        $event = HistoricalEvent::create(['title' => 'Trading centre founded', 'slug' => 'trading-centre', 'date_label' => '1950s', 'year_start' => 1950, 'summary' => 'Shops open on the main road.', 'place_id' => $place->id]);
        $chief = Person::create(['name' => 'Ssaabaganzi Example', 'slug' => 'ssaabaganzi', 'role' => 'Chief']);
        $event->people()->attach($chief, ['role' => 'Opened the market']);
        $photo = $this->photo(['place_id' => $place->id]);
        $event->media()->attach($photo, ['caption' => 'The first shops', 'sort' => 1]);
        $book = Source::create(['title' => 'History of Kyaggwe', 'kind' => 'book', 'author' => 'A. Historian', 'year' => 1971]);
        $event->sources()->attach($book, ['locator' => 'p. 42']);

        $event->refresh();
        $this->assertSame('Opened the market', $event->people->first()->pivot->role);
        $this->assertTrue($chief->historicalEvents->first()->is($event));
        $this->assertSame('The first shops', $event->media->first()->pivot->caption);
        $this->assertTrue($photo->historicalEvents->first()->is($event));
        $this->assertTrue($photo->place->is($place));
        $this->assertSame('p. 42', $event->sources->first()->pivot->locator);
        $this->assertTrue($place->historicalEvents->first()->is($event));
        // Short, stable type names are stored in the link tables.
        $this->assertSame('historical_event', DB::table('media_attachments')->value('attachable_type'));
        $this->assertSame('historical_event', DB::table('citations')->value('citable_type'));
    }

    public function test_articles_and_places_can_cite_sources_and_show_media(): void
    {
        $article = Article::firstOrFail();
        $paper = Source::create(['title' => 'New Vision, 3 March 1988', 'kind' => 'newspaper']);
        $article->sources()->attach($paper, ['locator' => 'p. 5']);
        $place = Place::firstOrFail();
        $place->media()->attach($this->photo());
        $place->tags()->attach(Tag::create(['name' => 'Waterfalls', 'slug' => 'waterfalls']));

        $this->assertTrue($article->sources()->first()->is($paper));
        $this->assertTrue($paper->articles()->first()->is($article));
        $this->assertCount(1, $place->media);
        $this->assertSame('waterfalls', $place->tags->first()->slug);
    }

    public function test_oral_history_culture_and_contributors(): void
    {
        $elder = Person::create(['name' => 'Jjajja Example', 'slug' => 'jjajja', 'born_label' => 'c. 1930', 'born_year' => 1930]);
        $giver = Contributor::create(['name' => 'Nakato family', 'slug' => 'nakato-family']);
        $audio = $this->photo(['type' => 'audio', 'path' => 'archive/interview.mp3', 'duration_seconds' => 1800, 'contributor_id' => $giver->id]);
        $story = OralHistory::create(['title' => 'Growing up by the falls', 'slug' => 'growing-up', 'narrator_person_id' => $elder->id, 'audio_media_id' => $audio->id, 'transcript' => '...', 'recorded_on' => '2026-11-02', 'contributor_id' => $giver->id]);
        $culture = CultureTopic::create(['title' => 'Kwanjula', 'slug' => 'kwanjula', 'kind' => 'ceremony', 'summary' => 'The introduction ceremony.']);

        $this->assertSame('Jjajja Example', $story->narratorName());
        $this->assertTrue($story->audio->is($audio));
        $this->assertTrue($elder->oralHistories->first()->is($story));
        $this->assertCount(1, $giver->oralHistories);
        $this->assertSame('ceremony', $culture->kind);
    }

    public function test_review_workflow_controls_what_is_public(): void
    {
        $reviewer = User::factory()->create(['is_admin' => true]);
        $draft = Person::create(['name' => 'Draft Person', 'slug' => 'draft-person']);
        $inReview = Person::create(['name' => 'Waiting Person', 'slug' => 'waiting', 'status' => 'in_review']);
        $future = Person::create(['name' => 'Scheduled', 'slug' => 'scheduled', 'status' => 'published', 'published_at' => now()->addDay()]);

        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertSame(0, Person::published()->count());
        $this->assertSame(1, Person::awaitingReview()->count());

        $inReview->publish($reviewer, 'Checked with the family');
        $this->assertSame(['waiting'], Person::published()->pluck('slug')->all());
        $this->assertTrue($inReview->fresh()->reviewer->is($reviewer));
        $this->assertNotNull($inReview->fresh()->reviewed_at);
        $this->assertFalse($future->isPublished());
    }

    public function test_deleting_records_keeps_links_consistent(): void
    {
        $person = Person::create(['name' => 'P', 'slug' => 'p']);
        $event = HistoricalEvent::create(['title' => 'E', 'slug' => 'e', 'date_label' => '1900s', 'summary' => 'S']);
        $event->people()->attach($person);
        $photo = $this->photo();
        $person->update(['portrait_media_id' => $photo->id]);

        $event->delete();
        $this->assertSame(0, DB::table('historical_event_person')->count());
        $photo->delete();
        $this->assertNull($person->fresh()->portrait_media_id);
    }

    public function test_uploads_go_to_the_configured_media_disk(): void
    {
        config(['kasawo.media_disk' => 'neon']);
        Storage::fake('neon');
        $this->assertSame('neon', Media::disk());

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post('/admin/places', [
            'name' => 'Old Mill', 'type' => 'Culture', 'summary' => 'Where grain was ground.',
            'image' => UploadedFile::fake()->image('mill.png'),
        ])->assertRedirect('/admin/places');

        $place = Place::where('name', 'Old Mill')->firstOrFail();
        Storage::disk('neon')->assertExists($place->image);
        $this->assertStringContainsString($place->image, $place->imageUrl());
    }
}
