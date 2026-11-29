<?php

declare(strict_types=1);

namespace App\Livewire\Contracts;

use App\Domain\Contracts\Actions\AddMilestone;
use App\Domain\Contracts\Actions\CancelContract;
use App\Domain\Contracts\Actions\ReleaseMilestone;
use App\Domain\Contracts\Actions\RequestRevision;
use App\Domain\Contracts\Actions\SubmitWork;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Contracts\Sagas\MilestoneFundingSaga;
use App\Domain\Disputes\Models\Dispute;
use App\Domain\Shared\Actions\StoreUpload;
use App\Domain\Shared\ValueObjects\Money;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Show extends Component
{
    use Toasts, WithFileUploads;

    #[Locked]
    public int $contractId;

    /** @var array<int, string> */
    public array $notes = [];

    /** @var list<UploadedFile> */
    public array $deliverables = [];

    public string $newTitle = '';

    public string $newAmount = '';

    public function mount(Contract $contract): void
    {
        $this->authorize('view', $contract);
        $this->contractId = $contract->id;
    }

    public function fund(int $milestoneId, MilestoneFundingSaga $saga): void
    {
        $this->authorize('pay', $this->contract());
        $checkout = $saga->start($this->milestone($milestoneId));

        if ($checkout !== null) {
            $this->redirect($checkout);

            return;
        }

        $this->toast(__('Milestone funded. Funds are in escrow.'));
    }

    public function submitWork(int $milestoneId, SubmitWork $submit): void
    {
        $this->authorize('deliver', $this->contract());
        $this->validate([
            "notes.{$milestoneId}" => ['required', 'string', 'max:5000'],
            'deliverables' => ['array', 'max:5'],
            'deliverables.*' => StoreUpload::rules(),
        ]);

        $submit->handle($this->milestone($milestoneId), $this->currentUser(), $this->notes[$milestoneId], $this->deliverables);
        $this->reset('notes', 'deliverables');
        $this->toast(__('Work submitted for review.'));
    }

    public function approve(int $milestoneId, ReleaseMilestone $release): void
    {
        $this->authorize('pay', $this->contract());
        $release->handle($this->milestone($milestoneId));
        $this->toast(__('Payment released.'));
    }

    public function requestRevision(int $milestoneId, RequestRevision $revision): void
    {
        $this->authorize('pay', $this->contract());
        $this->validate(["notes.{$milestoneId}" => ['required', 'string', 'max:2000']]);

        $revision->handle($this->milestone($milestoneId), $this->notes[$milestoneId]);
        $this->reset('notes');
        $this->toast(__('Revision requested.'));
    }

    public function addMilestone(AddMilestone $add): void
    {
        $contract = $this->contract();
        $this->authorize('pay', $contract);
        $this->validate(['newTitle' => ['required', 'string', 'max:150'], 'newAmount' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/']]);

        $add->handle($contract, $this->newTitle, Money::fromDecimal($this->newAmount, $contract->currency));
        $this->reset('newTitle', 'newAmount');
        $this->toast(__('Milestone added.'));
    }

    public function cancel(CancelContract $cancel): void
    {
        $contract = $this->contract();
        $this->authorize('participate', $contract);
        $cancel->handle($contract, $this->currentUser());
        $this->toast(__('Contract cancelled.'));
    }

    public function render(): View
    {
        $contract = $this->contract()->load(['client', 'freelancer', 'milestones.submissions.files']);
        $user = $this->currentUser();

        return view('livewire.contracts.show', [
            'contract' => $contract,
            'disputes' => Dispute::query()->where('contract_id', $contract->id)->pluck('id', 'milestone_id'),
            'isClient' => $user->id === $contract->client_id,
            'isFreelancer' => $user->id === $contract->freelancer_id,
        ])->title($contract->title);
    }

    private function contract(): Contract
    {
        $contract = Contract::query()->findOrFail($this->contractId);
        $this->authorize('view', $contract);

        return $contract;
    }

    /** Scoped to this contract: a milestone id from elsewhere is a 404. */
    private function milestone(int $id): Milestone
    {
        return Milestone::query()->where('contract_id', $this->contractId)->findOrFail($id);
    }
}
