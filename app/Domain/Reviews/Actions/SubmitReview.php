<?php

declare(strict_types=1);

namespace App\Domain\Reviews\Actions;

use App\Domain\Contracts\Enums\ContractStatus;
use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Identity\Models\User;
use App\Domain\Reviews\Models\Review;
use App\Domain\Shared\Exceptions\DomainRuleException;
use Illuminate\Support\Facades\DB;

class SubmitReview
{
    public function __construct(private PublishReviews $publish) {}

    /**
     * Anti-abuse rules: only parties, only completed contracts in which money changed hands,
     * once per side, within the window, and hidden until both sides have written (or it closes).
     */
    public function handle(Contract $contract, User $reviewer, int $rating, string $comment): Review
    {
        if ($reason = $this->blockedBecause($contract, $reviewer)) {
            throw new DomainRuleException($reason);
        }

        if ($rating < 1 || $rating > 5) {
            throw new DomainRuleException(__('Ratings run from 1 to 5.'), 422);
        }

        return DB::transaction(function () use ($contract, $reviewer, $rating, $comment) {
            Contract::query()->lockForUpdate()->findOrFail($contract->id);

            $review = Review::query()->createOrFirst(
                ['contract_id' => $contract->id, 'reviewer_id' => $reviewer->id],
                [
                    'reviewee_id' => $reviewer->id === $contract->client_id ? $contract->freelancer_id : $contract->client_id,
                    'rating' => $rating,
                    'comment' => $comment,
                ],
            );

            if (! $review->wasRecentlyCreated) {
                throw new DomainRuleException(__('You have already reviewed this contract.'));
            }

            if (Review::query()->where('contract_id', $contract->id)->count() === 2) {
                $this->publish->forContract($contract);
            }

            return $review->refresh();
        });
    }

    public function blockedBecause(Contract $contract, User $reviewer): ?string
    {
        $key = match (true) {
            ! $contract->isParty($reviewer) || $contract->client_id === $contract->freelancer_id => 'Only the two parties can review.',
            $contract->status !== ContractStatus::Completed => 'Reviews open when the contract is completed.',
            ! $contract->milestones()->whereIn('status', [MilestoneStatus::Released, MilestoneStatus::Split])->exists() => 'No work was paid for on this contract.',
            $contract->completed_at?->addDays((int) config('gigly.review_window_days'))->isPast() ?? true => 'The review window has closed.',
            default => null,
        };

        if ($key === null) {
            return null;
        }

        $message = __($key);

        return is_string($message) ? $message : $key;
    }
}
