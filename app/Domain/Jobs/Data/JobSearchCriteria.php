<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Data;

final readonly class JobSearchCriteria
{
    public const SORTS = ['newest', 'budget_high', 'budget_low', 'relevance'];

    /** @param  list<int>  $skillIds */
    public function __construct(
        public string $query = '',
        public ?int $categoryId = null,
        public array $skillIds = [],
        public ?string $budgetType = null,
        public ?int $minBudgetMinor = null,
        public ?int $maxBudgetMinor = null,
        public ?string $experienceLevel = null,
        public ?int $postedWithinDays = null,
        public string $sort = 'newest',
        public ?string $cursor = null,
        public int $perPage = 12,
    ) {}
}
