<?php

declare(strict_types=1);

namespace App\Domain\Payments\Events;

use App\Domain\Shared\Events\DomainEvent;

class TopUpSucceeded extends DomainEvent
{
    public function __construct(public int $paymentId, public int $userId, public int $amountMinor, public string $currency) {}

    public static function name(): string
    {
        return 'wallet.topped_up';
    }

    public function audience(): array
    {
        return [$this->userId];
    }
}
