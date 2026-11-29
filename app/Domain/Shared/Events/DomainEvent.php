<?php

declare(strict_types=1);

namespace App\Domain\Shared\Events;

/**
 * A fact that happened in the domain. Published through the outbox.
 * Constructor properties must be public scalars so the event can be stored and rebuilt.
 */
abstract class DomainEvent
{
    /** Set by the outbox; consumers use it to deduplicate. */
    public string $eventId = '';

    /** Stable public name, used for client webhooks and logs. */
    abstract public static function name(): string;

    /** @return list<int> users concerned by this event */
    abstract public function audience(): array;

    /** @return array<string, mixed> */
    public function payload(): array
    {
        $data = get_object_vars($this);
        unset($data['eventId']);

        return $data;
    }
}
