<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Shared\Services\Audit;
use App\Domain\Wallet\Services\Reconciler;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReconcileLedgerCommand extends Command
{
    protected $signature = 'gigly:reconcile {--repair : rebuild cached balances from ledger entries}';

    protected $description = 'Prove the ledger balances and matches gateway totals';

    public function handle(Reconciler $reconciler): int
    {
        if ($this->option('repair')) {
            $this->warn("Repaired {$reconciler->repairCache()} cached balances.");
        }

        $problems = $reconciler->check();

        if ($problems === []) {
            $this->info('Ledger reconciled: no discrepancies.');

            return self::SUCCESS;
        }

        foreach ($problems as $problem) {
            $this->error($problem);
        }

        // Critical logs reach Sentry and whatever alerting watches the log stream.
        Log::critical('Ledger reconciliation failed', ['problems' => $problems]);
        Audit::log('ledger.reconciliation_failed', null, ['problems' => $problems]);

        return self::FAILURE;
    }
}
