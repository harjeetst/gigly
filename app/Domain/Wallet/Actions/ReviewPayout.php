<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Services\Audit;
use App\Domain\Shared\Services\Outbox;
use App\Domain\Wallet\Contracts\PayoutSender;
use App\Domain\Wallet\Enums\PayoutStatus;
use App\Domain\Wallet\Events\PayoutReviewed;
use App\Domain\Wallet\Models\PayoutRequest;
use App\Domain\Wallet\Services\Movements;
use Illuminate\Support\Facades\DB;

class ReviewPayout
{
    public function __construct(private Movements $movements, private PayoutSender $sender) {}

    public function approve(PayoutRequest $payout, User $admin): PayoutRequest
    {
        return $this->review($payout, $admin, PayoutStatus::Paid, null);
    }

    public function reject(PayoutRequest $payout, User $admin, string $reason): PayoutRequest
    {
        return $this->review($payout, $admin, PayoutStatus::Rejected, $reason);
    }

    private function review(PayoutRequest $payout, User $admin, PayoutStatus $status, ?string $note): PayoutRequest
    {
        return DB::transaction(function () use ($payout, $admin, $status, $note) {
            $payout = PayoutRequest::query()->lockForUpdate()->findOrFail($payout->id);
            // Throws if another admin already decided it.
            $payout->transitionTo($status, ['reviewed_by' => $admin->id, 'reviewed_at' => now(), 'note' => $note]);

            if ($status === PayoutStatus::Paid) {
                $this->movements->completePayout($payout->user_id, $payout->money(), "payout-paid:{$payout->id}", $payout);
                // The sender is idempotent per payout, so a rolled back attempt can safely be repeated.
                $payout->forceFill(['gateway_reference' => $this->sender->send($payout)])->save();
            } else {
                $this->movements->returnPayout($payout->user_id, $payout->money(), "payout-rejected:{$payout->id}", $payout);
            }

            Outbox::record(new PayoutReviewed($payout->id, $payout->user_id, $status->value, $payout->amount_minor, $payout->currency));
            Audit::log("payout.{$status->value}", $payout, ['note' => $note], $admin->id);

            return $payout;
        }, 3);
    }
}
