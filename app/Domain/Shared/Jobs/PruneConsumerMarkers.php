<?php

declare(strict_types=1);

namespace App\Domain\Shared\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Must run after PruneOutbox: a marker may be dropped only once its message can no longer be republished.
 */
class PruneConsumerMarkers implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        DB::table('processed_events')->where('processed_at', '<', now()->subDays(PruneOutbox::KEEP_DAYS * 2))->delete();
        DB::table('idempotency_keys')->where('created_at', '<', now()->subDay())->delete();
    }
}
