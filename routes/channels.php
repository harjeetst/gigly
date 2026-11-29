<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use App\Domain\Messaging\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversation.{conversation}', fn (User $user, Conversation $conversation) => $conversation->hasParticipant($user)
    ? ['id' => $user->id, 'name' => $user->name]
    : false);

Broadcast::channel('user.{id}', fn (User $user, int $id) => $user->id === $id);
