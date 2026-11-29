<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Actions;

use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Events\PaymentReleased;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Contracts\Services\ContractProgress;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Services\Audit;
use App\Domain\Shared\Services\Outbox;
use App\Domain\Wallet\Services\Movements;

class ReleaseMilestone extends MilestoneAction
{
    public function __construct(private Movements $movements, private ContractProgress $progress) {}

    /** Client approval, or the scheduler when $automatic. Disputed milestones are never released here. */
    public function handle(Milestone $milestone, bool $automatic = false): void
    {
        // Released is final, so a repeated approval is a no-op even after the contract has closed.
        if (Milestone::query()->whereKey($milestone->id)->value('status') === MilestoneStatus::Released) {
            return;
        }

        $this->locked($milestone, function (Contract $contract, Milestone $m) use ($automatic) {
            // Re-checked under the lock: the client may have acted since the job was queued.
            if ($m->status === MilestoneStatus::Released || ($automatic && ($m->status !== MilestoneStatus::Submitted || ! $m->auto_release_at?->isPast()))) {
                return;
            }

            // A disputed milestone can reach "released" only through dispute resolution.
            if ($m->status !== MilestoneStatus::Submitted) {
                throw new DomainRuleException(__('Only submitted work can be approved.'));
            }

            $m->transitionTo(MilestoneStatus::Released, ['settled_at' => now(), 'auto_release_at' => null]);
            $this->movements->release($contract->client_id, $contract->freelancer_id, $m->money(), $contract->fee_bps, "milestone:{$m->id}:release", $m);
            $this->progress->sync($contract);

            Outbox::record(new PaymentReleased($m->id, $contract->id, $contract->client_id, $contract->freelancer_id, $m->title, $m->amount_minor, $m->currency, $automatic));
            Audit::log('milestone.released', $m, ['automatic' => $automatic]);
        });
    }
}
