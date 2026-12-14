<?php

namespace App\Console\Commands;

use App\Models\Category;
use Illuminate\Console\Command;

/** Seeds the database only when it has no content yet, so a permanent database is never re-seeded or overwritten. */
class SeedIfEmpty extends Command
{
    protected $signature = 'kasawo:seed-if-empty';

    protected $description = 'Load the site content (and sample data outside production) into an empty database only';

    public function handle(): int
    {
        if (Category::query()->exists()) {
            $this->info('Database already has content: seeding skipped.');

            return self::SUCCESS;
        }

        $this->info('Empty database: loading content.');
        $this->call('db:seed', ['--force' => true]);

        return self::SUCCESS;
    }
}
