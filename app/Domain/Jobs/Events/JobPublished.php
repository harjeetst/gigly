<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Events;

use App\Domain\Shared\Events\DomainEvent;

class JobPublished extends DomainEvent
{
    public function __construct(public int $jobPostId, public int $clientId, public string $title) {}

    public static function name(): string
    {
        return 'job.published';
    }

    public function audience(): array
    {
        return [$this->clientId];
    }
}
