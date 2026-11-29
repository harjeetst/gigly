<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Actions;

use App\Domain\Jobs\Data\JobData;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Exceptions\DomainRuleException;
use Illuminate\Support\Facades\DB;

class UpdateJob
{
    /** Optimistic locking: the caller passes the version it edited. */
    public function handle(JobPost $job, JobData $data, int $expectedVersion): JobPost
    {
        DB::transaction(function () use ($job, $data, $expectedVersion) {
            $current = JobPost::query()->lockForUpdate()->findOrFail($job->id);

            if (! $current->status->isEditable()) {
                throw new DomainRuleException(__('This job can no longer be edited.'));
            }

            if ($current->lock_version !== $expectedVersion) {
                throw new DomainRuleException(__('This job changed while you were editing it. Reload and try again.'));
            }

            $current->fill($data->attributes());
            $current->lock_version++;
            $current->save();
            $current->skills()->sync($data->skillIds);
        });

        $job->refresh()->load('skills');
        $job->shouldBeSearchable() ? $job->searchable() : $job->unsearchable();

        return $job;
    }
}
