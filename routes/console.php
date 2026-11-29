<?php

declare(strict_types=1);

use App\Domain\Shared\Jobs\RelayOutbox;
use App\Domain\Shared\Models\OutboxMessage;
use Illuminate\Support\Facades\Schedule;

Schedule::command('horizon:snapshot')->everyFiveMinutes();
Schedule::command('queue:prune-batches --hours=48')->daily();
Schedule::job(new RelayOutbox)->everyMinute();
Schedule::command('gigly:close-stale-jobs')->dailyAt('01:00')->onOneServer()->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [OutboxMessage::class]])->daily();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('gigly:reconcile')->dailyAt('02:00')->onOneServer()->withoutOverlapping();
Schedule::command('gigly:auto-release')->everyTenMinutes()->onOneServer()->withoutOverlapping();
