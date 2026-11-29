<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Wallet\Actions\RequestPayout;
use App\Domain\Wallet\Actions\ReviewPayout;
use App\Domain\Wallet\Contracts\PayoutSender;
use App\Domain\Wallet\Enums\AccountType;
use App\Domain\Wallet\Enums\PayoutStatus;
use App\Domain\Wallet\Models\PayoutRequest;
use App\Livewire\Wallet\Index;
use Livewire\Livewire;

beforeEach(function () {
    app()->instance(PayoutSender::class, new class implements PayoutSender
    {
        public function send(PayoutRequest $payout): string
        {
            return "po_{$payout->id}";
        }
    });
    $this->user = User::factory()->freelancer()->create();
    $this->admin = User::factory()->admin()->create();
    fund($this->user, 20_000);
});

it('reserves funds on request, once per key', function () {
    $first = app(RequestPayout::class)->handle($this->user, usd(5_000), 'IBAN123', 'k');
    $again = app(RequestPayout::class)->handle($this->user, usd(5_000), 'IBAN123', 'k');

    expect($again->id)->toBe($first->id)
        ->and(balanceOf($this->user, AccountType::Available))->toBe(15_000)
        ->and(balanceOf($this->user, AccountType::PayoutPending))->toBe(5_000);
});

it('pays an approved withdrawal exactly once', function () {
    $payout = app(RequestPayout::class)->handle($this->user, usd(5_000), 'IBAN123', 'k');

    app(ReviewPayout::class)->approve($payout, $this->admin);

    expect($payout->fresh()?->status)->toBe(PayoutStatus::Paid)
        ->and(balanceOf($this->user, AccountType::PayoutPending))->toBe(0)
        ->and(fn () => app(ReviewPayout::class)->approve($payout, $this->admin))->toThrow(DomainRuleException::class)
        ->and(fn () => app(ReviewPayout::class)->reject($payout, $this->admin, 'no'))->toThrow(DomainRuleException::class);
});

it('returns the money when rejected', function () {
    $payout = app(RequestPayout::class)->handle($this->user, usd(5_000), 'IBAN123', 'k');
    app(ReviewPayout::class)->reject($payout, $this->admin, 'Unverified account');

    expect(balanceOf($this->user, AccountType::Available))->toBe(20_000);
});

it('refuses overdrafts and tiny withdrawals without creating a request', function (int $amount) {
    expect(fn () => app(RequestPayout::class)->handle($this->user, usd($amount), 'IBAN123', 'k'))->toThrow(DomainRuleException::class)
        ->and(PayoutRequest::count())->toBe(0);
})->with([20_001, 10]);

it('shows balances, filters history and withdraws from the page', function () {
    Livewire::actingAs($this->user)->test(Index::class)
        ->assertSee('$200.00')
        ->set('type', 'release')->assertSee('No transactions yet')
        ->set('type', '')
        ->set('withdrawAmount', '12.50')->set('destination', 'IBAN123')->call('withdraw')->assertHasNoErrors();

    expect(balanceOf($this->user, AccountType::PayoutPending))->toBe(1_250);
});

it('exports only the signed-in user\'s history as CSV', function () {
    $other = User::factory()->client()->create();
    fund($other, 777);

    $csv = $this->actingAs($this->user)->get('/wallet/export')->assertOk()->streamedContent();

    expect($csv)->toContain('200.00')->not->toContain('7.77');
});
