<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Jobs\Actions\ChangeJobStatus;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\JobPost;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class CloseStaleJobsCommand extends Command
{
    protected $signature = 'gigly:close-stale-jobs';

    protected $description = 'Close published jobs that are past their deadline or too old';

    public function handle(ChangeJobStatus $change): int
    {
        $closed = 0;

        JobPost::query()->open()
            ->where(fn (Builder $q) => $q
                ->where('deadline', '<', today())
                ->orWhere('published_at', '<', now()->subDays((int) config('gigly.stale_job_days'))))
            ->chunkById(100, function ($jobs) use ($change, &$closed) {
                foreach ($jobs as $job) {
                    $change->handle($job, JobStatus::Closed);
                    $closed++;
                }
            });

        $this->info("Closed {$closed} stale jobs.");

        return self::SUCCESS;
    }
}
