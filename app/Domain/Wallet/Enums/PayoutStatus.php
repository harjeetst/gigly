<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Enums;

use App\Domain\Shared\Contracts\HasStateMachine;

enum PayoutStatus: string implements HasStateMachine
{
    case Requested = 'requested';
    case Paid = 'paid';
    case Rejected = 'rejected';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Requested => [self::Paid, self::Rejected],
            self::Paid, self::Rejected => [],
        };
    }
}
