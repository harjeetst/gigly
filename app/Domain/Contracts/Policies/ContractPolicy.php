<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Policies;

use App\Domain\Contracts\Models\Contract;
use App\Domain\Identity\Models\User;

class ContractPolicy
{
    public function view(User $user, Contract $contract): bool
    {
        return $contract->isParty($user) || $user->isAdmin();
    }

    /** Fund, approve, request revisions and add milestones. */
    public function pay(User $user, Contract $contract): bool
    {
        return $user->id === $contract->client_id && $user->hasVerifiedEmail();
    }

    /** Submit work. */
    public function deliver(User $user, Contract $contract): bool
    {
        return $user->id === $contract->freelancer_id && $user->hasVerifiedEmail();
    }

    public function participate(User $user, Contract $contract): bool
    {
        return $contract->isParty($user) && $user->hasVerifiedEmail();
    }
}
