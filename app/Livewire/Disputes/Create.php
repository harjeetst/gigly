<?php

declare(strict_types=1);

namespace App\Livewire\Disputes;

use App\Domain\Contracts\Models\Milestone;
use App\Domain\Disputes\Actions\OpenDispute;
use App\Domain\Shared\Actions\StoreUpload;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use Toasts, WithFileUploads;

    #[Locked]
    public int $milestoneId;

    public string $reason = '';

    /** @var list<UploadedFile> */
    public array $evidence = [];

    public function mount(Milestone $milestone): void
    {
        $milestone->load('contract');
        $this->authorize('participate', $milestone->contract);
        $this->milestoneId = $milestone->id;
    }

    public function save(OpenDispute $open): void
    {
        $milestone = Milestone::query()->with('contract')->findOrFail($this->milestoneId);
        $this->authorize('participate', $milestone->contract);
        $this->validate(['reason' => ['required', 'string', 'min:30', 'max:3000'], 'evidence' => ['array', 'max:5'], 'evidence.*' => StoreUpload::rules()]);

        $dispute = $open->handle($milestone, $this->currentUser(), $this->reason, $this->evidence);
        $this->redirectRoute('disputes.show', $dispute);
    }

    public function render(): View
    {
        return view('livewire.disputes.create', ['milestone' => Milestone::query()->findOrFail($this->milestoneId)])->title(__('Open a dispute'));
    }
}
