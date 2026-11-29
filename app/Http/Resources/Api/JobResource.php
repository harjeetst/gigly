<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Domain\Jobs\Models\JobPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/** @mixin JobPost */
class JobResource extends JsonApiResource
{
    public function toType(Request $request): string
    {
        return 'jobs';
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'status' => $this->status->value,
            'budget_type' => $this->budget_type->value,
            'budget_min' => $this->budget_min_minor,
            'budget_max' => $this->budget_max_minor,
            'currency' => $this->currency,
            'experience_level' => $this->experience_level->value,
            'category_id' => $this->category_id,
            'skills' => $this->skills->pluck('name')->all(),
            'bids_count' => $this->bids_count,
            'published_at' => $this->published_at?->toIso8601String(),
        ];
    }
}
