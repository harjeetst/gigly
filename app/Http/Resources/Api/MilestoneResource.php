<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Domain\Contracts\Models\Milestone;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/** @mixin Milestone */
class MilestoneResource extends JsonApiResource
{
    public function toType(Request $request): string
    {
        return 'milestones';
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'position' => $this->position,
            'title' => $this->title,
            'amount' => $this->amount_minor,
            'currency' => $this->currency,
            'status' => $this->status->value,
            'auto_release_at' => $this->auto_release_at?->toIso8601String(),
        ];
    }
}
