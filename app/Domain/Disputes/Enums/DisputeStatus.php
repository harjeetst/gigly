<?php

declare(strict_types=1);

namespace App\Domain\Disputes\Enums;

use App\Domain\Shared\Contracts\HasStateMachine;

enum DisputeStatus: string implements HasStateMachine
{
    case Open = 'open';
    case UnderReview = 'under_review';
    case Resolved = 'resolved';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::UnderReview, self::Resolved],
            self::UnderReview => [self::Resolved],
            self::Resolved => [],
        };
    }
}
