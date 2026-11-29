<?php

declare(strict_types=1);

namespace App\Domain\Disputes\Policies;

use App\Domain\Disputes\Models\Dispute;
use App\Domain\Identity\Models\User;

class DisputePolicy
{
    public function view(User $user, Dispute $dispute): bool
    {
        return $dispute->contract->isParty($user) || $user->isAdmin();
    }

    public function resolve(User $user, Dispute $dispute): bool
    {
        // An admin must not judge their own contract.
        return $user->isAdmin() && ! $dispute->contract->isParty($user);
    }
}
