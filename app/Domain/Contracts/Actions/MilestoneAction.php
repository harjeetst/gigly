<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Actions;

use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Shared\Exceptions\DomainRuleException;
use Closure;
use Illuminate\Support\Facades\DB;

abstract class MilestoneAction
{
    /**
     * Runs the callback with the contract and milestone locked, always in that order.
     *
     * @template T
     *
     * @param  Closure(Contract, Milestone): T  $callback
     * @return T
     */
    protected function locked(Milestone $milestone, Closure $callback): mixed
    {
        return DB::transaction(function () use ($milestone, $callback) {
            $contract = Contract::query()->lockForUpdate()->findOrFail($milestone->contract_id);
            $current = Milestone::query()->lockForUpdate()->findOrFail($milestone->id);

            if ($contract->status->isFinished()) {
                throw new DomainRuleException(__('This contract is closed.'));
            }

            return $callback($contract, $current);
        }, 3);
    }
}
