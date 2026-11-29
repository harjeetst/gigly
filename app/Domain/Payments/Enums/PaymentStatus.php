<?php

declare(strict_types=1);

namespace App\Domain\Payments\Enums;

use App\Domain\Shared\Contracts\HasStateMachine;

enum PaymentStatus: string implements HasStateMachine
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Succeeded, self::Failed],
            // A late success after a failure means the money did arrive.
            self::Failed => [self::Succeeded],
            self::Succeeded => [],
        };
    }
}
