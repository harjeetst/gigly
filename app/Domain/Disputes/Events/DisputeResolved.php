<?php

declare(strict_types=1);

namespace App\Domain\Disputes\Events;

use App\Domain\Shared\Events\DomainEvent;

class DisputeResolved extends DomainEvent
{
    public function __construct(public int $disputeId, public int $contractId, public int $clientId, public int $freelancerId, public string $title, public string $outcome) {}

    public static function name(): string
    {
        return 'dispute.resolved';
    }

    public function audience(): array
    {
        return [$this->clientId, $this->freelancerId];
    }
}
