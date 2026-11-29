<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Search;

use App\Domain\Jobs\Data\JobSearchCriteria;
use App\Domain\Jobs\Data\JobSearchPage;
use App\Domain\Jobs\Models\JobPost;
use Meilisearch\Client;
use Throwable;

/**
 * Full-text search in Meilisearch. Sorted listings use real keyset cursors
 * (sort value + id); relevance ordering has no stable key, so its cursor is an offset.
 */
class MeilisearchJobSearch implements JobSearch
{
    private const SORT_FIELDS = [
        'newest' => ['published_at', 'desc'],
        'budget_high' => ['budget_max_minor', 'desc'],
        'budget_low' => ['budget_min_minor', 'asc'],
    ];

    public function __construct(private Client $client, private DatabaseJobSearch $fallback) {}

    public function search(JobSearchCriteria $c): JobSearchPage
    {
        try {
            return $this->searchIndex($c);
        } catch (Throwable $e) {
            report($e);

            return $this->fallback->search($c);
        }
    }

    private function searchIndex(JobSearchCriteria $c): JobSearchPage
    {
        $filters = array_values(array_filter([
            $c->categoryId ? "category_id = {$c->categoryId}" : null,
            $c->skillIds ? 'skill_ids IN ['.implode(',', array_map('intval', $c->skillIds)).']' : null,
            // Values are checked against fixed lists before reaching the filter string.
            in_array($c->budgetType, ['fixed', 'hourly'], true) ? "budget_type = {$c->budgetType}" : null,
            in_array($c->experienceLevel, ['entry', 'intermediate', 'expert'], true) ? "experience_level = {$c->experienceLevel}" : null,
            $c->minBudgetMinor ? "budget_max_minor >= {$c->minBudgetMinor}" : null,
            $c->maxBudgetMinor ? "budget_min_minor <= {$c->maxBudgetMinor}" : null,
            $c->postedWithinDays ? 'published_at >= '.now()->subDays($c->postedWithinDays)->getTimestamp() : null,
        ]));

        $cursor = $this->decode($c->cursor);
        $params = ['limit' => $c->perPage + 1];
        $sort = self::SORT_FIELDS[$c->sort] ?? null;

        if ($sort === null) {
            $params['offset'] = (int) ($cursor['o'] ?? 0);
        } else {
            [$field, $direction] = $sort;
            $params['sort'] = ["{$field}:{$direction}", "id:{$direction}"];

            if (isset($cursor['v'], $cursor['i'])) {
                $op = $direction === 'desc' ? '<' : '>';
                $v = (int) $cursor['v'];
                $i = (int) $cursor['i'];
                $filters[] = "({$field} {$op} {$v} OR ({$field} = {$v} AND id {$op} {$i}))";
            }
        }

        if ($filters) {
            $params['filter'] = implode(' AND ', $filters);
        }

        /** @var array<int, array<string, mixed>> $hits */
        $hits = $this->client->index((new JobPost)->searchableAs())->search($c->query, $params)->getHits();
        $more = count($hits) > $c->perPage;
        $hits = array_slice($hits, 0, $c->perPage);

        $next = null;
        if ($more) {
            $last = $hits[count($hits) - 1];
            $next = $this->encode($sort === null
                ? ['o' => (int) ($params['offset'] ?? 0) + $c->perPage]
                : ['v' => $last[$sort[0]], 'i' => $last['id']]);
        }

        // The database stays authoritative: stale index entries are filtered out here.
        $ids = array_map(fn (array $h) => (int) $h['id'], $hits);
        $models = JobPost::query()->open()->with(['category', 'skills'])->whereKey($ids)->get()
            ->sortBy(fn (JobPost $j) => array_search($j->id, $ids, true))->values();

        return new JobSearchPage($models, $next);
    }

    /** @param  array<string, mixed>  $data */
    private function encode(array $data): string
    {
        return rtrim(strtr(base64_encode((string) json_encode($data)), '+/', '-_'), '=');
    }

    /** @return array<string, mixed> */
    private function decode(?string $cursor): array
    {
        $data = $cursor ? json_decode((string) base64_decode(strtr($cursor, '-_', '+/'), true), true) : null;

        return is_array($data) ? $data : [];
    }
}
