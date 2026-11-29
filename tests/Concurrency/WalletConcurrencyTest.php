<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use App\Domain\Wallet\Enums\AccountType;
use App\Domain\Wallet\Exceptions\InsufficientFunds;
use App\Domain\Wallet\Models\LedgerTransaction;
use App\Domain\Wallet\Services\Movements;
use App\Domain\Wallet\Services\Reconciler;

it('never overdraws when many spends race', function () {
    $client = User::factory()->client()->create();
    fund($client, 1_000);

    // Eight workers each try to hold $3.00 of a $10.00 balance: only three can win.
    $results = inParallel(8, fn (int $i) => app(Movements::class)->holdEscrow($client->id, usd(300), "race:{$i}"));

    expect(array_count_values($results))->toEqual(['ok' => 3, InsufficientFunds::class => 5])
        ->and(balanceOf($client, AccountType::Available))->toBe(100)
        ->and(balanceOf($client, AccountType::Escrow))->toBe(900);

    externalTotals(['USD' => 1_000]);
    expect(app(Reconciler::class)->check())->toBe([]);
});

it('applies one movement when the same key arrives concurrently', function () {
    $client = User::factory()->client()->create();

    $results = inParallel(6, fn () => app(Movements::class)->topUp($client->id, usd(500), 'webhook-1'));

    expect($results)->each->toBe('ok')
        ->and(LedgerTransaction::query()->where('idempotency_key', 'webhook-1')->count())->toBe(1)
        ->and(balanceOf($client, AccountType::Available))->toBe(500);
});

it('does not deadlock on transfers in opposite directions', function () {
    [$a, $b] = User::factory()->client()->count(2)->create()->all();
    fund($a, 10_000);
    fund($b, 10_000);

    foreach ([[$a, $b], [$b, $a]] as [$user]) {
        app(Movements::class)->holdEscrow($user->id, usd(5_000), "seed:{$user->id}");
    }

    $results = inParallel(8, function (int $i) use ($a, $b) {
        [$from, $to] = $i % 2 === 0 ? [$a, $b] : [$b, $a];
        app(Movements::class)->release($from->id, $to->id, usd(100), 1000, "x:{$i}");
    });

    expect($results)->each->toBe('ok')
        ->and(balanceOf($a, AccountType::Available))->toBe(5_360)
        ->and(balanceOf($b, AccountType::Available))->toBe(5_360)
        ->and(balanceOf(null, AccountType::PlatformFees))->toBe(80);
});
