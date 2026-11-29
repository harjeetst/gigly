<?php

declare(strict_types=1);

use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Models\Saga;
use App\Domain\Contracts\Sagas\MilestoneFundingSaga;
use App\Domain\Identity\Models\User;
use App\Domain\Payments\Actions\CreateTopUp;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Exceptions\InvalidSignature;
use App\Domain\Payments\Gateways\FakeGateway;
use App\Domain\Payments\Gateways\StripeGateway;
use App\Domain\Payments\Models\DeadLetter;
use App\Domain\Payments\Models\GatewayEvent;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Sagas\RefundSaga;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Wallet\Enums\AccountType;
use App\Domain\Wallet\Services\Reconciler;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->user = User::factory()->client()->create();
});

function topUp(User $user, int $amount = 10_000, string $key = 'k'): Payment
{
    return app(CreateTopUp::class)->handle($user->id, usd($amount), $key);
}

/** @param array<string, mixed> $overrides */
function webhook(Payment $payment, string $type = 'payment.succeeded', array $overrides = [], ?string $signature = null): TestResponse
{
    $payload = (string) json_encode($overrides + [
        'id' => 'evt_'.$type.'_'.$payment->id, 'type' => $type, 'reference' => $payment->gateway_reference,
        'amount' => $payment->amount_minor, 'currency' => $payment->currency,
    ]);

    return test()->call('POST', '/webhooks/fake', server: [
        'HTTP_X_FAKE_SIGNATURE' => $signature ?? app(FakeGateway::class)->sign($payload),
        'CONTENT_TYPE' => 'application/json',
    ], content: $payload);
}

function reconciles(): bool
{
    return app(Reconciler::class)->check() === [];
}

it('creates one checkout per idempotency key', function () {
    expect(topUp($this->user)->id)->toBe(topUp($this->user)->id)->and(Payment::count())->toBe(1)
        ->and(fn () => topUp($this->user, 20_000))->toThrow(DomainRuleException::class);
});

it('rejects forged webhooks', function () {
    webhook(topUp($this->user), signature: 'forged')->assertStatus(400);

    expect(GatewayEvent::count())->toBe(0)->and(balanceOf($this->user, AccountType::Available))->toBe(0);
});

it('credits once no matter how often the event is delivered', function () {
    $payment = topUp($this->user);

    webhook($payment)->assertOk();
    webhook($payment)->assertOk();
    // A second event id describing the same success.
    webhook($payment, overrides: ['id' => 'evt_other'])->assertOk();

    expect(balanceOf($this->user, AccountType::Available))->toBe(10_000)
        ->and(GatewayEvent::count())->toBe(2)
        ->and(GatewayEvent::query()->first()?->payload)->toContain($payment->gateway_reference)
        ->and(reconciles())->toBeTrue();
});

it('ignores a stale failure after success and honours a late success after failure', function () {
    $first = topUp($this->user, key: 'a');
    webhook($first);
    webhook($first, 'payment.failed');

    $second = topUp($this->user, key: 'b');
    webhook($second, 'payment.failed');
    webhook($second);

    expect($first->fresh()?->status)->toBe(PaymentStatus::Succeeded)
        ->and($second->fresh()?->status)->toBe(PaymentStatus::Succeeded)
        ->and(balanceOf($this->user, AccountType::Available))->toBe(20_000);
});

it('dead-letters an amount mismatch without moving money', function () {
    $payment = topUp($this->user);

    webhook($payment, overrides: ['amount' => 1]);

    expect(balanceOf($this->user, AccountType::Available))->toBe(0)
        ->and(DeadLetter::query()->value('error'))->toContain('mismatch')
        ->and(GatewayEvent::query()->value('status'))->toBe('failed');
});

it('dead-letters a refund that arrives before its payment, then succeeds on replay', function () {
    $payment = topUp($this->user);
    $refund = ['id' => 'evt_early', 'amount' => 4_000, 'refund_reference' => 're_ext'];

    webhook($payment, 'refund.succeeded', $refund);
    expect(DeadLetter::count())->toBe(1);

    webhook($payment);
    webhook($payment, 'refund.succeeded', $refund);

    expect(balanceOf($this->user, AccountType::Available))->toBe(6_000)
        ->and(GatewayEvent::query()->where('event_id', 'evt_early')->value('status'))->toBe('processed')
        ->and(DeadLetter::query()->whereNull('resolved_at')->count())->toBe(0)
        ->and(reconciles())->toBeTrue();
});

it('pays through checkout and then funds the waiting milestone', function () {
    $contract = contractFor(50_000);
    $milestone = $contract->milestones->first();
    $client = $contract->client;
    fund($client, 10_000);

    $url = app(MilestoneFundingSaga::class)->start($milestone);
    expect($url)->toContain('/fake-checkout/');
    $payment = Payment::query()->firstOrFail();
    expect($payment->amount_minor)->toBe(40_000);

    $this->actingAs($client)->get($url)->assertOk();
    $this->actingAs(User::factory()->client()->create())->get($url)->assertForbidden();
    $this->actingAs($client)->post("/fake-checkout/{$payment->id}", ['outcome' => 'success'])->assertRedirect('/wallet');

    expect($milestone->fresh()?->status)->toBe(MilestoneStatus::Funded)
        ->and(Saga::query()->value('state'))->toBe('completed')
        ->and(balanceOf($client, AccountType::Escrow))->toBe(50_000);
});

it('refunds to the card once', function () {
    $payment = topUp($this->user);
    webhook($payment);

    app(RefundSaga::class)->handle($payment->fresh(), usd(10_000), 'r1');
    app(RefundSaga::class)->handle($payment->fresh(), usd(10_000), 'r1');

    expect(balanceOf($this->user, AccountType::Available))->toBe(0)
        ->and(fn () => app(RefundSaga::class)->handle($payment->fresh(), usd(1), 'r2'))->toThrow(DomainRuleException::class)
        ->and(reconciles())->toBeTrue();
});

it('compensates when the gateway declines a refund', function () {
    $payment = topUp($this->user, FakeGateway::DECLINED_REFUND);
    webhook($payment);

    expect(fn () => app(RefundSaga::class)->handle($payment->fresh(), usd(FakeGateway::DECLINED_REFUND), 'r'))->toThrow(DomainRuleException::class)
        ->and(balanceOf($this->user, AccountType::Available))->toBe(FakeGateway::DECLINED_REFUND)
        ->and(Saga::query()->value('state'))->toBe('compensated')
        ->and(reconciles())->toBeTrue();
});

it('verifies Stripe signatures and normalises events', function () {
    $gateway = new StripeGateway('sk_test_x', 'whsec_test');
    $payload = (string) json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'checkout.session.completed',
        'data' => ['object' => ['id' => 'cs_1', 'object' => 'checkout.session', 'payment_status' => 'paid', 'amount_total' => 500, 'currency' => 'usd', 'payment_intent' => 'pi_1']]]);
    $time = time();
    $signature = "t={$time},v1=".hash_hmac('sha256', "{$time}.{$payload}", 'whsec_test');

    $event = $gateway->parseWebhook($payload, $signature);

    expect($event->type->value)->toBe('payment.succeeded')->and($event->amountMinor)->toBe(500)->and($event->currency)->toBe('USD')
        ->and(fn () => $gateway->parseWebhook($payload, 't=1,v1=bad'))->toThrow(InvalidSignature::class);
});
