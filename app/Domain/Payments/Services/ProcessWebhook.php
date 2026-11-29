<?php

declare(strict_types=1);

namespace App\Domain\Payments\Services;

use App\Domain\Payments\Data\GatewayEventData;
use App\Domain\Payments\Enums\GatewayEventType;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Events\TopUpSucceeded;
use App\Domain\Payments\Exceptions\EventOutOfOrder;
use App\Domain\Payments\Jobs\AdvanceFundingSaga;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\Refund;
use App\Domain\Shared\Services\Outbox;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Services\Movements;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Applies one verified event. Every branch is safe to repeat and tolerant of ordering. */
class ProcessWebhook
{
    public function __construct(private Movements $movements) {}

    public function apply(GatewayEventData $event): void
    {
        match ($event->type) {
            GatewayEventType::PaymentSucceeded => $this->succeeded($event),
            GatewayEventType::PaymentFailed => $this->failed($event),
            GatewayEventType::RefundSucceeded => $this->refunded($event),
            GatewayEventType::Ignored => null,
        };
    }

    private function succeeded(GatewayEventData $event): void
    {
        $payment = $this->payment($event);

        if ($payment->status === PaymentStatus::Succeeded) {
            return;
        }

        if ($event->amountMinor !== $payment->amount_minor || $event->currency !== $payment->currency) {
            throw new RuntimeException("Amount or currency mismatch for payment {$payment->id}.");
        }

        $payment->transitionTo(PaymentStatus::Succeeded, array_filter(['gateway_intent' => $event->intent]));
        $this->movements->topUp($payment->user_id, $payment->money(), "payment:{$payment->id}", $payment);
        Outbox::record(new TopUpSucceeded($payment->id, $payment->user_id, $payment->amount_minor, $payment->currency));

        if ($payment->saga_id !== null) {
            DB::afterCommit(fn () => AdvanceFundingSaga::dispatch($payment->saga_id));
        }
    }

    private function failed(GatewayEventData $event): void
    {
        $payment = $this->payment($event);

        // A failure that arrives after success is stale and changes nothing.
        if ($payment->status === PaymentStatus::Pending) {
            $payment->transitionTo(PaymentStatus::Failed);
        }
    }

    private function refunded(GatewayEventData $event): void
    {
        $known = Refund::query()->where('gateway_reference', $event->refundReference)->lockForUpdate()->first();

        if ($known) {
            $known->update(['status' => 'succeeded']);

            return;
        }

        // A refund started outside the app, for example from the gateway dashboard.
        $payment = Payment::query()
            ->when($event->intent, fn ($q) => $q->where('gateway_intent', $event->intent), fn ($q) => $q->where('gateway_reference', $event->reference))
            ->lockForUpdate()->first();

        if (! $payment || $payment->status !== PaymentStatus::Succeeded) {
            throw new EventOutOfOrder('Refund received before its payment succeeded.');
        }

        $amount = Money::of((int) $event->amountMinor, $payment->currency);

        if ($amount->amount <= 0 || $amount->amount > $payment->refundableMinor()) {
            throw new RuntimeException("Refund amount exceeds what is refundable on payment {$payment->id}.");
        }

        $refund = Refund::create([
            'payment_id' => $payment->id,
            'amount_minor' => $amount->amount,
            'currency' => $amount->currency,
            'gateway_reference' => $event->refundReference,
            'idempotency_key' => "gateway-refund:{$event->refundReference}",
            'status' => 'succeeded',
        ]);

        // Fails if the money has been spent; the event then lands in the dead letter table for a human.
        $this->movements->refundToGateway($payment->user_id, $amount, "refund:{$refund->id}", $refund);
    }

    private function payment(GatewayEventData $event): Payment
    {
        return Payment::query()->where('gateway_reference', $event->reference)->lockForUpdate()->first()
            // The event can beat our own save of the session reference.
            ?? throw new EventOutOfOrder("Unknown payment reference {$event->reference}.");
    }
}
