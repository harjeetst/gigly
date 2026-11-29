<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Actions;

use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Events\MilestoneFunded;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Contracts\Services\ContractProgress;
use App\Domain\Shared\Services\Outbox;
use App\Domain\Wallet\Services\Movements;

/** Moves the milestone amount from the client's available balance into escrow. */
class HoldMilestoneFunds extends MilestoneAction
{
    public function __construct(private Movements $movements, private ContractProgress $progress) {}

    public function handle(Milestone $milestone): void
    {
        $this->locked($milestone, function (Contract $contract, Milestone $m) {
            if ($m->status === MilestoneStatus::Funded) {
                return;
            }

            $m->transitionTo(MilestoneStatus::Funded, ['funded_at' => now()]);
            $this->movements->holdEscrow($contract->client_id, $m->money(), "milestone:{$m->id}:fund", $m);
            $this->progress->sync($contract);

            Outbox::record(new MilestoneFunded($m->id, $contract->id, $contract->client_id, $contract->freelancer_id, $m->title, $m->amount_minor, $m->currency));
        });
    }
}
