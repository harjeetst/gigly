<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Actions;

use App\Domain\Bidding\Data\BidData;
use App\Domain\Bidding\Enums\BidStatus;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Exceptions\DomainRuleException;
use Illuminate\Support\Facades\DB;

class UpdateBid
{
    /** Terms may change only while the job is open and the client has not shortlisted the bid. */
    public function handle(Bid $bid, BidData $data): Bid
    {
        return DB::transaction(function () use ($bid, $data) {
            $job = JobPost::query()->lockForUpdate()->findOrFail($bid->job_post_id);
            $bid = Bid::query()->lockForUpdate()->findOrFail($bid->id);

            if ($job->status !== JobStatus::Published || $bid->status !== BidStatus::Submitted) {
                throw new DomainRuleException(__('This bid can no longer be edited.'));
            }

            $bid->update([
                'amount_minor' => $data->amountMinor,
                'delivery_days' => $data->deliveryDays,
                'cover_letter' => $data->coverLetter,
                'milestones' => $data->milestones ?: null,
            ]);

            return $bid;
        });
    }
}
