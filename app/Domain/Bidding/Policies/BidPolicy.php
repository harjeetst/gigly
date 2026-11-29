<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Policies;

use App\Domain\Bidding\Models\Bid;
use App\Domain\Identity\Models\User;

class BidPolicy
{
    public function view(User $user, Bid $bid): bool
    {
        return $user->id === $bid->freelancer_id || $user->id === $bid->jobPost->client_id || $user->isAdmin();
    }

    /** Edit or withdraw. */
    public function update(User $user, Bid $bid): bool
    {
        return $user->id === $bid->freelancer_id;
    }

    /** Shortlist, reject or accept. */
    public function decide(User $user, Bid $bid): bool
    {
        return $user->id === $bid->jobPost->client_id && $user->hasVerifiedEmail();
    }
}
