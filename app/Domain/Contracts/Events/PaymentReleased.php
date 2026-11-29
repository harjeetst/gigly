<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Events;

use App\Domain\Shared\Events\DomainEvent;

class PaymentReleased extends DomainEvent
{
    public function __construct(public int $milestoneId, public int $contractId, public int $clientId, public int $freelancerId, public string $title, public int $amountMinor, public string $currency, public bool $automatic) {}

    public static function name(): string
    {
        return 'payment.released';
    }

    public function audience(): array
    {
        return [$this->freelancerId, $this->clientId];
    }
}
