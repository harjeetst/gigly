<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Tells open chat windows to refresh. Carries no message content. */
class ConversationActivity implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    public string $queue = 'critical';

    public function __construct(public int $conversationId, public string $kind) {}

    public function broadcastOn(): PresenceChannel
    {
        return new PresenceChannel("conversation.{$this->conversationId}");
    }

    public function broadcastAs(): string
    {
        return 'activity';
    }
}
