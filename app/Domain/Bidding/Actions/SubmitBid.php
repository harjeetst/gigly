<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Actions;

use App\Domain\Bidding\Data\BidData;
use App\Domain\Bidding\Events\BidReceived;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Services\Outbox;
use Illuminate\Support\Facades\DB;

class SubmitBid
{
    public function __construct(private Connects $connects) {}

    public function handle(User $freelancer, JobPost $job, BidData $data): Bid
    {
        return DB::transaction(function () use ($freelancer, $job, $data) {
            // Locking the job serialises bidding against acceptance, so a filled job takes no late bids.
            $job = JobPost::query()->lockForUpdate()->findOrFail($job->id);

            if ($job->status !== JobStatus::Published) {
                throw new DomainRuleException(__('This job is not accepting bids.'));
            }

            if ($job->client_id === $freelancer->id) {
                throw new DomainRuleException(__('You cannot bid on your own job.'));
            }

            if (Bid::query()->where('job_post_id', $job->id)->where('freelancer_id', $freelancer->id)->exists()) {
                throw new DomainRuleException(__('You have already bid on this job.'));
            }

            $cost = (int) config('gigly.connects.per_bid');
            $bid = new Bid([
                'amount_minor' => $data->amountMinor,
                'delivery_days' => $data->deliveryDays,
                'cover_letter' => $data->coverLetter,
                'milestones' => $data->milestones ?: null,
            ]);
            $bid->forceFill(['job_post_id' => $job->id, 'freelancer_id' => $freelancer->id, 'currency' => $job->currency, 'connects_spent' => $cost])->save();

            $this->connects->adjust($freelancer->id, -$cost, 'bid', "bid:{$bid->id}:spend");
            $job->increment('bids_count');
            Outbox::record(new BidReceived($bid->id, $job->id, $job->client_id, $job->title));

            return $bid;
        }, 3);
    }
}
