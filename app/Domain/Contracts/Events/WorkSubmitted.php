<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Events;

use App\Domain\Shared\Events\DomainEvent;

class WorkSubmitted extends DomainEvent
{
    public function __construct(public int $milestoneId, public int $contractId, public int $clientId, public string $title) {}

    public static function name(): string
    {
        return 'milestone.submitted';
    }

    public function audience(): array
    {
        return [$this->clientId];
    }
}
