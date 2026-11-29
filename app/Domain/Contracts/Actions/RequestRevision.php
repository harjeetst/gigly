<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Actions;

use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Events\RevisionRequested;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Contracts\Services\ContractProgress;
use App\Domain\Shared\Services\Outbox;

class RequestRevision extends MilestoneAction
{
    public function __construct(private ContractProgress $progress) {}

    public function handle(Milestone $milestone, string $note): void
    {
        $this->locked($milestone, function (Contract $contract, Milestone $m) use ($note) {
            // Clearing auto_release_at stops the inactivity clock.
            $m->transitionTo(MilestoneStatus::RevisionRequested, ['auto_release_at' => null]);
            $m->submissions()->first()?->update(['revision_note' => $note]);
            $this->progress->sync($contract);

            Outbox::record(new RevisionRequested($m->id, $contract->id, $contract->freelancer_id, $m->title));
        });
    }
}
