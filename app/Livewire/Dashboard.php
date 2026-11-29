<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Domain\Bidding\Enums\BidStatus;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Contracts\Enums\ContractStatus;
use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Jobs\Models\JobInvitation;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Models\LedgerAccount;
use App\Domain\Wallet\Models\Wallet;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class Dashboard extends Component
{
    use Toasts;

    public function render(): View
    {
        $user = $this->currentUser()->load('freelancerProfile', 'roles');
        $currency = Wallet::for($user->id)->currency;
        $balances = LedgerAccount::query()->where('owner_key', "user:{$user->id}")->where('currency', $currency)->get()
            ->mapWithKeys(fn (LedgerAccount $a) => [$a->type->value => $a->money()->format()]);

        $active = Contract::query()->forUser($user->id)->whereNotIn('status', [ContractStatus::Completed, ContractStatus::Cancelled]);

        return view('livewire.dashboard', [
            'user' => $user,
            'balances' => $balances,
            'zero' => Money::of(0, $currency)->format(),
            'contracts' => (clone $active)->latest('updated_at')->limit(5)->get(),
            'activeCount' => $active->count(),
            'awaitingReview' => $user->isClient() ? Milestone::query()->with('contract')->where('status', MilestoneStatus::Submitted)
                ->whereHas('contract', fn (Builder $q) => $q->where('client_id', $user->id))->limit(5)->get() : collect(),
            'jobs' => $user->isClient() ? JobPost::query()->where('client_id', $user->id)->latest('id')->limit(5)->get() : collect(),
            'bids' => $user->isFreelancer() ? Bid::query()->with('jobPost')->where('freelancer_id', $user->id)->latest('id')->limit(5)->get() : collect(),
            'openBids' => $user->isFreelancer() ? Bid::query()->where('freelancer_id', $user->id)->whereIn('status', [BidStatus::Submitted, BidStatus::Shortlisted])->count() : 0,
            'invitations' => $user->isFreelancer() ? JobInvitation::query()->with('jobPost')->where('freelancer_id', $user->id)->latest('id')->limit(3)->get() : collect(),
        ])->title(__('Dashboard'));
    }
}
