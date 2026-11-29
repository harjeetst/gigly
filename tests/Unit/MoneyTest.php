<?php

declare(strict_types=1);

use App\Domain\Shared\ValueObjects\Money;

it('parses decimals without floating point drift', function (string $input, int $minor) {
    expect(Money::fromDecimal($input, 'USD')->amount)->toBe($minor);
})->with([['0.1', 10], ['19.99', 1999], ['1000', 100000], ['-5.05', -505], ['0.29', 29]]);

it('rejects malformed amounts', function (string $input) {
    Money::fromDecimal($input, 'USD');
})->with(['1.234', 'abc', '', '1,000', '1e3'])->throws(InvalidArgumentException::class);

it('refuses to mix currencies', function () {
    Money::of(1, 'USD')->add(Money::of(1, 'EUR'));
})->throws(InvalidArgumentException::class);

it('rounds fees down so the parts never exceed the whole', function () {
    $total = Money::of(999, 'USD');
    $fee = $total->basisPoints(1000);

    expect($fee->amount)->toBe(99)
        ->and($total->subtract($fee)->add($fee)->equals($total))->toBeTrue();
});

it('formats and negates', function () {
    expect(Money::of(123456, 'USD')->format())->toBe('$1,234.56')
        ->and(Money::of(5, 'EUR')->negate()->toDecimal())->toBe('-0.05');
});
