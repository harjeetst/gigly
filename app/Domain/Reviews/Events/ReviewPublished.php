<?php

declare(strict_types=1);

namespace App\Domain\Reviews\Events;

use App\Domain\Shared\Events\DomainEvent;

class ReviewPublished extends DomainEvent
{
    public function __construct(public int $reviewId, public int $contractId, public int $revieweeId, public string $title) {}

    public static function name(): string
    {
        return 'review.published';
    }

    public function audience(): array
    {
        return [$this->revieweeId];
    }
}
