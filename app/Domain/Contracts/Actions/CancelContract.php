<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Actions;

use App\Domain\Contracts\Enums\ContractStatus;
use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Events\ContractCancelled;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Services\Audit;
use App\Domain\Shared\Services\Outbox;
use App\Domain\Wallet\Services\Movements;
use Illuminate\Support\Facades\DB;

class CancelContract
{
    public function __construct(private Movements $movements) {}

    /**
     * The freelancer may walk away at any time and escrow returns to the client.
     * The client may cancel only while nothing is held in escrow.
     */
    public function handle(Contract $contract, User $actor): void
    {
        DB::transaction(function () use ($contract, $actor) {
            $contract = Contract::query()->lockForUpdate()->findOrFail($contract->id);
            $milestones = Milestone::query()->where('contract_id', $contract->id)->orderBy('id')->lockForUpdate()->get();

            if ($contract->status === ContractStatus::Disputed) {
                throw new DomainRuleException(__('Resolve the dispute before cancelling.'));
            }

            if ($actor->id !== $contract->freelancer_id && $milestones->contains(fn (Milestone $m) => $m->status->holdsEscrow())) {
                throw new DomainRuleException(__('Funds are in escrow. Approve the work or open a dispute.'));
            }

            foreach ($milestones as $m) {
                if ($m->status->holdsEscrow()) {
                    $m->transitionTo(MilestoneStatus::Refunded, ['settled_at' => now(), 'auto_release_at' => null]);
                    $this->movements->refundEscrow($contract->client_id, $m->money(), "milestone:{$m->id}:refund", $m);
                } elseif ($m->status === MilestoneStatus::Pending) {
                    $m->transitionTo(MilestoneStatus::Cancelled, ['settled_at' => now()]);
                }
            }

            $contract->transitionTo(ContractStatus::Cancelled);
            Outbox::record(new ContractCancelled($contract->id, $contract->client_id, $contract->freelancer_id, $contract->title));
            Audit::log('contract.cancelled', $contract, userId: $actor->id);
        }, 3);
    }
}
