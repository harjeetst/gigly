<?php

declare(strict_types=1);

namespace App\Domain\Disputes\Actions;

use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Contracts\Services\ContractProgress;
use App\Domain\Disputes\Enums\DisputeOutcome;
use App\Domain\Disputes\Enums\DisputeStatus;
use App\Domain\Disputes\Events\DisputeResolved;
use App\Domain\Disputes\Models\Dispute;
use App\Domain\Identity\Models\User;
use App\Domain\Reviews\Actions\Reputation;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Services\Audit;
use App\Domain\Shared\Services\Outbox;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Services\Movements;
use Illuminate\Support\Facades\DB;

class ResolveDispute
{
    public function __construct(private Movements $movements, private ContractProgress $progress, private Reputation $reputation) {}

    /** @param  int  $freelancerMinor  only used for a split */
    public function handle(Dispute $dispute, User $admin, DisputeOutcome $outcome, string $note, int $freelancerMinor = 0): void
    {
        if (! $admin->isAdmin()) {
            throw new DomainRuleException(__('Only an admin can resolve disputes.'), 403);
        }

        DB::transaction(function () use ($dispute, $admin, $outcome, $note, $freelancerMinor) {
            // Same lock order as every other milestone change: contract, then milestone.
            $contract = Contract::query()->lockForUpdate()->findOrFail($dispute->contract_id);
            $milestone = Milestone::query()->lockForUpdate()->findOrFail($dispute->milestone_id);
            $dispute = Dispute::query()->lockForUpdate()->findOrFail($dispute->id);

            $share = match ($outcome) {
                DisputeOutcome::Release => $milestone->amount_minor,
                DisputeOutcome::Refund => 0,
                DisputeOutcome::Split => $freelancerMinor,
            };

            if ($outcome === DisputeOutcome::Split && ($share <= 0 || $share >= $milestone->amount_minor)) {
                throw new DomainRuleException(__('A split must give each side more than zero.'), 422);
            }

            $dispute->transitionTo(DisputeStatus::Resolved, [
                'outcome' => $outcome,
                'freelancer_amount_minor' => $share,
                'resolution_note' => $note,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            $milestone->transitionTo(match ($outcome) {
                DisputeOutcome::Release => MilestoneStatus::Released,
                DisputeOutcome::Refund => MilestoneStatus::Refunded,
                DisputeOutcome::Split => MilestoneStatus::Split,
            }, ['settled_at' => now()]);

            $this->movements->settleDispute(
                $contract->client_id, $contract->freelancer_id, $milestone->money(),
                Money::of($share, $milestone->currency), $contract->fee_bps, "dispute:{$dispute->id}", $dispute,
            );

            $this->progress->sync($contract);
            $this->reputation->recalculate($contract->freelancer_id);

            Outbox::record(new DisputeResolved($dispute->id, $contract->id, $contract->client_id, $contract->freelancer_id, $milestone->title, $outcome->value));
            Audit::log('dispute.resolved', $dispute, ['outcome' => $outcome->value, 'freelancer_minor' => $share], $admin->id);
        }, 3);
    }
}
