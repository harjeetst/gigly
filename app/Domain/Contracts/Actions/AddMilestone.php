<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Actions;

use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Support\Facades\DB;

class AddMilestone
{
    public function handle(Contract $contract, string $title, Money $amount): Milestone
    {
        return DB::transaction(function () use ($contract, $title, $amount) {
            $contract = Contract::query()->lockForUpdate()->findOrFail($contract->id);

            if ($contract->status->isFinished() || $amount->currency !== $contract->currency || $amount->amount < 100) {
                throw new DomainRuleException(__('That milestone cannot be added.'), 422);
            }

            $milestone = new Milestone;
            $milestone->forceFill([
                'contract_id' => $contract->id,
                'position' => (int) Milestone::query()->where('contract_id', $contract->id)->max('position') + 1,
                'title' => $title,
                'amount_minor' => $amount->amount,
                'currency' => $amount->currency,
            ])->save();

            $contract->forceFill(['total_minor' => $contract->total_minor + $amount->amount])->save();

            return $milestone;
        });
    }
}
