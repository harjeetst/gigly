<?php

declare(strict_types=1);

namespace App\Domain\Reviews\Actions;

use App\Domain\Contracts\Models\Contract;
use App\Domain\Reviews\Events\ReviewPublished;
use App\Domain\Reviews\Models\Review;
use App\Domain\Shared\Services\Outbox;
use Illuminate\Support\Facades\DB;

class PublishReviews
{
    public function __construct(private Reputation $reputation) {}

    public function forContract(Contract $contract): void
    {
        DB::transaction(function () use ($contract) {
            $reviews = Review::query()->where('contract_id', $contract->id)->whereNull('published_at')->lockForUpdate()->get();

            foreach ($reviews as $review) {
                $review->forceFill(['published_at' => now()])->save();
                $this->reputation->recalculate($review->reviewee_id);
                Outbox::record(new ReviewPublished($review->id, $contract->id, $review->reviewee_id, $contract->title));
            }
        });
    }
}
