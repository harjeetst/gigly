<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

use App\Domain\Shared\Contracts\HasStateMachine;

enum KycStatus: string implements HasStateMachine
{
    case NotStarted = 'not_started';
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::NotStarted => [self::Pending],
            self::Pending => [self::Verified, self::Rejected],
            self::Rejected => [self::Pending],
            self::Verified => [self::Rejected],
        };
    }
}
