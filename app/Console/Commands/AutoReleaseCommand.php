<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Contracts\Enums\ContractStatus;
use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Jobs\AutoReleaseMilestone;
use App\Domain\Contracts\Models\Milestone;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Bus;

class AutoReleaseCommand extends Command
{
    protected $signature = 'gigly:auto-release';

    protected $description = 'Release milestones the client has not reviewed in time';

    public function handle(): int
    {
        $jobs = Milestone::query()
            ->where('status', MilestoneStatus::Submitted)
            ->where('auto_release_at', '<=', now())
            ->whereHas('contract', fn (Builder $q) => $q->where('status', '!=', ContractStatus::Disputed))
            ->limit(1000)
            ->pluck('id')
            ->map(fn (int $id) => new AutoReleaseMilestone($id));

        if ($jobs->isNotEmpty()) {
            // One failure must not hold back everyone else's money.
            Bus::batch($jobs->all())->name('auto-release')->allowFailures()->onQueue('critical')->dispatch();
        }

        $this->info("Queued {$jobs->count()} releases.");

        return self::SUCCESS;
    }
}
