<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Events;

use App\Domain\Shared\Events\DomainEvent;

class BidRejected extends DomainEvent
{
    public function __construct(public int $bidId, public int $freelancerId, public string $title) {}

    public static function name(): string
    {
        return 'bid.rejected';
    }

    public function audience(): array
    {
        return [$this->freelancerId];
    }
}
