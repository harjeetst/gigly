<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Domain\Webhooks\Models\WebhookEndpoint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/** @mixin WebhookEndpoint */
class WebhookEndpointResource extends JsonApiResource
{
    public function toType(Request $request): string
    {
        return 'webhook-endpoints';
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'url' => $this->url,
            'events' => $this->events,
            'active' => $this->active,
            // Shown once, at creation.
            'secret' => $this->when($this->wasRecentlyCreated, fn () => $this->secret),
        ];
    }
}
