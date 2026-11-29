<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Domain\Contracts\Models\Contract;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/** @mixin Contract */
class ContractResource extends JsonApiResource
{
    public function toType(Request $request): string
    {
        return 'contracts';
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'title' => $this->title,
            'job_id' => $this->job_post_id,
            'client_id' => $this->client_id,
            'freelancer_id' => $this->freelancer_id,
            'total' => $this->total_minor,
            'currency' => $this->currency,
            'fee_bps' => $this->fee_bps,
            'status' => $this->status->value,
        ];
    }

    /** @return array<string, class-string<JsonApiResource>> */
    public function toRelationships(Request $request): array
    {
        return ['milestones' => MilestoneResource::class];
    }
}
