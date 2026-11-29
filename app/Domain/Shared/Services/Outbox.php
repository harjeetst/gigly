<?php

declare(strict_types=1);

namespace App\Domain\Shared\Services;

use App\Domain\Shared\Events\DomainEvent;
use App\Domain\Shared\Jobs\RelayOutbox;
use App\Domain\Shared\Models\OutboxMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Outbox
{
    /**
     * Stores the event in the caller's transaction, so it exists if and only if the change committed.
     */
    public static function record(DomainEvent $event): void
    {
        OutboxMessage::create([
            'event_id' => (string) Str::uuid(),
            'event_class' => $event::class,
            'payload' => $event->payload(),
        ]);

        DB::afterCommit(fn () => RelayOutbox::dispatch());
    }
}
