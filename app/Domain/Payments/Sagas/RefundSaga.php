<?php

declare(strict_types=1);

namespace App\Domain\Payments\Sagas;

use App\Domain\Contracts\Models\Saga;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\Refund;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Services\Audit;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Services\Movements;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Return wallet money to the card.
 * Steps: reserve (ledger) → gateway refund → done. Compensation: credit the wallet back.
 */
class RefundSaga
{
    public function __construct(private Movements $movements, private PaymentGateway $gateway) {}

    public function handle(Payment $payment, Money $amount, string $idempotencyKey): Refund
    {
        $key = "refund:{$payment->id}:{$idempotencyKey}";

        [$refund, $saga] = DB::transaction(function () use ($payment, $amount, $key) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($existing = Refund::query()->where('idempotency_key', $key)->first()) {
                return [$existing, Saga::query()->where('key', $key)->firstOrFail()];
            }

            if ($payment->status !== PaymentStatus::Succeeded || $amount->currency !== $payment->currency
                || ! $amount->isPositive() || $amount->amount > $payment->refundableMinor()) {
                throw new DomainRuleException(__('That amount cannot be refunded.'), 422);
            }

            $refund = Refund::create(['payment_id' => $payment->id, 'amount_minor' => $amount->amount, 'currency' => $amount->currency, 'idempotency_key' => $key]);
            // Reserve first so the money cannot be spent while the gateway works.
            $this->movements->refundToGateway($payment->user_id, $amount, "refund:{$refund->id}", $refund);
            $saga = Saga::create(['type' => 'refund', 'key' => $key, 'reference_type' => $refund->getMorphClass(), 'reference_id' => $refund->id, 'step' => 'gateway']);

            return [$refund, $saga];
        }, 3);

        if ($saga->state !== 'running') {
            return $refund;
        }

        try {
            $reference = $this->gateway->refund($payment, $amount, $key);
        } catch (Throwable $e) {
            report($e);
            $this->compensate($refund, $payment, $saga, $e->getMessage());

            throw new DomainRuleException(__('The payment provider declined the refund. Your balance is unchanged.'), 502);
        }

        $refund->update(['gateway_reference' => $reference, 'status' => 'succeeded']);
        $saga->update(['state' => 'completed', 'step' => 'done']);
        Audit::log('payment.refunded', $refund, ['amount' => $amount->amount], $payment->user_id);

        return $refund;
    }

    private function compensate(Refund $refund, Payment $payment, Saga $saga, string $error): void
    {
        DB::transaction(function () use ($refund, $payment, $saga, $error) {
            $refund->update(['status' => 'failed']);
            $this->movements->topUp($payment->user_id, Money::of($refund->amount_minor, $refund->currency), "refund:{$refund->id}:reversal", $refund);
            $saga->update(['state' => 'compensated', 'error' => $error]);
        }, 3);
    }
}
