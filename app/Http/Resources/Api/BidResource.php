<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Domain\Bidding\Models\Bid;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/** @mixin Bid */
class BidResource extends JsonApiResource
{
    public function toType(Request $request): string
    {
        return 'bids';
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'job_id' => $this->job_post_id,
            'freelancer_id' => $this->freelancer_id,
            'amount' => $this->amount_minor,
            'currency' => $this->currency,
            'delivery_days' => $this->delivery_days,
            'cover_letter' => $this->cover_letter,
            'milestones' => $this->milestones,
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
