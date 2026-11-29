<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Domain\Messaging\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/** @mixin Message */
class MessageResource extends JsonApiResource
{
    public function toType(Request $request): string
    {
        return 'messages';
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'conversation_id' => $this->conversation_id,
            'sender_id' => $this->user_id,
            'body' => $this->body,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
