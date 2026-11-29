<?php

declare(strict_types=1);

namespace App\Livewire\Bidding;

use App\Domain\Bidding\Actions\AcceptBid;
use App\Domain\Bidding\Actions\DecideBid;
use App\Domain\Bidding\Actions\SubmitBid;
use App\Domain\Bidding\Actions\UpdateBid;
use App\Domain\Bidding\Data\BidData;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\ValueObjects\Money;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Pennant\Feature;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Panel extends Component
{
    use Toasts;

    #[Locked]
    public int $jobId;

    public string $amount = '';

    public string $delivery_days = '';

    public string $cover_letter = '';

    /** @var list<array{title: string, amount: string}> */
    public array $milestones = [];

    public bool $editing = false;

    public function addMilestone(): void
    {
        $this->milestones = [...$this->milestones, ['title' => '', 'amount' => '']];
    }

    public function removeMilestone(int $index): void
    {
        $this->milestones = array_values(array_filter($this->milestones, fn (int $i) => $i !== $index, ARRAY_FILTER_USE_KEY));
    }

    public function edit(): void
    {
        $bid = $this->myBid();
        abort_unless($bid !== null, 404);

        $this->amount = $bid->money()->toDecimal();
        $this->delivery_days = (string) $bid->delivery_days;
        $this->cover_letter = $bid->cover_letter;
        $this->milestones = array_values(array_map(
            fn (array $m) => ['title' => (string) $m['title'], 'amount' => Money::of((int) $m['amount_minor'], $bid->currency)->toDecimal()],
            $bid->milestones ?? [],
        ));
        $this->editing = true;
    }

    public function submit(SubmitBid $submit, UpdateBid $update): void
    {
        $user = $this->currentUser();
        abort_unless($user->isFreelancer() && $user->hasVerifiedEmail(), 403);

        if (! RateLimiter::attempt("bids:{$user->id}", 20, fn () => true)) {
            $this->toast(__('Too many attempts. Wait a minute.'), 'error');

            return;
        }

        $job = $this->job();
        $data = BidData::fromValidated($this->validate(BidData::rules()) + ['milestones' => []], $job->currency);

        if ($this->editing && $bid = $this->myBid()) {
            $this->authorize('update', $bid);
            $update->handle($bid, $data);
            $this->editing = false;
            $this->toast(__('Bid updated.'));

            return;
        }

        $submit->handle($user, $job, $data);
        $this->toast(__('Bid sent.'));
    }

    public function withdraw(DecideBid $decide): void
    {
        $bid = $this->myBid();
        abort_unless($bid !== null, 404);
        $this->authorize('update', $bid);

        $decide->withdraw($bid);
        $this->toast(__('Bid withdrawn.'));
    }

    public function shortlist(int $bidId, DecideBid $decide): void
    {
        $decide->shortlist($this->decidable($bidId));
        $this->toast(__('Shortlisted.'));
    }

    public function reject(int $bidId, DecideBid $decide): void
    {
        $decide->reject($this->decidable($bidId));
        $this->toast(__('Bid rejected.'));
    }

    public function accept(int $bidId, AcceptBid $accept): void
    {
        $contract = $accept->handle($this->decidable($bidId));
        session()->flash('status', __('Bid accepted. Fund the first milestone to start.'));
        $this->redirectRoute('contracts.show', $contract);
    }

    public function render(): View
    {
        $job = $this->job();
        $user = $this->currentUser();
        $isOwner = $user->id === $job->client_id;

        return view('livewire.bidding.panel', [
            'job' => $job,
            'isOwner' => $isOwner,
            'bids' => $isOwner ? Bid::query()->with('freelancer.freelancerProfile')->where('job_post_id', $job->id)->orderByDesc('id')->limit(100)->get() : collect(),
            'mine' => $isOwner ? null : $this->myBid(),
            'connects' => $user->freelancerProfile()->value('connects_balance'),
            'proposals' => Feature::active('milestone-proposals'),
        ]);
    }

    private function job(): JobPost
    {
        $job = JobPost::query()->findOrFail($this->jobId);
        $this->authorize('view', $job);

        return $job;
    }

    private function myBid(): ?Bid
    {
        return Bid::query()->with('jobPost')->where('job_post_id', $this->jobId)->where('freelancer_id', $this->currentUser()->id)->first();
    }

    /** Scoped to this job, so ids from other jobs are rejected. */
    private function decidable(int $bidId): Bid
    {
        $bid = Bid::query()->with('jobPost')->where('job_post_id', $this->jobId)->findOrFail($bidId);
        $this->authorize('decide', $bid);

        return $bid;
    }
}
