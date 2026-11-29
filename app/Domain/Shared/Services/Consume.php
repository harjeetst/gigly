<?php

declare(strict_types=1);

namespace App\Domain\Shared\Services;

use App\Domain\Shared\Events\DomainEvent;
use Closure;
use Illuminate\Support\Facades\DB;

class Consume
{
    /**
     * Runs the handler at most once per (event, consumer). The marker and the handler's
     * database writes commit together, so a failed handler is retried.
     */
    public static function once(DomainEvent $event, string $consumer, Closure $handler): void
    {
        DB::transaction(function () use ($event, $consumer, $handler) {
            $inserted = DB::table('processed_events')->insertOrIgnore([
                'event_id' => $event->eventId,
                'consumer' => $consumer,
                'processed_at' => now(),
            ]);

            if ($inserted === 1) {
                $handler();
            }
        });
    }
}
