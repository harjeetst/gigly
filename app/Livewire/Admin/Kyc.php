<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Identity\Actions\ReviewKyc;
use App\Domain\Identity\Enums\KycStatus;
use App\Domain\Identity\Models\KycVerification;
use Illuminate\Contracts\View\View;

class Kyc extends AdminPage
{
    public function decide(int $id, bool $approve, ReviewKyc $review): void
    {
        $review->handle(KycVerification::query()->findOrFail($id), $this->currentUser(), $approve, $approve ? null : 'Document could not be verified.');
        $this->toast(__('Decision recorded.'));
    }

    public function render(): View
    {
        return view('livewire.admin.kyc', [
            'pending' => KycVerification::query()->with('user')->where('status', KycStatus::Pending)->orderBy('id')->paginate(20),
        ])->title(__('Identity review'));
    }
}
