<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Events;

use App\Domain\Shared\Events\DomainEvent;

class FreelancerInvited extends DomainEvent
{
    public function __construct(public int $jobPostId, public int $freelancerId, public string $title) {}

    public static function name(): string
    {
        return 'job.invitation';
    }

    public function audience(): array
    {
        return [$this->freelancerId];
    }
}
