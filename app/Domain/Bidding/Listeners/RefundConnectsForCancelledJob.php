<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Listeners;

use App\Domain\Bidding\Actions\Connects;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Jobs\Events\JobCancelled;
use Illuminate\Contracts\Queue\ShouldQueue;

class RefundConnectsForCancelledJob implements ShouldQueue
{
    public function __construct(private Connects $connects) {}

    /** Safe to repeat: each refund is keyed on its bid. */
    public function handle(JobCancelled $event): void
    {
        Bid::query()->where('job_post_id', $event->jobPostId)->where('connects_spent', '>', 0)
            ->chunkById(100, function ($bids) {
                foreach ($bids as $bid) {
                    $this->connects->adjust($bid->freelancer_id, $bid->connects_spent, 'refund', "bid:{$bid->id}:refund");
                }
            });
    }
}
