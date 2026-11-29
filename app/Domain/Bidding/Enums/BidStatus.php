<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Enums;

use App\Domain\Shared\Contracts\HasStateMachine;

enum BidStatus: string implements HasStateMachine
{
    case Submitted = 'submitted';
    case Shortlisted = 'shortlisted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Submitted => [self::Shortlisted, self::Accepted, self::Rejected, self::Withdrawn],
            self::Shortlisted => [self::Accepted, self::Rejected, self::Withdrawn],
            self::Accepted, self::Rejected, self::Withdrawn => [],
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Submitted || $this === self::Shortlisted;
    }
}
