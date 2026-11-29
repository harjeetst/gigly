<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Enums;

use App\Domain\Shared\Contracts\HasStateMachine;

enum ContractStatus: string implements HasStateMachine
{
    case PendingFunding = 'pending_funding';
    case Active = 'active';
    case InReview = 'in_review';
    case Completed = 'completed';
    case Disputed = 'disputed';
    case Cancelled = 'cancelled';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PendingFunding => [self::Active, self::Cancelled],
            self::Active => [self::InReview, self::Completed, self::Disputed, self::Cancelled],
            self::InReview => [self::Active, self::Completed, self::Disputed, self::Cancelled],
            self::Disputed => [self::Active, self::InReview, self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function isFinished(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }
}
