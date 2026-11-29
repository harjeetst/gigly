<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Actions;

use App\Domain\Bidding\Enums\BidStatus;
use App\Domain\Bidding\Events\BidAccepted;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Contracts\Actions\CreateContract;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Services\Audit;
use App\Domain\Shared\Services\Outbox;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AcceptBid
{
    public function __construct(private CreateContract $createContract) {}

    /**
     * Three layers stop two acceptances creating two contracts: a distributed lock per job,
     * a row lock on the job inside the transaction, and a unique index on contracts.job_post_id.
     */
    public function handle(Bid $bid): Contract
    {
        try {
            return Cache::lock("job:{$bid->job_post_id}:accept", 10)->block(5, fn () => $this->accept($bid));
        } catch (LockTimeoutException) {
            throw new DomainRuleException(__('Another acceptance is in progress. Try again.'));
        }
    }

    private function accept(Bid $bid): Contract
    {
        return DB::transaction(function () use ($bid) {
            $job = JobPost::query()->lockForUpdate()->findOrFail($bid->job_post_id);

            if ($job->status !== JobStatus::Published) {
                throw new DomainRuleException(__('This job is no longer open.'));
            }

            $bid = Bid::query()->lockForUpdate()->findOrFail($bid->id);
            $bid->transitionTo(BidStatus::Accepted);

            $contract = $this->createContract->handle($job, $bid);
            $job->transitionTo(JobStatus::Filled);

            $others = Bid::query()->where('job_post_id', $job->id)->whereKeyNot($bid->id)
                ->whereIn('status', [BidStatus::Submitted, BidStatus::Shortlisted]);
            $others->update(['status' => BidStatus::Rejected]);

            Outbox::record(new BidAccepted($bid->id, $contract->id, $job->client_id, $bid->freelancer_id, $job->title));
            Audit::log('bid.accepted', $contract, ['bid_id' => $bid->id]);

            DB::afterCommit(fn () => $job->unsearchable());

            return $contract;
        }, 3);
    }
}
