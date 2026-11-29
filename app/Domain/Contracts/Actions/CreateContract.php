<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Actions;

use App\Domain\Bidding\Models\Bid;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Wallet\Services\PlatformFee;

class CreateContract
{
    public function __construct(private PlatformFee $fee) {}

    /** Must run inside the acceptance transaction. */
    public function handle(JobPost $job, Bid $bid): Contract
    {
        $contract = new Contract;
        $contract->forceFill([
            'job_post_id' => $job->id,
            'bid_id' => $bid->id,
            'client_id' => $job->client_id,
            'freelancer_id' => $bid->freelancer_id,
            'title' => $job->title,
            'total_minor' => $bid->amount_minor,
            'currency' => $bid->currency,
            'fee_bps' => $this->fee->basisPoints(),
        ])->save();

        $milestones = $bid->milestones ?: [['title' => 'Full delivery', 'amount_minor' => $bid->amount_minor]];

        foreach (array_values($milestones) as $index => $milestone) {
            (new Milestone)->forceFill([
                'contract_id' => $contract->id,
                'position' => $index + 1,
                'title' => $milestone['title'],
                'amount_minor' => (int) $milestone['amount_minor'],
                'currency' => $bid->currency,
            ])->save();
        }

        return $contract;
    }
}
