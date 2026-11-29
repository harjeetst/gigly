<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Queries;

use App\Domain\Wallet\Enums\AccountType;
use App\Domain\Wallet\Enums\TransactionType;
use App\Domain\Wallet\Models\LedgerAccount;
use App\Domain\Wallet\Models\LedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** A user's ledger history, shared by the wallet page, CSV export and API. */
class Statement
{
    /**
     * @param  array{type?: string|null, account?: string|null, currency?: string|null, from?: string|null, to?: string|null}  $filters
     * @return Builder<LedgerEntry>
     */
    public function query(int $userId, array $filters = []): Builder
    {
        $accounts = LedgerAccount::query()->where('owner_key', "user:{$userId}")
            ->when(AccountType::tryFrom($filters['account'] ?? ''), fn (Builder $q, AccountType $t) => $q->where('type', $t))
            ->when($filters['currency'] ?? null, fn (Builder $q, string $c) => $q->where('currency', $c));

        return LedgerEntry::query()
            ->with(['transaction', 'account'])
            ->whereIn('ledger_account_id', $accounts->select('id'))
            ->when(TransactionType::tryFrom($filters['type'] ?? ''), fn (Builder $q, TransactionType $t) => $q
                ->whereHas('transaction', fn (Builder $w) => $w->where('type', $t)))
            ->when($this->date($filters['from'] ?? null), fn (Builder $q, CarbonImmutable $d) => $q->where('created_at', '>=', $d->startOfDay()))
            ->when($this->date($filters['to'] ?? null), fn (Builder $q, CarbonImmutable $d) => $q->where('created_at', '<=', $d->endOfDay()))
            ->orderByDesc('id');
    }

    /** @return list<array{month: string, in: int, out: int}> available-balance movement, oldest first */
    public function monthlyFlow(int $userId, string $currency, int $months = 6): array
    {
        $since = CarbonImmutable::now()->startOfMonth()->subMonths($months - 1);

        $rows = LedgerEntry::query()
            ->join('ledger_accounts as a', 'a.id', '=', 'ledger_entries.ledger_account_id')
            ->where('a.owner_key', "user:{$userId}")
            ->where('a.type', AccountType::Available)
            ->where('ledger_entries.currency', $currency)
            ->where('ledger_entries.created_at', '>=', $since)
            ->selectRaw("DATE_FORMAT(ledger_entries.created_at, '%Y-%m') AS month")
            ->selectRaw('SUM(GREATEST(ledger_entries.amount, 0)) AS money_in')
            ->selectRaw('SUM(GREATEST(-ledger_entries.amount, 0)) AS money_out')
            ->groupByRaw("DATE_FORMAT(ledger_entries.created_at, '%Y-%m')")
            ->toBase()->get()->keyBy('month');

        $flow = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $since->addMonths($i)->format('Y-m');
            $flow[] = ['month' => $month, 'in' => (int) ($rows[$month]->money_in ?? 0), 'out' => (int) ($rows[$month]->money_out ?? 0)];
        }

        return $flow;
    }

    private function date(?string $value): ?CarbonImmutable
    {
        return $value && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? CarbonImmutable::parse($value) : null;
    }
}
