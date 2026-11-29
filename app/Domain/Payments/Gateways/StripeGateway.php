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
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeGateway implements PaymentGateway
{
    public function __construct(private string $secretKey, private string $webhookSecret) {}

    public function name(): string
    {
        return 'stripe';
    }

    public function createCheckout(Payment $payment, string $returnUrl): CheckoutSession
    {
        $session = $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'client_reference_id' => (string) $payment->id,
            'success_url' => $returnUrl,
            'cancel_url' => $returnUrl,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($payment->currency),
                    'unit_amount' => $payment->amount_minor,
                    'product_data' => ['name' => 'Gigly wallet top-up'],
                ],
            ]],
        ], ['idempotency_key' => "checkout:{$payment->id}"]);

        return new CheckoutSession($session->id, (string) $session->url);
    }

    public function refund(Payment $payment, Money $amount, string $idempotencyKey): string
    {
        return $this->client()->refunds->create(
            ['payment_intent' => (string) $payment->gateway_intent, 'amount' => $amount->amount],
            ['idempotency_key' => $idempotencyKey],
        )->id;
    }

    /**
     * Paying third parties needs Stripe Connect onboarding, which is not implemented.
     * The reference marks the payout for manual bank transfer (see docs/KNOWN_GAPS.md).
     */
    public function payout(PayoutRequest $payout): string
    {
        return "manual_{$payout->id}";
    }

    public function parseWebhook(string $payload, string $signature): GatewayEventData
    {
        try {
            $event = Webhook::constructEvent($payload, $signature, $this->webhookSecret);
        } catch (SignatureVerificationException|UnexpectedValueException $e) {
            throw new InvalidSignature($e->getMessage(), previous: $e);
        }

        /** @var array<string, mixed> $object */
        $object = $event->data->toArray()['object'] ?? [];
        $type = match ($event->type) {
            'checkout.session.completed' => ($object['payment_status'] ?? '') === 'paid' ? GatewayEventType::PaymentSucceeded : GatewayEventType::Ignored,
            'checkout.session.async_payment_succeeded' => GatewayEventType::PaymentSucceeded,
            'checkout.session.async_payment_failed', 'checkout.session.expired' => GatewayEventType::PaymentFailed,
            'refund.created', 'refund.updated' => ($object['status'] ?? '') === 'succeeded' ? GatewayEventType::RefundSucceeded : GatewayEventType::Ignored,
            default => GatewayEventType::Ignored,
        };
        $isRefund = $type === GatewayEventType::RefundSucceeded;

        return new GatewayEventData(
            id: $event->id,
            type: $type,
            rawType: $event->type,
            reference: $isRefund ? null : ($object['id'] ?? null),
            intent: is_string($object['payment_intent'] ?? null) ? $object['payment_intent'] : null,
            amountMinor: isset($object[$isRefund ? 'amount' : 'amount_total']) ? (int) $object[$isRefund ? 'amount' : 'amount_total'] : null,
            currency: isset($object['currency']) ? strtoupper((string) $object['currency']) : null,
            refundReference: $isRefund ? ($object['id'] ?? null) : null,
        );
    }

    private function client(): StripeClient
    {
        return new StripeClient($this->secretKey);
    }
}
