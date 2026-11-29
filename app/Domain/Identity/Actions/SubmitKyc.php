<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Contracts\KycProvider;
use App\Domain\Identity\Enums\KycStatus;
use App\Domain\Identity\Models\KycVerification;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Services\Audit;
use Illuminate\Support\Facades\DB;

class SubmitKyc
{
    public function __construct(private KycProvider $provider) {}

    public function handle(User $user, string $documentType, string $documentNumber): KycVerification
    {
        return DB::transaction(function () use ($user, $documentType, $documentNumber) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $user->transitionTo(KycStatus::Pending, column: 'kyc_status');

            $verification = $user->kycVerifications()->create([
                'provider' => $this->provider->name(),
                'reference' => $this->provider->submit($user, $documentType, $documentNumber),
                'status' => KycStatus::Pending,
                'document_type' => $documentType,
                'document_number' => $documentNumber,
            ]);

            Audit::log('kyc.submitted', $verification, userId: $user->id);

            return $verification;
        });
    }
}
