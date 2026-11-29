<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Messaging\Events\ConversationActivity;
use App\Domain\Messaging\Models\Conversation;

class MarkRead
{
    public function handle(Conversation $conversation, User $reader): void
    {
        if (! $conversation->hasParticipant($reader)) {
            return;
        }

        $column = $reader->id === $conversation->client_id ? 'client_read_id' : 'freelancer_read_id';
        $latest = (int) $conversation->messages()->max('id');

        // Only broadcast when something changed, otherwise two open windows would ping each other forever.
        if ($latest > $conversation->getAttribute($column)) {
            $conversation->forceFill([$column => $latest])->save();
            ConversationActivity::dispatch($conversation->id, 'read');
        }
    }
}
