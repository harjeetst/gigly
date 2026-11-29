<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Contracts;

use App\Domain\Wallet\Models\PayoutRequest;

/** Sends approved money out. Implemented by the Payments module. */
interface PayoutSender
{
    /** Must be idempotent per payout. Returns the external reference. */
    public function send(PayoutRequest $payout): string;
}
