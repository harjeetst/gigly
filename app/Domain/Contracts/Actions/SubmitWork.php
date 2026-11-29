<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Actions;

use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Events\WorkSubmitted;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Contracts\Models\MilestoneSubmission;
use App\Domain\Contracts\Services\ContractProgress;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Actions\StoreUpload;
use App\Domain\Shared\Models\Setting;
use App\Domain\Shared\Services\Outbox;
use Illuminate\Http\UploadedFile;

class SubmitWork extends MilestoneAction
{
    public function __construct(private ContractProgress $progress, private StoreUpload $upload) {}

    /** @param  list<UploadedFile>  $files */
    public function handle(Milestone $milestone, User $freelancer, string $note, array $files = []): MilestoneSubmission
    {
        return $this->locked($milestone, function (Contract $contract, Milestone $m) use ($freelancer, $note, $files) {
            $days = Setting::int('auto_release_days', (int) config('gigly.auto_release_days'));
            $m->transitionTo(MilestoneStatus::Submitted, ['submitted_at' => now(), 'auto_release_at' => now()->addDays($days)]);

            $submission = MilestoneSubmission::create(['milestone_id' => $m->id, 'note' => $note]);

            foreach ($files as $file) {
                $this->upload->handle($file, $submission, $freelancer);
            }

            $this->progress->sync($contract);
            Outbox::record(new WorkSubmitted($m->id, $contract->id, $contract->client_id, $m->title));

            return $submission;
        });
    }
}
