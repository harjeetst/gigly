<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Services;

use App\Domain\Wallet\Data\AccountRef;
use App\Domain\Wallet\Data\Line;
use App\Domain\Wallet\Enums\TransactionType;
use App\Domain\Wallet\Exceptions\IdempotencyConflict;
use App\Domain\Wallet\Exceptions\InsufficientFunds;
use App\Domain\Wallet\Models\LedgerAccount;
use App\Domain\Wallet\Models\LedgerEntry;
use App\Domain\Wallet\Models\LedgerTransaction;
use App\Domain\Wallet\Models\Wallet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The only writer of the ledger. Every movement of money is one balanced transaction.
 */
class Ledger
{
    /**
     * Posts a balanced transaction. Replaying the same idempotency key returns the
     * original transaction without moving money again.
     *
     * @param  list<Line>  $lines
     */
    public function post(TransactionType $type, string $idempotencyKey, array $lines, ?Model $reference = null, ?string $description = null): LedgerTransaction
    {
        $lines = $this->validated($lines);
        $fingerprint = $this->fingerprint($type, $lines);

        // Provision accounts outside the posting transaction so creation never happens under row locks.
        foreach ($lines as $line) {
            $this->ensureAccount($line);
        }

        return DB::transaction(function () use ($type, $idempotencyKey, $lines, $fingerprint, $reference, $description) {
            // Row locks first: concurrent posts touching the same accounts queue up here.
            $accounts = $this->lockAccounts($lines);

            try {
                $transaction = (new LedgerTransaction)->forceFill([
                    'uuid' => (string) Str::uuid(),
                    'type' => $type,
                    'idempotency_key' => $idempotencyKey,
                    'fingerprint' => $fingerprint,
                    'reference_type' => $reference?->getMorphClass(),
                    'reference_id' => $reference?->getKey(),
                    'description' => $description,
                ]);
                $transaction->save();
            } catch (UniqueConstraintViolationException) {
                $existing = LedgerTransaction::query()->where('idempotency_key', $idempotencyKey)->sharedLock()->firstOrFail();

                if (! hash_equals($existing->fingerprint, $fingerprint)) {
                    throw new IdempotencyConflict($idempotencyKey);
                }

                return $existing;
            }

            foreach ($lines as $line) {
                /** @var LedgerAccount $account */
                $account = $accounts[$line->key()];
                $balance = $account->balance + $line->amount->amount;

                if ($balance < 0 && ! $account->allow_negative) {
                    throw new InsufficientFunds;
                }

                (new LedgerEntry)->forceFill([
                    'ledger_transaction_id' => $transaction->id,
                    'ledger_account_id' => $account->id,
                    'amount' => $line->amount->amount,
                    'balance_after' => $balance,
                    'currency' => $line->amount->currency,
                ])->save();

                $account->forceFill(['balance' => $balance])->save();
            }

            return $transaction;
        }, 3);
    }

    /** Current cached balance; zero when the account does not exist yet. */
    public function balance(AccountRef $ref, string $currency): int
    {
        return (int) LedgerAccount::query()
            ->where('owner_key', $ref->ownerKey())
            ->where('type', $ref->type)
            ->where('currency', $currency)
            ->value('balance');
    }

    /**
     * @param  list<Line>  $lines
     * @return list<Line>
     */
    private function validated(array $lines): array
    {
        $sums = [];
        $seen = [];
        $result = [];

        foreach ($lines as $line) {
            if ($line->amount->isZero()) {
                continue;
            }

            if (isset($seen[$line->key()])) {
                throw new InvalidArgumentException('An account may appear only once per transaction.');
            }

            $seen[$line->key()] = true;
            $sums[$line->amount->currency] = ($sums[$line->amount->currency] ?? 0) + $line->amount->amount;
            $result[] = $line;
        }

        if (count($result) < 2 || array_filter($sums) !== []) {
            throw new InvalidArgumentException('A ledger transaction needs at least two lines that sum to zero per currency.');
        }

        return $result;
    }

    /** @param  list<Line>  $lines */
    private function fingerprint(TransactionType $type, array $lines): string
    {
        $parts = array_map(fn (Line $l) => "{$l->key()}|{$l->amount->amount}", $lines);
        sort($parts);

        return hash('sha256', $type->value.';'.implode(';', $parts));
    }

    /**
     * @param  list<Line>  $lines
     * @return array<string, LedgerAccount>
     */
    private function lockAccounts(array $lines): array
    {
        // A single locking read walks the unique index, so every caller locks in the same order.
        $locked = LedgerAccount::query()
            ->where(function (Builder $query) use ($lines) {
                foreach ($lines as $line) {
                    $query->orWhere(fn (Builder $q) => $q
                        ->where('owner_key', $line->account->ownerKey())
                        ->where('type', $line->account->type)
                        ->where('currency', $line->amount->currency));
                }
            })
            ->orderBy('owner_key')->orderBy('type')->orderBy('currency')
            ->lockForUpdate()
            ->get();

        return $this->keyed($locked);
    }

    /**
     * @param  Collection<int, LedgerAccount>  $accounts
     * @return array<string, LedgerAccount>
     */
    private function keyed(Collection $accounts): array
    {
        $map = [];

        foreach ($accounts as $account) {
            $map["{$account->owner_key}|{$account->type->value}|{$account->currency}"] = $account;
        }

        return $map;
    }

    private function ensureAccount(Line $line): void
    {
        $identity = ['owner_key' => $line->account->ownerKey(), 'type' => $line->account->type->value, 'currency' => $line->amount->currency];

        // Check before inserting: an ignored duplicate insert would take a shared lock and invite deadlocks.
        if (LedgerAccount::query()->where($identity)->exists()) {
            return;
        }

        LedgerAccount::query()->insertOrIgnore($identity + [
            'wallet_id' => $line->account->userId === null ? null : Wallet::for($line->account->userId)->id,
            'allow_negative' => $line->account->type->allowsNegative(),
            'balance' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
