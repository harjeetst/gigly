<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Events\FreelancerInvited;
use App\Domain\Jobs\Models\JobInvitation;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Services\Outbox;
use Illuminate\Support\Facades\DB;

class InviteFreelancer
{
    public function handle(JobPost $job, User $freelancer, ?string $message = null): JobInvitation
    {
        if ($job->status !== JobStatus::Published) {
            throw new DomainRuleException(__('Only published jobs accept invitations.'));
        }

        if (! $freelancer->isFreelancer() || $freelancer->id === $job->client_id) {
            throw new DomainRuleException(__('That user cannot be invited.'));
        }

        return DB::transaction(function () use ($job, $freelancer, $message) {
            $invitation = JobInvitation::query()->firstOrCreate(
                ['job_post_id' => $job->id, 'freelancer_id' => $freelancer->id],
                ['message' => $message],
            );

            if ($invitation->wasRecentlyCreated) {
                Outbox::record(new FreelancerInvited($job->id, $freelancer->id, $job->title));
            }

            return $invitation;
        });
    }
}
