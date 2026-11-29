<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Jobs\Models\JobPost;
use Illuminate\Console\Command;

class SearchSyncCommand extends Command
{
    protected $signature = 'gigly:search-sync';

    protected $description = 'Apply search index settings and re-import published jobs';

    public function handle(): int
    {
        if (config('scout.driver') !== 'meilisearch') {
            $this->info('Search driver is not Meilisearch; nothing to do.');

            return self::SUCCESS;
        }

        config(['scout.queue' => false]);
        $this->call('scout:sync-index-settings');
        $this->call('scout:flush', ['model' => JobPost::class]);
        $this->call('scout:import', ['model' => JobPost::class]);

        return self::SUCCESS;
    }
}
