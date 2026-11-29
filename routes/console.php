<?php

declare(strict_types=1);

use App\Domain\Identity\Models\FreelancerProfile;
use App\Domain\Shared\Jobs\PruneConsumerMarkers;
use App\Domain\Shared\Jobs\PruneOutbox;
use App\Domain\Shared\Jobs\RelayOutbox;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Schedule;

Schedule::command('horizon:snapshot')->everyFiveMinutes();
Schedule::command('queue:prune-batches --hours=48')->daily();
Schedule::job(new RelayOutbox)->everyMinute();
Schedule::command('gigly:close-stale-jobs')->dailyAt('01:00')->onOneServer()->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('gigly:reconcile')->dailyAt('02:00')->onOneServer()->withoutOverlapping();
Schedule::command('gigly:auto-release')->everyTenMinutes()->onOneServer()->withoutOverlapping();
Schedule::command('gigly:publish-reviews')->daily()->onOneServer();
Schedule::call(fn () => FreelancerProfile::query()
    ->where('connects_balance', '<', (int) config('gigly.connects.monthly_grant'))
    ->update(['connects_balance' => (int) config('gigly.connects.monthly_grant')]))->monthly()->name('refill-connects')->onOneServer();
// Chained because the order matters (see PruneConsumerMarkers).
Schedule::call(fn () => Bus::chain([new PruneOutbox, new PruneConsumerMarkers])->onQueue('low')->dispatch())->daily()->name('cleanup')->onOneServer();
