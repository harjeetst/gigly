<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Wallet\Actions\ReviewPayout;
use App\Domain\Wallet\Models\PayoutRequest;
use Illuminate\Contracts\View\View;

class Payouts extends AdminPage
{
    public function approve(int $id, ReviewPayout $review): void
    {
        $review->approve(PayoutRequest::query()->findOrFail($id), $this->currentUser());
        $this->toast(__('Withdrawal approved.'));
    }

    public function reject(int $id, ReviewPayout $review): void
    {
        $review->reject(PayoutRequest::query()->findOrFail($id), $this->currentUser(), __('Rejected after review.'));
        $this->toast(__('Withdrawal rejected and funds returned.'));
    }

    public function render(): View
    {
        return view('livewire.admin.payouts', [
            'payouts' => PayoutRequest::query()->with('user')->orderByRaw("status <> 'requested'")->orderByDesc('id')->paginate(20),
        ])->title(__('Payouts'));
    }
}
