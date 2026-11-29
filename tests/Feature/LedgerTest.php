<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Data\AccountRef;
use App\Domain\Wallet\Data\Line;
use App\Domain\Wallet\Enums\AccountType;
use App\Domain\Wallet\Enums\TransactionType;
use App\Domain\Wallet\Exceptions\IdempotencyConflict;
use App\Domain\Wallet\Exceptions\InsufficientFunds;
use App\Domain\Wallet\Models\LedgerEntry;
use App\Domain\Wallet\Models\LedgerTransaction;
use App\Domain\Wallet\Services\Ledger;
use App\Domain\Wallet\Services\Movements;
use App\Domain\Wallet\Services\Reconciler;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->client = User::factory()->client()->create();
    $this->freelancer = User::factory()->freelancer()->create();
    $this->money = app(Movements::class);
});

it('credits a wallet on top-up and keeps the books at zero', function () {
    $this->money->topUp($this->client->id, usd(100_000), 'k1');

    expect(balanceOf($this->client, AccountType::Available))->toBe(100_000)
        ->and(balanceOf(null, AccountType::GatewayClearing))->toBe(-100_000)
        ->and((int) LedgerEntry::query()->sum('amount'))->toBe(0);
});

it('moves money through escrow and takes the platform fee on release', function () {
    fund($this->client, 100_000);

    $this->money->holdEscrow($this->client->id, usd(50_000), 'hold');
    expect(balanceOf($this->client, AccountType::Escrow))->toBe(50_000)
        ->and(balanceOf($this->client, AccountType::Available))->toBe(50_000);

    $this->money->release($this->client->id, $this->freelancer->id, usd(50_000), 1000, 'release');

    expect(balanceOf($this->client, AccountType::Escrow))->toBe(0)
        ->and(balanceOf($this->freelancer, AccountType::Available))->toBe(45_000)
        ->and(balanceOf(null, AccountType::PlatformFees))->toBe(5_000);
});

it('rounds the fee down and loses no cents', function () {
    fund($this->client, 999);
    $this->money->holdEscrow($this->client->id, usd(999), 'hold');
    $this->money->release($this->client->id, $this->freelancer->id, usd(999), 1000, 'release');

    expect(balanceOf($this->freelancer, AccountType::Available))->toBe(900)
        ->and(balanceOf(null, AccountType::PlatformFees))->toBe(99);
});

it('handles a zero fee and a dispute split', function (int $toFreelancer, int $freelancerGets, int $fee, int $clientBack) {
    fund($this->client, 50_000);
    $this->money->holdEscrow($this->client->id, usd(50_000), 'hold');

    $this->money->settleDispute($this->client->id, $this->freelancer->id, usd(50_000), usd($toFreelancer), 1000, 'split');

    expect(balanceOf($this->freelancer, AccountType::Available))->toBe($freelancerGets)
        ->and(balanceOf(null, AccountType::PlatformFees))->toBe($fee)
        ->and(balanceOf($this->client, AccountType::Available))->toBe($clientBack)
        ->and(balanceOf($this->client, AccountType::Escrow))->toBe(0);
})->with([
    '60/40' => [30_000, 27_000, 3_000, 20_000],
    'all to freelancer' => [50_000, 45_000, 5_000, 0],
    'all back to client' => [0, 0, 0, 50_000],
]);

it('rejects a split outside the escrowed amount', function () {
    $this->money->settleDispute($this->client->id, $this->freelancer->id, usd(100), usd(101), 0, 'x');
})->throws(InvalidArgumentException::class);

it('refuses to overdraw and leaves no trace', function () {
    fund($this->client, 1_000);

    expect(fn () => $this->money->holdEscrow($this->client->id, usd(1_001), 'too-much'))->toThrow(InsufficientFunds::class);

    expect(balanceOf($this->client, AccountType::Available))->toBe(1_000)
        ->and(LedgerTransaction::query()->where('idempotency_key', 'too-much')->exists())->toBeFalse();
});

it('is idempotent per key', function () {
    $first = $this->money->topUp($this->client->id, usd(500), 'same');
    $second = $this->money->topUp($this->client->id, usd(500), 'same');

    expect($second->id)->toBe($first->id)
        ->and(balanceOf($this->client, AccountType::Available))->toBe(500);
});

it('replays a completed spend even though the balance is now too low', function () {
    fund($this->client, 700);
    $this->money->holdEscrow($this->client->id, usd(700), 'hold');

    $this->money->holdEscrow($this->client->id, usd(700), 'hold');

    expect(balanceOf($this->client, AccountType::Escrow))->toBe(700);
});

it('rejects reusing a key for a different movement', function () {
    $this->money->topUp($this->client->id, usd(500), 'same');
    $this->money->topUp($this->client->id, usd(900), 'same');
})->throws(IdempotencyConflict::class);

it('rejects unbalanced, single sided and cross currency transactions', function (array $amounts) {
    $lines = [new Line(AccountRef::system(AccountType::GatewayClearing), $amounts[0]), new Line(AccountRef::user($this->client->id, AccountType::Available), $amounts[1])];

    expect(fn () => app(Ledger::class)->post(TransactionType::TopUp, 'bad', $lines))->toThrow(InvalidArgumentException::class);
})->with([
    'unbalanced' => fn () => [usd(-100), usd(99)],
    'zero lines' => fn () => [usd(0), usd(0)],
    'two currencies' => fn () => [usd(-100), Money::of(100, 'EUR')],
]);

it('keeps currencies apart', function () {
    fund($this->client, 100);
    $this->money->topUp($this->client->id, Money::of(300, 'EUR'), 'eur');

    expect(balanceOf($this->client, AccountType::Available))->toBe(100)
        ->and(balanceOf($this->client, AccountType::Available, 'EUR'))->toBe(300);
});

it('forbids changing history at model and database level', function () {
    fund($this->client, 100);
    $entry = LedgerEntry::query()->firstOrFail();

    expect(fn () => $entry->forceFill(['amount' => 5])->save())->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class)
        ->and(fn () => DB::table('ledger_entries')->update(['amount' => 5]))->toThrow(QueryException::class, 'append-only')
        ->and(fn () => DB::table('ledger_transactions')->delete())->toThrow(QueryException::class, 'append-only');
});

it('reconciles a clean ledger and reports then repairs a drifted cache', function () {
    fund($this->client, 10_000);
    externalTotals(['USD' => 10_000]);
    expect(app(Reconciler::class)->check())->toBe([]);
    $this->artisan('gigly:reconcile')->assertSuccessful();

    DB::table('ledger_accounts')->where('type', 'available')->update(['balance' => 999_999]);

    expect(app(Reconciler::class)->check())->toHaveCount(2);
    $this->artisan('gigly:reconcile')->assertFailed();
    $this->artisan('gigly:reconcile', ['--repair' => true])->assertSuccessful();
    expect(balanceOf($this->client, AccountType::Available))->toBe(10_000);
});

it('reports a gateway total mismatch', function () {
    fund($this->client, 10_000);
    externalTotals(['USD' => 9_000]);

    expect(app(Reconciler::class)->check())->toHaveCount(1)->{0}->toContain('Gateway mismatch');
});

it('names system and user accounts strictly', function () {
    expect(fn () => AccountRef::user(1, AccountType::PlatformFees))->toThrow(InvalidArgumentException::class)
        ->and(fn () => AccountRef::system(AccountType::Escrow))->toThrow(InvalidArgumentException::class);
});

it('never lets domain rules leak money on a negative amount', function () {
    expect(fn () => $this->money->topUp($this->client->id, usd(-5), 'neg'))->toThrow(InvalidArgumentException::class)
        ->and(DomainRuleException::class)->toBeString();
});
