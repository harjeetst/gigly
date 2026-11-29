<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\KycStatus;
use App\Domain\Identity\Models\KycVerification;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Services\Audit;
use Illuminate\Support\Facades\DB;

class ReviewKyc
{
    public function handle(KycVerification $verification, User $admin, bool $approve, ?string $reason = null): void
    {
        DB::transaction(function () use ($verification, $admin, $approve, $reason) {
            $verification = KycVerification::query()->lockForUpdate()->findOrFail($verification->id);
            $status = $approve ? KycStatus::Verified : KycStatus::Rejected;

            $verification->transitionTo($status, [
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => $approve ? null : $reason,
            ]);

            $user = User::query()->lockForUpdate()->findOrFail($verification->user_id);
            $user->transitionTo($status, column: 'kyc_status');
            $user->clientProfile()->update(['verified_at' => $approve ? now() : null]);

            Audit::log($approve ? 'kyc.approved' : 'kyc.rejected', $verification, ['reason' => $reason], $admin->id);
        });
    }
}
