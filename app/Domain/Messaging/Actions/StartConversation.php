<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Actions;

use App\Domain\Bidding\Models\Bid;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Messaging\Models\Conversation;
use App\Domain\Shared\Exceptions\DomainRuleException;

class StartConversation
{
    /** Only the job owner and a freelancer who has bid on the job may talk about it. */
    public function handle(User $actor, JobPost $job, User $freelancer): Conversation
    {
        $isParty = $actor->id === $job->client_id || $actor->id === $freelancer->id;

        if (! $isParty || ! Bid::query()->where('job_post_id', $job->id)->where('freelancer_id', $freelancer->id)->exists()) {
            throw new DomainRuleException(__('You cannot start this conversation.'), 403);
        }

        return Conversation::query()->createOrFirst(
            ['job_post_id' => $job->id, 'freelancer_id' => $freelancer->id],
            ['client_id' => $job->client_id],
        );
    }
}
