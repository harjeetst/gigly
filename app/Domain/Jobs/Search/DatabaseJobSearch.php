<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Search;

use App\Domain\Jobs\Data\JobSearchCriteria;
use App\Domain\Jobs\Data\JobSearchPage;
use App\Domain\Jobs\Models\JobPost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Cursor;

/** MySQL implementation with keyset pagination; used when Meilisearch is not configured or unreachable. */
class DatabaseJobSearch implements JobSearch
{
    public function search(JobSearchCriteria $c): JobSearchPage
    {
        $query = JobPost::query()->open()
            ->with(['category', 'skills'])
            ->when($c->query !== '', function (Builder $q) use ($c) {
                $term = '%'.addcslashes($c->query, '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('title', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->when($c->categoryId, fn (Builder $q, int $id) => $q->where('category_id', $id))
            ->when($c->skillIds, fn (Builder $q, array $ids) => $q->whereHas('skills', fn (Builder $s) => $s->whereIn('skills.id', $ids)))
            ->when($c->budgetType, fn (Builder $q, string $t) => $q->where('budget_type', $t))
            ->when($c->minBudgetMinor, fn (Builder $q, int $v) => $q->where('budget_max_minor', '>=', $v))
            ->when($c->maxBudgetMinor, fn (Builder $q, int $v) => $q->where('budget_min_minor', '<=', $v))
            ->when($c->experienceLevel, fn (Builder $q, string $l) => $q->where('experience_level', $l))
            ->when($c->postedWithinDays, fn (Builder $q, int $d) => $q->where('published_at', '>=', now()->subDays($d)));

        match ($c->sort) {
            'budget_high' => $query->orderByDesc('budget_max_minor')->orderByDesc('id'),
            'budget_low' => $query->orderBy('budget_min_minor')->orderBy('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $page = $query->cursorPaginate($c->perPage, ['*'], 'cursor', Cursor::fromEncoded($c->cursor));

        return new JobSearchPage(JobPost::query()->getModel()->newCollection($page->items()), $page->nextCursor()?->encode());
    }
}
