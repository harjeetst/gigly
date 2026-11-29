<?php

declare(strict_types=1);

namespace App\Domain\Webhooks\Listeners;

use App\Domain\Shared\Events\DomainEvent;
use App\Domain\Webhooks\Jobs\DeliverWebhook;
use App\Domain\Webhooks\Models\WebhookDelivery;
use App\Domain\Webhooks\Models\WebhookEndpoint;
use Illuminate\Contracts\Queue\ShouldQueue;
use Laravel\Pennant\Feature;

class QueueClientWebhooks implements ShouldQueue
{
    public string $queue = 'low';

    /** The unique (endpoint, event) row makes redelivery of the domain event harmless. */
    public function handle(DomainEvent $event): void
    {
        if (! Feature::for(null)->active('client-webhooks')) {
            return;
        }

        $endpoints = WebhookEndpoint::query()->whereIn('user_id', $event->audience())->where('active', true)->get()
            ->filter(fn (WebhookEndpoint $e) => in_array($event::name(), $e->events, true));

        foreach ($endpoints as $endpoint) {
            $delivery = WebhookDelivery::query()->createOrFirst(
                ['webhook_endpoint_id' => $endpoint->id, 'event_id' => $event->eventId],
                ['event' => $event::name(), 'payload' => $event->payload()],
            );

            DeliverWebhook::dispatch($delivery->id)->afterCommit();
        }
    }
}
