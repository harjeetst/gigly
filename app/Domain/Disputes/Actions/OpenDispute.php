<?php

declare(strict_types=1);

namespace App\Domain\Disputes\Actions;

use App\Domain\Contracts\Actions\MilestoneAction;
use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Contracts\Services\ContractProgress;
use App\Domain\Disputes\Events\DisputeOpened;
use App\Domain\Disputes\Models\Dispute;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Actions\StoreUpload;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Services\Audit;
use App\Domain\Shared\Services\Outbox;
use Illuminate\Http\UploadedFile;

class OpenDispute extends MilestoneAction
{
    public function __construct(private ContractProgress $progress, private StoreUpload $upload) {}

    /** @param  list<UploadedFile>  $evidence */
    public function handle(Milestone $milestone, User $opener, string $reason, array $evidence = []): Dispute
    {
        return $this->locked($milestone, function (Contract $contract, Milestone $m) use ($opener, $reason, $evidence) {
            if (! $contract->isParty($opener)) {
                throw new DomainRuleException(__('Only the contract parties can open a dispute.'), 403);
            }

            // Freezes the money: no release, refund or auto-release while disputed.
            $m->transitionTo(MilestoneStatus::Disputed, ['auto_release_at' => null]);
            $dispute = Dispute::create(['contract_id' => $contract->id, 'milestone_id' => $m->id, 'opened_by' => $opener->id, 'reason' => $reason]);

            foreach ($evidence as $file) {
                $this->upload->handle($file, $dispute, $opener);
            }

            $this->progress->sync($contract);
            Outbox::record(new DisputeOpened($dispute->id, $contract->id, $contract->client_id, $contract->freelancer_id, $m->title));
            Audit::log('dispute.opened', $dispute, userId: $opener->id);

            return $dispute;
        });
    }
}
