<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Events;

use App\Domain\Shared\Events\DomainEvent;

class PayoutReviewed extends DomainEvent
{
    public function __construct(public int $payoutId, public int $userId, public string $status, public int $amountMinor, public string $currency) {}

    public static function name(): string
    {
        return 'payout.reviewed';
    }

    public function audience(): array
    {
        return [$this->userId];
    }
}
