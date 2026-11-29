<?php

declare(strict_types=1);

namespace App\Domain\Payments\Contracts;

use App\Domain\Payments\Data\CheckoutSession;
use App\Domain\Payments\Data\GatewayEventData;
use App\Domain\Payments\Exceptions\InvalidSignature;
use App\Domain\Payments\Models\Payment;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Models\PayoutRequest;

/** Everything the application needs from a payment provider. */
interface PaymentGateway
{
    public function name(): string;

    public function createCheckout(Payment $payment, string $returnUrl): CheckoutSession;

    /** @return string the gateway's refund reference; repeating a key must not refund twice */
    public function refund(Payment $payment, Money $amount, string $idempotencyKey): string;

    /** @return string the gateway's payout reference; must be idempotent per payout */
    public function payout(PayoutRequest $payout): string;

    /** @throws InvalidSignature */
    public function parseWebhook(string $payload, string $signature): GatewayEventData;
}
