<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Actions;

use App\Domain\Identity\Models\FreelancerProfile;
use App\Domain\Shared\Exceptions\DomainRuleException;
use Illuminate\Support\Facades\DB;

/** Bidding credits. Every change is logged under a unique key, so repeats are no-ops. */
class Connects
{
    public function adjust(int $userId, int $amount, string $reason, string $key): void
    {
        DB::transaction(function () use ($userId, $amount, $reason, $key) {
            $profile = FreelancerProfile::query()->where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $new = DB::table('connect_transactions')->insertOrIgnore(
                ['user_id' => $userId, 'amount' => $amount, 'reason' => $reason, 'key' => $key]
            );

            if ($new === 0) {
                return;
            }

            if ($profile->connects_balance + $amount < 0) {
                throw new DomainRuleException(__('You do not have enough connects.'), 422);
            }

            $profile->forceFill(['connects_balance' => $profile->connects_balance + $amount])->save();
        });
    }
}
