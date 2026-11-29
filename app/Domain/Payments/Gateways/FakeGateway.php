<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateways;

use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Data\CheckoutSession;
use App\Domain\Payments\Data\GatewayEventData;
use App\Domain\Payments\Enums\GatewayEventType;
use App\Domain\Payments\Exceptions\InvalidSignature;
use App\Domain\Payments\Models\Payment;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Models\PayoutRequest;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Local stand-in. Its "hosted checkout" is a page in this app, and it signs webhooks with
 * HMAC so the production verification and processing path is exercised.
 */
class FakeGateway implements PaymentGateway
{
    /** Refunds of this exact amount fail, to demonstrate saga compensation. */
    public const DECLINED_REFUND = 66_600;

    public function __construct(private string $secret) {}

    public function name(): string
    {
        return 'fake';
    }

    public function createCheckout(Payment $payment, string $returnUrl): CheckoutSession
    {
        return new CheckoutSession('fake_cs_'.Str::lower(Str::random(24)), URL::route('fake-checkout.show', ['payment' => $payment->id]));
    }

    public function refund(Payment $payment, Money $amount, string $idempotencyKey): string
    {
        if ($amount->amount === self::DECLINED_REFUND) {
            throw new RuntimeException('The fake gateway declined this refund.');
        }

        return 'fake_re_'.substr(hash('sha256', $idempotencyKey), 0, 24);
    }

    public function payout(PayoutRequest $payout): string
    {
        return 'fake_po_'.$payout->id;
    }

    public function parseWebhook(string $payload, string $signature): GatewayEventData
    {
        if (! hash_equals($this->sign($payload), $signature)) {
            throw new InvalidSignature('Bad signature.');
        }

        $data = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);

        return new GatewayEventData(
            id: (string) $data['id'],
            type: GatewayEventType::tryFrom((string) $data['type']) ?? GatewayEventType::Ignored,
            rawType: (string) $data['type'],
            reference: $data['reference'] ?? null,
            amountMinor: isset($data['amount']) ? (int) $data['amount'] : null,
            currency: $data['currency'] ?? null,
            refundReference: $data['refund_reference'] ?? null,
        );
    }

    public function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, $this->secret);
    }
}
