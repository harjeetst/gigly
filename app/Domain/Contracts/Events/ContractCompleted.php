<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Events;

use App\Domain\Shared\Events\DomainEvent;

class ContractCompleted extends DomainEvent
{
    public function __construct(public int $contractId, public int $clientId, public int $freelancerId, public string $title) {}

    public static function name(): string
    {
        return 'contract.completed';
    }

    public function audience(): array
    {
        return [$this->clientId, $this->freelancerId];
    }
}
