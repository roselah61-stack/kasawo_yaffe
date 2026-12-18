<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The historical archive: people, historical events (the timeline), culture, oral histories,
 * media (photos, documents, audio, video), sources and contributors, plus the links between them.
 * Additive only: no existing table is changed.
 */
return new class extends Migration
{
    /** Tables that go through the draft -> review -> published workflow. */
    private const REVIEWED = ['media_items', 'people', 'historical_events', 'culture_topics', 'oral_histories'];

    public function up(): void
    {
        $review = function (Blueprint $t) {
            $t->string('status', 16)->default('draft'); // draft | in_review | published | archived
            $t->timestamp('published_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_note')->nullable();
            $t->index(['status', 'published_at']);
        };

        Schema::create('contributors', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('email')->nullable();
            $t->string('phone', 30)->nullable();
            $t->text('bio')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('media_items', function (Blueprint $t) use ($review) {
            $t->id();
            $t->string('type', 16); // photo | document | audio | video
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('disk', 32);         // which storage disk holds the file
            $t->string('path');             // object key on that disk
            $t->string('mime_type', 100)->nullable();
            $t->unsignedBigInteger('size_bytes')->nullable();
            $t->unsignedInteger('width')->nullable();
            $t->unsignedInteger('height')->nullable();
            $t->unsignedInteger('duration_seconds')->nullable();
            $t->string('date_label', 60)->nullable(); // as written: "c. 1950", "1960s"
            $t->smallInteger('year')->nullable();     // for sorting and filtering
            $t->foreignId('place_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('contributor_id')->nullable()->constrained()->nullOnDelete();
            $t->string('credit')->nullable();
            $t->string('license', 100)->nullable();
            $t->longText('transcript')->nullable(); // audio/video transcript or document text
            $review($t);
            $t->timestamps();
            $t->index(['type', 'status']);
            $t->index('year');
        });

        Schema::create('people', function (Blueprint $t) use ($review) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('other_names')->nullable();
            $t->string('born_label', 60)->nullable();
            $t->smallInteger('born_year')->nullable();
            $t->string('died_label', 60)->nullable();
            $t->smallInteger('died_year')->nullable();
            $t->string('role')->nullable(); // e.g. chief, teacher, musician
            $t->string('summary', 500)->nullable();
            $t->longText('biography')->nullable();
            $t->foreignId('portrait_media_id')->nullable()->constrained('media_items')->nullOnDelete();
            $t->foreignId('contributor_id')->nullable()->constrained()->nullOnDelete();
            $review($t);
            $t->timestamps();
        });

        Schema::create('historical_events', function (Blueprint $t) use ($review) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('date_label', 60);          // "1900s", "12 May 1962"
            $t->smallInteger('year_start')->nullable();
            $t->smallInteger('year_end')->nullable();
            $t->string('summary', 500);
            $t->longText('body')->nullable();
            $t->foreignId('place_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('cover_media_id')->nullable()->constrained('media_items')->nullOnDelete();
            $t->foreignId('contributor_id')->nullable()->constrained()->nullOnDelete();
            $t->integer('sort')->default(0);
            $review($t);
            $t->timestamps();
            $t->index(['year_start', 'sort']);
        });

        Schema::create('historical_event_person', function (Blueprint $t) {
            $t->id();
            $t->foreignId('historical_event_id')->constrained()->cascadeOnDelete();
            $t->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $t->string('role')->nullable(); // their part in the event
            $t->unique(['historical_event_id', 'person_id']);
            $t->index('person_id');
        });

        Schema::create('culture_topics', function (Blueprint $t) use ($review) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('kind', 30); // tradition | ceremony | language | food | music | craft | clan | other
            $t->string('summary', 500);
            $t->longText('body')->nullable();
            $t->foreignId('cover_media_id')->nullable()->constrained('media_items')->nullOnDelete();
            $t->foreignId('contributor_id')->nullable()->constrained()->nullOnDelete();
            $review($t);
            $t->timestamps();
            $t->index('kind');
        });

        Schema::create('oral_histories', function (Blueprint $t) use ($review) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('summary', 500)->nullable();
            $t->foreignId('narrator_person_id')->nullable()->constrained('people')->nullOnDelete();
            $t->string('narrator_name')->nullable(); // when the narrator has no person record
            $t->string('interviewer')->nullable();
            $t->date('recorded_on')->nullable();
            $t->string('language', 40)->nullable();
            $t->foreignId('audio_media_id')->nullable()->constrained('media_items')->nullOnDelete();
            $t->longText('transcript')->nullable();
            $t->foreignId('place_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('contributor_id')->nullable()->constrained()->nullOnDelete();
            $review($t);
            $t->timestamps();
        });

        Schema::create('sources', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('kind', 20); // book | article | archive | newspaper | interview | website | oral | other
            $t->string('author')->nullable();
            $t->string('publisher')->nullable();
            $t->string('date_label', 60)->nullable();
            $t->smallInteger('year')->nullable();
            $t->string('url', 500)->nullable();
            $t->string('archive_reference')->nullable(); // e.g. a box or file number
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index('kind');
        });

        // Any archive record (or advice article, place) can cite sources, with a page or timestamp.
        Schema::create('citations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->constrained()->cascadeOnDelete();
            $t->morphs('citable');
            $t->string('locator', 100)->nullable(); // "p. 42", "12:30"
            $t->string('note')->nullable();
            $t->timestamps();
            $t->unique(['source_id', 'citable_type', 'citable_id', 'locator']);
        });

        // Any record can show any number of media items (photos of a place, documents about an event, ...).
        Schema::create('media_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('media_item_id')->constrained()->cascadeOnDelete();
            $t->morphs('attachable');
            $t->string('caption')->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->unique(['media_item_id', 'attachable_type', 'attachable_id']);
        });

        Schema::create('tags', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->timestamps();
        });

        Schema::create('taggables', function (Blueprint $t) {
            $t->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $t->morphs('taggable');
            $t->primary(['tag_id', 'taggable_type', 'taggable_id']);
        });

        // Postgres enforces the allowed values (SQLite, used by the tests, relies on validation instead).
        if (DB::getDriverName() === 'pgsql') {
            foreach (self::REVIEWED as $table) {
                DB::statement("alter table {$table} add constraint {$table}_status_check check (status in ('draft','in_review','published','archived'))");
            }
            DB::statement("alter table media_items add constraint media_items_type_check check (type in ('photo','document','audio','video'))");
            DB::statement("alter table sources add constraint sources_kind_check check (kind in ('book','article','archive','newspaper','interview','website','oral','other'))");
            DB::statement("alter table culture_topics add constraint culture_topics_kind_check check (kind in ('tradition','ceremony','language','food','music','craft','clan','other'))");
            DB::statement('alter table historical_events add constraint historical_events_years_check check (year_end is null or year_start is null or year_end >= year_start)');
        }
    }

    public function down(): void
    {
        foreach (['taggables', 'tags', 'media_attachments', 'citations', 'sources', 'oral_histories', 'culture_topics',
            'historical_event_person', 'historical_events', 'people', 'media_items', 'contributors'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
