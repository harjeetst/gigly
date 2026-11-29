<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Jobs\Actions\ChangeJobStatus;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Services\Audit;
use Illuminate\Contracts\View\View;

class Jobs extends AdminPage
{
    public function takeDown(int $id, ChangeJobStatus $change): void
    {
        $job = JobPost::query()->findOrFail($id);
        $change->handle($job, JobStatus::Cancelled);
        Audit::log('job.moderated', $job);
        $this->toast(__('Job taken down. Bidders were refunded their connects.'));
    }

    public function render(): View
    {
        return view('livewire.admin.jobs', ['jobs' => JobPost::query()->with('client')->latest('id')->paginate(20)])->title(__('Job moderation'));
    }
}
