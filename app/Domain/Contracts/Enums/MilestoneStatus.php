<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Enums;

use App\Domain\Shared\Contracts\HasStateMachine;

enum MilestoneStatus: string implements HasStateMachine
{
    case Pending = 'pending';
    case Funded = 'funded';
    case Submitted = 'submitted';
    case RevisionRequested = 'revision_requested';
    case Disputed = 'disputed';
    case Released = 'released';
    case Refunded = 'refunded';
    case Split = 'split';
    case Cancelled = 'cancelled';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Funded, self::Cancelled],
            self::Funded => [self::Submitted, self::Refunded, self::Disputed],
            self::Submitted => [self::RevisionRequested, self::Released, self::Refunded, self::Disputed],
            self::RevisionRequested => [self::Submitted, self::Refunded, self::Disputed],
            self::Disputed => [self::Released, self::Refunded, self::Split],
            self::Released, self::Refunded, self::Split, self::Cancelled => [],
        };
    }

    public function holdsEscrow(): bool
    {
        return in_array($this, [self::Funded, self::Submitted, self::RevisionRequested, self::Disputed], true);
    }

    public function isSettled(): bool
    {
        return $this->allowedTransitions() === [];
    }
}
