<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Services\Audit;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Models\PayoutRequest;
use App\Domain\Wallet\Services\Movements;
use Illuminate\Support\Facades\DB;

class RequestPayout
{
    public function __construct(private Movements $movements) {}

    /** @param  string  $key  caller supplied; repeating it returns the first request */
    public function handle(User $user, Money $amount, string $destination, string $key): PayoutRequest
    {
        if ($amount->amount < (int) config('gigly.payout_min')) {
            throw new DomainRuleException(__('The amount is below the minimum withdrawal.'), 422);
        }

        $key = "payout:{$user->id}:{$key}";

        return DB::transaction(function () use ($user, $amount, $destination, $key) {
            $payout = PayoutRequest::query()->createOrFirst(['idempotency_key' => $key], [
                'user_id' => $user->id,
                'amount_minor' => $amount->amount,
                'currency' => $amount->currency,
                'destination' => $destination,
            ]);

            // Funds are set aside immediately so they cannot be spent twice while under review.
            $this->movements->reservePayout($user->id, $amount, "reserve:{$key}", $payout);

            if ($payout->wasRecentlyCreated) {
                Audit::log('payout.requested', $payout, ['amount' => $amount->amount, 'currency' => $amount->currency], $user->id);
            }

            return $payout;
        }, 3);
    }
}
