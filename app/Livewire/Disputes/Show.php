<?php

declare(strict_types=1);

namespace App\Livewire\Disputes;

use App\Domain\Disputes\Actions\ResolveDispute;
use App\Domain\Disputes\Enums\DisputeOutcome;
use App\Domain\Disputes\Models\Dispute;
use App\Domain\Shared\Actions\StoreUpload;
use App\Domain\Shared\ValueObjects\Money;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Show extends Component
{
    use Toasts, WithFileUploads;

    #[Locked]
    public int $disputeId;

    public string $comment = '';

    /** @var list<UploadedFile> */
    public array $evidence = [];

    public string $outcome = 'split';

    public string $freelancerAmount = '';

    public string $note = '';

    public function mount(Dispute $dispute): void
    {
        $dispute->load('contract');
        $this->authorize('view', $dispute);
        $this->disputeId = $dispute->id;
    }

    public function addComment(StoreUpload $upload): void
    {
        $dispute = $this->dispute();
        $this->authorize('view', $dispute);
        abort_if($dispute->status->value === 'resolved', 409);
        $this->validate(['comment' => ['required', 'string', 'max:3000'], 'evidence' => ['array', 'max:5'], 'evidence.*' => StoreUpload::rules()]);

        $dispute->comments()->create(['user_id' => $this->currentUser()->id, 'body' => $this->comment]);

        foreach ($this->evidence as $file) {
            $upload->handle($file, $dispute, $this->currentUser());
        }

        $this->reset('comment', 'evidence');
    }

    public function resolve(ResolveDispute $resolve): void
    {
        $dispute = $this->dispute();
        $this->authorize('resolve', $dispute);
        $this->validate([
            'outcome' => ['required', Rule::enum(DisputeOutcome::class)],
            'freelancerAmount' => ['required_if:outcome,split', 'nullable', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'note' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $share = $this->outcome === 'split' ? Money::fromDecimal($this->freelancerAmount, $dispute->milestone->currency)->amount : 0;
        $resolve->handle($dispute, $this->currentUser(), DisputeOutcome::from($this->outcome), $this->note, $share);
        $this->toast(__('Dispute resolved.'));
    }

    public function render(): View
    {
        $dispute = $this->dispute()->load(['comments.user', 'files']);
        $this->authorize('view', $dispute);

        return view('livewire.disputes.show', ['dispute' => $dispute])->title(__('Dispute #:id', ['id' => $dispute->id]));
    }

    private function dispute(): Dispute
    {
        return Dispute::query()->with(['contract.client', 'contract.freelancer', 'milestone'])->findOrFail($this->disputeId);
    }
}
