<?php

declare(strict_types=1);

namespace App\Domain\Reviews\Actions;

use App\Domain\Contracts\Enums\ContractStatus;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Disputes\Models\Dispute;
use App\Domain\Identity\Models\ClientProfile;
use App\Domain\Identity\Models\FreelancerProfile;
use App\Domain\Reviews\Models\Review;
use Illuminate\Support\Facades\DB;

/** Recomputes aggregates from source rows, so running it again is always safe. */
class Reputation
{
    public function recalculate(int $userId): void
    {
        $asFreelancer = $this->aggregate($userId, 'freelancer_id');
        $asClient = $this->aggregate($userId, 'client_id');

        FreelancerProfile::query()->where('user_id', $userId)->update($asFreelancer + ['success_score' => $this->successScore($userId)]);
        ClientProfile::query()->where('user_id', $userId)->update($asClient);
    }

    /** @return array{rating_avg: float, reviews_count: int} ratings received while acting in one role */
    private function aggregate(int $userId, string $role): array
    {
        $row = Review::query()->published()->where('reviewee_id', $userId)
            ->whereIn('contract_id', Contract::query()->where($role, $userId)->select('id'))
            ->toBase()->select(DB::raw('COUNT(*) AS total, COALESCE(AVG(rating), 0) AS average'))->first();

        return ['rating_avg' => round((float) ($row->average ?? 0), 2), 'reviews_count' => (int) ($row->total ?? 0)];
    }

    /**
     * Job success score: share of finished contracts that ended well. A contract counts against
     * the freelancer if it was cancelled or a dispute was resolved fully for the client.
     */
    public function successScore(int $userId): ?int
    {
        $finished = Contract::query()->where('freelancer_id', $userId)
            ->whereIn('status', [ContractStatus::Completed, ContractStatus::Cancelled])->get(['id', 'status']);

        if ($finished->isEmpty()) {
            return null;
        }

        $lost = Dispute::query()->whereIn('contract_id', $finished->pluck('id'))->where('outcome', 'refund')->pluck('contract_id')->all();
        $good = $finished->filter(fn (Contract $c) => $c->status === ContractStatus::Completed && ! in_array($c->id, $lost, true))->count();

        return (int) round($good * 100 / $finished->count());
    }
}
