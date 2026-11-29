<?php

declare(strict_types=1);

namespace App\Domain\Shared\Jobs;

use App\Domain\Shared\Events\DomainEvent;
use App\Domain\Shared\Models\OutboxMessage;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** Publishes pending outbox rows. Delivery is at-least-once. */
class RelayOutbox implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public const MAX_ATTEMPTS = 10;

    public int $uniqueFor = 60;

    public function __construct()
    {
        $this->onQueue('critical');
    }

    public function handle(): void
    {
        $lastId = 0;

        do {
            $count = DB::transaction(function () use (&$lastId) {
                $messages = OutboxMessage::query()
                    ->whereNull('published_at')
                    ->where('attempts', '<', self::MAX_ATTEMPTS)
                    ->where('id', '>', $lastId)
                    ->orderBy('id')
                    ->limit(50)
                    ->lock('for update skip locked')
                    ->get();

                foreach ($messages as $message) {
                    $lastId = $message->id;
                    $this->publish($message);
                }

                return $messages->count();
            });
        } while ($count === 50);
    }

    private function publish(OutboxMessage $message): void
    {
        try {
            $class = $message->event_class;
            abort_unless(is_subclass_of($class, DomainEvent::class), 500, "Unknown event class {$class}");

            $event = new $class(...$message->payload);
            $event->eventId = $message->event_id;
            event($event);

            $message->forceFill(['published_at' => now()])->save();
        } catch (Throwable $e) {
            report($e);
            $message->forceFill(['attempts' => $message->attempts + 1, 'last_error' => Str::limit($e->getMessage(), 1000)])->save();
        }
    }
}
