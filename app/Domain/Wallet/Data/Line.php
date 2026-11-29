<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Data;

use App\Domain\Shared\ValueObjects\Money;

/** One side of a transaction: positive credits the account, negative debits it. */
final readonly class Line
{
    public function __construct(public AccountRef $account, public Money $amount) {}

    public function key(): string
    {
        return "{$this->account->ownerKey()}|{$this->account->type->value}|{$this->amount->currency}";
    }
}
