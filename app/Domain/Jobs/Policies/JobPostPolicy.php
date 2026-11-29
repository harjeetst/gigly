<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Policies;

use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\JobPost;

class JobPostPolicy
{
    public function view(?User $user, JobPost $job): bool
    {
        // Drafts, paused and cancelled jobs are private to their owner and admins.
        return in_array($job->status, [JobStatus::Published, JobStatus::Filled, JobStatus::Closed], true)
            || ($user !== null && ($user->id === $job->client_id || $user->isAdmin()));
    }

    public function create(User $user): bool
    {
        return $user->isClient() && $user->hasVerifiedEmail();
    }

    public function update(User $user, JobPost $job): bool
    {
        return $user->id === $job->client_id && $user->hasVerifiedEmail();
    }

    public function moderate(User $user, JobPost $job): bool
    {
        return $user->isAdmin();
    }
}
