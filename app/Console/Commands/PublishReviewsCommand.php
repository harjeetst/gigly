<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Contracts\Models\Contract;
use App\Domain\Reviews\Actions\PublishReviews;
use App\Domain\Reviews\Models\Review;
use Illuminate\Console\Command;

class PublishReviewsCommand extends Command
{
    protected $signature = 'gigly:publish-reviews';

    protected $description = 'Publish one-sided reviews once the review window has closed';

    public function handle(PublishReviews $publish): int
    {
        Contract::query()
            ->whereIn('id', Review::query()->whereNull('published_at')->select('contract_id'))
            ->where('completed_at', '<', now()->subDays((int) config('gigly.review_window_days')))
            ->chunkById(100, fn ($contracts) => $contracts->each(fn (Contract $c) => $publish->forContract($c)));

        return self::SUCCESS;
    }
}
