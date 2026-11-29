<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Jobs\Actions\ChangeJobStatus;
use App\Domain\Jobs\Actions\CreateJob;
use App\Domain\Jobs\Actions\UpdateJob;
use App\Domain\Jobs\Data\JobData;
use App\Domain\Jobs\Data\JobSearchCriteria;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Jobs\Search\JobSearch;
use App\Http\Resources\Api\JobResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class JobController extends ApiController
{
    /** Search published jobs. */
    public function index(Request $request, JobSearch $search): AnonymousResourceCollection
    {
        $request->validate([
            'filter.q' => ['nullable', 'string', 'max:100'],
            'filter.category' => ['nullable', 'integer'],
            'filter.skill' => ['nullable', 'integer'],
            'filter.budget_type' => ['nullable', 'in:fixed,hourly'],
            'filter.min_budget' => ['nullable', 'integer', 'min:0'],
            'filter.max_budget' => ['nullable', 'integer', 'min:0'],
            'filter.experience_level' => ['nullable', 'in:entry,intermediate,expert'],
            'filter.posted_within_days' => ['nullable', 'integer', 'between:1,365'],
            'sort' => ['nullable', Rule::in(JobSearchCriteria::SORTS)],
            'page.cursor' => ['nullable', 'string', 'max:500'],
        ]);
        $int = fn (string $key): ?int => $request->filled($key) ? (int) $request->input($key) : null;

        $page = $search->search(new JobSearchCriteria(
            query: (string) $request->input('filter.q', ''),
            categoryId: $int('filter.category'),
            skillIds: $request->filled('filter.skill') ? [(int) $request->input('filter.skill')] : [],
            budgetType: $request->input('filter.budget_type'),
            minBudgetMinor: $int('filter.min_budget'),
            maxBudgetMinor: $int('filter.max_budget'),
            experienceLevel: $request->input('filter.experience_level'),
            postedWithinDays: $int('filter.posted_within_days'),
            sort: (string) $request->input('sort', 'newest'),
            cursor: $request->input('page.cursor'),
            perPage: $this->perPage($request),
        ));

        return JobResource::collection($page->items)->additional([
            'meta' => ['next_cursor' => $page->nextCursor],
            'links' => ['next' => $page->nextCursor ? $request->fullUrlWithQuery(['page' => ['cursor' => $page->nextCursor] + (array) $request->query('page', [])]) : null],
        ]);
    }

    public function show(int $job): JobResource
    {
        $model = JobPost::query()->with('skills')->findOrFail($job);
        $this->authorize('view', $model);

        return new JobResource($model);
    }

    public function store(Request $request, CreateJob $create): JsonResponse
    {
        $this->authorize('create', JobPost::class);
        $job = $create->handle($this->user($request), JobData::fromValidated($request->validate(JobData::rules())));

        return (new JobResource($job->load('skills')))->response()->setStatusCode(201);
    }

    /** Send the full representation with the `lock_version` you read. */
    public function update(Request $request, int $job, UpdateJob $update): JobResource
    {
        $model = JobPost::query()->findOrFail($job);
        $this->authorize('update', $model);
        $data = $request->validate(JobData::rules() + ['lock_version' => ['required', 'integer']]);

        return new JobResource($update->handle($model, JobData::fromValidated($data), (int) $data['lock_version']));
    }

    public function publish(int $job, ChangeJobStatus $change): JobResource
    {
        $model = JobPost::query()->findOrFail($job);
        $this->authorize('update', $model);

        return new JobResource($change->handle($model, JobStatus::Published));
    }
}
