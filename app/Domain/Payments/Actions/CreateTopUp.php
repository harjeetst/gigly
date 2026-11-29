<?php

declare(strict_types=1);

namespace App\Domain\Payments\Actions;

use App\Domain\Contracts\Contracts\TopUpRequester;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Models\Payment;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Exceptions\IdempotencyConflict;

class CreateTopUp implements TopUpRequester
{
    public function __construct(private PaymentGateway $gateway) {}

    /** Repeating the key returns the same payment and checkout session. */
    public function handle(int $userId, Money $amount, string $idempotencyKey, ?int $sagaId = null): Payment
    {
        if ($amount->amount < (int) config('gigly.top_up.min') || $amount->amount > (int) config('gigly.top_up.max')) {
            throw new DomainRuleException(__('The amount is outside the allowed top-up range.'), 422);
        }

        $key = "topup:{$userId}:{$idempotencyKey}";
        $payment = Payment::query()->createOrFirst(['idempotency_key' => $key], [
            'user_id' => $userId,
            'gateway' => $this->gateway->name(),
            'amount_minor' => $amount->amount,
            'currency' => $amount->currency,
            'saga_id' => $sagaId,
        ]);

        if ($payment->amount_minor !== $amount->amount || $payment->currency !== $amount->currency) {
            throw new IdempotencyConflict($idempotencyKey);
        }

        if ($payment->gateway_reference === null) {
            // The network call stays outside any database transaction.
            $session = $this->gateway->createCheckout($payment, route('wallet.index'));
            $payment->forceFill(['gateway_reference' => $session->reference, 'checkout_url' => $session->url])->save();
        }

        return $payment;
    }

    public function requestTopUp(int $userId, Money $amount, string $idempotencyKey, int $sagaId): string
    {
        return (string) $this->handle($userId, $amount, $idempotencyKey, $sagaId)->checkout_url;
    }
}
