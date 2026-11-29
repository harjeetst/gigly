<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Enums;

use App\Domain\Shared\Contracts\HasStateMachine;

enum JobStatus: string implements HasStateMachine
{
    case Draft = 'draft';
    case Published = 'published';
    case Paused = 'paused';
    case Filled = 'filled';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Published, self::Cancelled],
            self::Published => [self::Paused, self::Filled, self::Closed, self::Cancelled],
            self::Paused => [self::Published, self::Closed, self::Cancelled],
            self::Filled => [self::Closed],
            self::Closed, self::Cancelled => [],
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Published, self::Paused], true);
    }
}
