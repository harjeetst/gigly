<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Jobs;

use App\Domain\Contracts\Actions\ReleaseMilestone;
use App\Domain\Contracts\Models\Milestone;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AutoReleaseMilestone implements ShouldBeUnique, ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    public int $uniqueFor = 600;

    public function __construct(public int $milestoneId)
    {
        $this->onQueue('critical');
    }

    public function uniqueId(): string
    {
        return (string) $this->milestoneId;
    }

    public function handle(ReleaseMilestone $release): void
    {
        $milestone = Milestone::find($this->milestoneId);

        if ($milestone) {
            $release->handle($milestone, automatic: true);
        }
    }
}
