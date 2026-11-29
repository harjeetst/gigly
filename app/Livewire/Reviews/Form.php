<?php

declare(strict_types=1);

namespace App\Livewire\Reviews;

use App\Domain\Contracts\Models\Contract;
use App\Domain\Reviews\Actions\SubmitReview;
use App\Domain\Reviews\Models\Review;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Form extends Component
{
    use Toasts;

    #[Locked]
    public int $contractId;

    public int $rating = 5;

    public string $comment = '';

    public function save(SubmitReview $submit): void
    {
        $contract = Contract::query()->findOrFail($this->contractId);
        $this->authorize('participate', $contract);
        $this->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['required', 'string', 'min:10', 'max:2000']]);

        $submit->handle($contract, $this->currentUser(), $this->rating, $this->comment);
        $this->toast(__('Thank you for your review.'));
    }

    public function render(SubmitReview $submit): View
    {
        $contract = Contract::query()->findOrFail($this->contractId);
        $this->authorize('view', $contract);
        $userId = $this->currentUser()->id;
        $reviews = Review::query()->with('reviewer')->where('contract_id', $contract->id)->get();

        return view('livewire.reviews.form', [
            'mine' => $reviews->firstWhere('reviewer_id', $userId),
            'theirs' => $reviews->first(fn (Review $r) => $r->reviewer_id !== $userId && $r->published_at !== null),
            'blocked' => $submit->blockedBecause($contract, $this->currentUser()),
        ]);
    }
}
