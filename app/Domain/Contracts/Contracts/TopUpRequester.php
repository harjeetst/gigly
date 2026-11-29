<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Contracts;

use App\Domain\Shared\ValueObjects\Money;

/** Asks the payment side to collect money into a wallet. Implemented by the Payments module. */
interface TopUpRequester
{
    /** @return string the checkout URL to send the payer to */
    public function requestTopUp(int $userId, Money $amount, string $idempotencyKey, int $sagaId): string;
}
