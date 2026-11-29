<?php

declare(strict_types=1);

namespace App\Domain\Shared\Jobs;

use App\Domain\Shared\Models\OutboxMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PruneOutbox implements ShouldQueue
{
    use Queueable;

    public const KEEP_DAYS = 14;

    public function handle(): void
    {
        OutboxMessage::query()->where('published_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
    }
}
