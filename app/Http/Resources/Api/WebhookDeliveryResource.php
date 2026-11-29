<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Domain\Webhooks\Models\WebhookDelivery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/** @mixin WebhookDelivery */
class WebhookDeliveryResource extends JsonApiResource
{
    public function toType(Request $request): string
    {
        return 'webhook-deliveries';
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'event' => $this->event,
            'event_id' => $this->event_id,
            'status' => $this->status,
            'attempts' => $this->attempts,
            'response_code' => $this->response_code,
            'error' => $this->error,
            'delivered_at' => $this->delivered_at?->toIso8601String(),
        ];
    }
}
