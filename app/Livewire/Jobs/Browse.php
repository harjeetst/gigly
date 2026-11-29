<?php

declare(strict_types=1);

namespace App\Livewire\Jobs;

use App\Domain\Jobs\Data\JobSearchCriteria;
use App\Domain\Jobs\Models\Category;
use App\Domain\Jobs\Search\JobSearch;
use App\Domain\Shared\Models\Skill;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

class Browse extends Component
{
    use Toasts;

    #[Url(as: 'q')]
    public string $query = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $skill = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $level = '';

    #[Url]
    public string $minBudget = '';

    #[Url]
    public string $maxBudget = '';

    #[Url]
    public string $posted = '';

    #[Url]
    public string $sort = 'newest';

    #[Url]
    public string $cursor = '';

    public function updated(string $property): void
    {
        // Changing a filter restarts pagination.
        if ($property !== 'cursor') {
            $this->cursor = '';
        }
    }

    public function clear(): void
    {
        $this->reset();
    }

    public function toggleSave(int $jobId): void
    {
        $user = $this->currentUser();
        $row = ['user_id' => $user->id, 'job_post_id' => $jobId];

        if (DB::table('saved_jobs')->where($row)->delete() === 0) {
            DB::table('saved_jobs')->insertOrIgnore($row);
        }
    }

    public function render(JobSearch $search): View
    {
        $minor = fn (string $v): ?int => ctype_digit($v) && strlen($v) <= 8 ? (int) $v * 100 : null;

        $page = $search->search(new JobSearchCriteria(
            query: mb_substr(trim($this->query), 0, 100),
            categoryId: ctype_digit($this->category) ? (int) $this->category : null,
            skillIds: ctype_digit($this->skill) ? [(int) $this->skill] : [],
            budgetType: in_array($this->type, ['fixed', 'hourly'], true) ? $this->type : null,
            minBudgetMinor: $minor($this->minBudget),
            maxBudgetMinor: $minor($this->maxBudget),
            experienceLevel: in_array($this->level, ['entry', 'intermediate', 'expert'], true) ? $this->level : null,
            postedWithinDays: in_array($this->posted, ['1', '7', '30'], true) ? (int) $this->posted : null,
            sort: in_array($this->sort, JobSearchCriteria::SORTS, true) ? $this->sort : 'newest',
            cursor: $this->cursor ?: null,
        ));

        $user = auth()->user();

        return view('livewire.jobs.browse', [
            'jobs' => $page->items,
            'nextCursor' => $page->nextCursor,
            'categories' => Category::options(),
            'skills' => Skill::options(),
            'saved' => $user ? DB::table('saved_jobs')->where('user_id', $user->id)->pluck('job_post_id')->all() : [],
        ])->title(__('Find work'));
    }
}
