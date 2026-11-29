<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Services;

use App\Domain\Wallet\Contracts\ExternalTotals;
use Illuminate\Support\Facades\DB;

class Reconciler
{
    public function __construct(private ExternalTotals $external) {}

    /**
     * Proves the books. Runs in one transaction so every check sees the same snapshot.
     *
     * @return list<string> human readable discrepancies; empty means the ledger is sound
     */
    public function check(): array
    {
        return DB::transaction(function () {
            $problems = [];

            $unbalanced = DB::table('ledger_entries')
                ->select('ledger_transaction_id', 'currency')
                ->groupBy('ledger_transaction_id', 'currency')
                ->havingRaw('SUM(amount) <> 0')
                ->get();

            foreach ($unbalanced as $row) {
                $problems[] = "Transaction {$row->ledger_transaction_id} does not balance in {$row->currency}.";
            }

            foreach ($this->drifted() as $row) {
                $problems[] = "Account {$row->id} caches {$row->balance} but its entries sum to {$row->actual}.";
            }

            $totals = DB::table('ledger_accounts')->selectRaw('currency, SUM(balance) AS total')->groupBy('currency')->get();

            foreach ($totals as $row) {
                if ((int) $row->total !== 0) {
                    $problems[] = "Balances in {$row->currency} sum to {$row->total} instead of zero.";
                }
            }

            $held = $this->external->netHeld();
            $clearing = DB::table('ledger_accounts')->where('type', 'gateway_clearing')->pluck('balance', 'currency');

            foreach (array_unique([...array_keys($held), ...$clearing->keys()->all()]) as $currency) {
                $ledger = -(int) ($clearing[$currency] ?? 0);
                $gateway = $held[$currency] ?? 0;

                if ($ledger !== $gateway) {
                    $problems[] = "Gateway mismatch in {$currency}: ledger holds {$ledger}, gateway records {$gateway}.";
                }
            }

            return $problems;
        });
    }

    /** Rebuilds cached balances from the entries, which are the source of truth. */
    public function repairCache(): int
    {
        return DB::transaction(function () {
            DB::table('ledger_accounts')->orderBy('owner_key')->lockForUpdate()->get(['id']);
            $rows = $this->drifted();

            foreach ($rows as $row) {
                DB::table('ledger_accounts')->where('id', $row->id)->update(['balance' => (int) $row->actual]);
            }

            return count($rows);
        });
    }

    /** @return list<object{id: int, balance: int, actual: string}> */
    private function drifted(): array
    {
        /** @var list<object{id: int, balance: int, actual: string}> */
        return DB::table('ledger_accounts as a')
            ->leftJoin('ledger_entries as e', 'e.ledger_account_id', '=', 'a.id')
            ->select('a.id', 'a.balance', DB::raw('COALESCE(SUM(e.amount), 0) AS actual'))
            ->groupBy('a.id', 'a.balance')
            ->havingRaw('a.balance <> COALESCE(SUM(e.amount), 0)')
            ->get()->all();
    }
}
