<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Models;

use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Enums\AccountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LedgerAccount extends Model
{
    // Balances are written by the Ledger service only.
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['type' => AccountType::class, 'balance' => 'integer', 'allow_negative' => 'boolean'];
    }

    /** @return HasMany<LedgerEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function money(): Money
    {
        return Money::of($this->balance, $this->currency);
    }
}
