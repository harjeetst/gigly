<?php

declare(strict_types=1);

use App\Domain\Bidding\Actions\AcceptBid;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Exceptions\DomainRuleException;

it('creates exactly one contract when acceptances race', function () {
    $job = JobPost::factory()->published()->create();
    $bids = Bid::factory()->count(6)->create(['job_post_id' => $job->id])->values();

    // The test cache store is per process, so this exercises the database locks alone.
    $results = inParallel(6, fn (int $i) => app(AcceptBid::class)->handle($bids[$i]));

    expect(array_count_values($results))->toEqual(['ok' => 1, DomainRuleException::class => 5])
        ->and(Contract::query()->where('job_post_id', $job->id)->count())->toBe(1);
});
