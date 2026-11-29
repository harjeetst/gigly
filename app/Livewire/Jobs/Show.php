<?php

declare(strict_types=1);

namespace App\Livewire\Jobs;

use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Actions\ChangeJobStatus;
use App\Domain\Jobs\Actions\InviteFreelancer;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\JobPost;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    use Toasts;

    #[Locked]
    public int $jobId;

    public string $inviteEmail = '';

    public function mount(JobPost $job): void
    {
        $this->authorize('view', $job);
        $this->jobId = $job->id;
    }

    public function setStatus(string $status, ChangeJobStatus $change): void
    {
        $job = $this->job();
        $this->authorize('update', $job);

        $to = JobStatus::from($status);
        abort_if($to === JobStatus::Filled, 403);
        $change->handle($job, $to);

        $this->toast(__('Job updated.'));
    }

    public function invite(InviteFreelancer $invite): void
    {
        $job = $this->job();
        $this->authorize('update', $job);
        $this->validate(['inviteEmail' => ['required', 'email']]);

        $freelancer = User::role('freelancer')->where('email', $this->inviteEmail)->first();

        if (! $freelancer) {
            $this->addError('inviteEmail', __('No freelancer uses that address.'));

            return;
        }

        $invite->handle($job, $freelancer);
        $this->reset('inviteEmail');
        $this->toast(__('Invitation sent.'));
    }

    public function render(): View
    {
        $job = $this->job();

        return view('livewire.jobs.show', ['job' => $job, 'isOwner' => auth()->id() === $job->client_id])->title($job->title);
    }

    private function job(): JobPost
    {
        return JobPost::query()->with(['category', 'skills', 'files', 'client.clientProfile'])->findOrFail($this->jobId);
    }
}
