<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Services;

use App\Domain\Contracts\Enums\ContractStatus;
use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Events\ContractCompleted;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Shared\Services\Outbox;
use Illuminate\Support\Collection;

/** Derives the contract's state from its milestones. Call with the contract row locked. */
class ContractProgress
{
    public function sync(Contract $contract): void
    {
        /** @var Collection<int, MilestoneStatus> $states */
        $states = Milestone::query()->where('contract_id', $contract->id)->lockForUpdate()->get()->map->status;
        $target = $this->target($states, $contract->status);

        if ($target === $contract->status) {
            return;
        }

        $contract->transitionTo($target, $target === ContractStatus::Completed ? ['completed_at' => now()] : []);

        if ($target === ContractStatus::Completed) {
            Outbox::record(new ContractCompleted($contract->id, $contract->client_id, $contract->freelancer_id, $contract->title));
        }
    }

    /** @param  Collection<int, MilestoneStatus>  $states */
    private function target(Collection $states, ContractStatus $current): ContractStatus
    {
        if ($current->isFinished()) {
            return $current;
        }

        if ($states->contains(MilestoneStatus::Disputed)) {
            return ContractStatus::Disputed;
        }

        if ($states->contains(MilestoneStatus::Submitted)) {
            return ContractStatus::InReview;
        }

        if ($states->every(fn (MilestoneStatus $s) => $s->isSettled())) {
            return $states->contains(MilestoneStatus::Released) || $states->contains(MilestoneStatus::Split)
                ? ContractStatus::Completed
                : ContractStatus::Cancelled;
        }

        $started = $states->contains(fn (MilestoneStatus $s) => $s !== MilestoneStatus::Pending && $s !== MilestoneStatus::Cancelled);

        return $started ? ContractStatus::Active : $current;
    }
}
