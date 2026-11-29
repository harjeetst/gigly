<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Events;

use App\Domain\Shared\Events\DomainEvent;

class BidReceived extends DomainEvent
{
    public function __construct(public int $bidId, public int $jobPostId, public int $clientId, public string $title) {}

    public static function name(): string
    {
        return 'bid.received';
    }

    public function audience(): array
    {
        return [$this->clientId];
    }
}
