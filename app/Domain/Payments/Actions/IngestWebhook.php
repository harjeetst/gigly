<?php

declare(strict_types=1);

namespace App\Domain\Payments\Actions;

use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Jobs\HandleGatewayEvent;
use App\Domain\Payments\Models\GatewayEvent;

class IngestWebhook
{
    public function __construct(private PaymentGateway $gateway) {}

    /** Verify, store the raw event once, then process asynchronously. */
    public function handle(string $payload, string $signature): GatewayEvent
    {
        $data = $this->gateway->parseWebhook($payload, $signature);

        $event = GatewayEvent::query()->createOrFirst(
            ['gateway' => $this->gateway->name(), 'event_id' => $data->id],
            ['type' => $data->rawType, 'payload' => $payload, 'normalized' => ['type' => $data->type->value] + get_object_vars($data)],
        );

        // Redelivery of an unprocessed event is a chance to try again.
        if ($event->status !== 'processed') {
            HandleGatewayEvent::dispatch($event->id, (array) $event->normalized);
        }

        return $event;
    }
}
