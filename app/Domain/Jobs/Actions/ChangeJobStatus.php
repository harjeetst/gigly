<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Actions;

use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Events\JobCancelled;
use App\Domain\Jobs\Events\JobPublished;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Services\Audit;
use App\Domain\Shared\Services\Outbox;
use Illuminate\Support\Facades\DB;

class ChangeJobStatus
{
    /** Publishes, pauses, closes or cancels. "Filled" is set by bid acceptance only. */
    public function handle(JobPost $job, JobStatus $to): JobPost
    {
        DB::transaction(function () use ($job, $to) {
            $current = JobPost::query()->lockForUpdate()->findOrFail($job->id);
            $first = $to === JobStatus::Published && $current->published_at === null;

            $current->transitionTo($to, array_filter([
                'published_at' => $first ? now() : null,
                'lock_version' => $current->lock_version + 1,
            ]));

            if ($first) {
                Outbox::record(new JobPublished($current->id, $current->client_id, $current->title));
            }

            if ($to === JobStatus::Cancelled) {
                Outbox::record(new JobCancelled($current->id, $current->client_id, $current->title));
            }

            Audit::log("job.{$to->value}", $current);
        });

        $job->refresh()->load('skills');
        $job->shouldBeSearchable() ? $job->searchable() : $job->unsearchable();

        return $job;
    }
}
