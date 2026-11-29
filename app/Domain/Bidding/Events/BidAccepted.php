<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Events;

use App\Domain\Shared\Events\DomainEvent;

class BidAccepted extends DomainEvent
{
    public function __construct(public int $bidId, public int $contractId, public int $clientId, public int $freelancerId, public string $title) {}

    public static function name(): string
    {
        return 'bid.accepted';
    }

    public function audience(): array
    {
        return [$this->freelancerId, $this->clientId];
    }
}
