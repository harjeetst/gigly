<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Events;

use App\Domain\Shared\Events\DomainEvent;

class RevisionRequested extends DomainEvent
{
    public function __construct(public int $milestoneId, public int $contractId, public int $freelancerId, public string $title) {}

    public static function name(): string
    {
        return 'milestone.revision_requested';
    }

    public function audience(): array
    {
        return [$this->freelancerId];
    }
}
