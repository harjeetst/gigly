<?php

declare(strict_types=1);

namespace App\Livewire\Jobs;

use App\Domain\Jobs\Actions\ChangeJobStatus;
use App\Domain\Jobs\Actions\CreateJob;
use App\Domain\Jobs\Actions\UpdateJob;
use App\Domain\Jobs\Data\JobData;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\Category;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Actions\StoreUpload;
use App\Domain\Shared\Models\Skill;
use App\Domain\Shared\ValueObjects\Money;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Form extends Component
{
    use Toasts, WithFileUploads;

    #[Locked]
    public ?int $jobId = null;

    #[Locked]
    public int $version = 0;

    /** @var array<string, mixed> */
    public array $form = [
        'category_id' => '', 'title' => '', 'description' => '', 'budget_type' => 'fixed', 'budget_min' => '', 'budget_max' => '',
        'currency' => 'USD', 'experience_level' => 'intermediate', 'skill_ids' => [], 'deadline' => '',
    ];

    /** @var list<UploadedFile> */
    public array $attachments = [];

    public function mount(?JobPost $job = null): void
    {
        if (! $job?->exists) {
            $this->authorize('create', JobPost::class);

            return;
        }

        $this->authorize('update', $job);
        $this->jobId = $job->id;
        $this->version = $job->lock_version;
        $job->load('skills');
        $this->form = [
            'category_id' => $job->category_id,
            'title' => $job->title,
            'description' => $job->description,
            'budget_type' => $job->budget_type->value,
            'budget_min' => Money::of($job->budget_min_minor, $job->currency)->toDecimal(),
            'budget_max' => Money::of($job->budget_max_minor, $job->currency)->toDecimal(),
            'currency' => $job->currency,
            'experience_level' => $job->experience_level->value,
            'skill_ids' => $job->skills->pluck('id')->all(),
            'deadline' => $job->deadline?->format('Y-m-d') ?? '',
        ];
    }

    public function save(bool $publish = false): void
    {
        $create = app(CreateJob::class);
        $update = app(UpdateJob::class);
        $status = app(ChangeJobStatus::class);
        $upload = app(StoreUpload::class);

        $rules = [];
        foreach (JobData::rules() as $field => $rule) {
            $rules["form.{$field}"] = array_map(fn ($r) => $r === 'gte:budget_min' ? 'gte:form.budget_min' : $r, $rule);
        }
        $rules['attachments'] = ['array', 'max:5'];
        $rules['attachments.*'] = StoreUpload::rules();

        $this->validate($rules);
        $data = JobData::fromValidated($this->form);

        if ($this->jobId) {
            $job = JobPost::query()->findOrFail($this->jobId);
            $this->authorize('update', $job);
            $job = $update->handle($job, $data, $this->version);
        } else {
            $this->authorize('create', JobPost::class);
            $job = $create->handle($this->currentUser(), $data);
        }

        foreach ($this->attachments as $file) {
            $upload->handle($file, $job, $this->currentUser());
        }

        if ($publish && $job->status === JobStatus::Draft) {
            $status->handle($job, JobStatus::Published);
        }

        session()->flash('status', __('Job saved.'));
        $this->redirectRoute('jobs.show', $job);
    }

    public function render(): View
    {
        return view('livewire.jobs.form', ['categories' => Category::options(), 'skills' => Skill::options()])
            ->title($this->jobId ? __('Edit job') : __('Post a job'));
    }
}
