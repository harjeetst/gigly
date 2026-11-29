<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Policies;

use App\Domain\Identity\Models\User;
use App\Domain\Messaging\Models\Conversation;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user);
    }

    public function send(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user) && $user->hasVerifiedEmail();
    }
}
