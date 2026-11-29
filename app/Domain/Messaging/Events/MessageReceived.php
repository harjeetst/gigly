<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Events;

use App\Domain\Shared\Events\DomainEvent;

class MessageReceived extends DomainEvent
{
    public function __construct(public int $messageId, public int $conversationId, public int $recipientId, public string $title) {}

    public static function name(): string
    {
        return 'message.received';
    }

    public function audience(): array
    {
        return [$this->recipientId];
    }
}
