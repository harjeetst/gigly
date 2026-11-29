<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Actions;

use App\Domain\Bidding\Enums\BidStatus;
use App\Domain\Bidding\Events\BidRejected;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Services\Outbox;
use Illuminate\Support\Facades\DB;

/** Shortlist, reject and withdraw. Acceptance has its own action. */
class DecideBid
{
    public function shortlist(Bid $bid): void
    {
        $this->move($bid, BidStatus::Shortlisted);
    }

    public function reject(Bid $bid): void
    {
        $this->move($bid, BidStatus::Rejected);
    }

    /** Withdrawing does not return connects, and the freelancer cannot bid on that job again. */
    public function withdraw(Bid $bid): void
    {
        $this->move($bid, BidStatus::Withdrawn);
    }

    private function move(Bid $bid, BidStatus $to): void
    {
        DB::transaction(function () use ($bid, $to) {
            $job = JobPost::query()->withTrashed()->lockForUpdate()->findOrFail($bid->job_post_id);
            $current = Bid::query()->lockForUpdate()->findOrFail($bid->id);
            $current->transitionTo($to);

            if ($to === BidStatus::Withdrawn) {
                $job->decrement('bids_count');
            }

            if ($to === BidStatus::Rejected) {
                Outbox::record(new BidRejected($current->id, $current->freelancer_id, $job->title));
            }
        });
    }
}
