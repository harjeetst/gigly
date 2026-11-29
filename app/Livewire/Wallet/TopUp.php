<?php

declare(strict_types=1);

namespace App\Livewire\Wallet;

use App\Domain\Payments\Actions\CreateTopUp;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Sagas\RefundSaga;
use App\Domain\Shared\ValueObjects\Money;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TopUp extends Component
{
    use Toasts;

    #[Locked]
    public string $currency = 'USD';

    public string $amount = '';

    #[Locked]
    public string $key = '';

    public function mount(): void
    {
        $this->key = (string) Str::uuid();
    }

    public function pay(CreateTopUp $topUp): void
    {
        $user = $this->currentUser();
        abort_unless($user->hasVerifiedEmail(), 403);
        $this->validate(['amount' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/']]);

        $money = Money::fromDecimal($this->amount, $this->currency);
        // The amount is part of the key so editing it creates a new checkout.
        $payment = $topUp->handle($user->id, $money, "{$this->key}:{$money->amount}");

        $this->redirect((string) $payment->checkout_url);
    }

    public function refund(int $paymentId, RefundSaga $saga): void
    {
        $payment = Payment::query()->where('user_id', $this->currentUser()->id)->findOrFail($paymentId);
        $saga->handle($payment, Money::of($payment->refundableMinor(), $payment->currency), 'full');
        $this->toast(__('Refund sent to your card.'));
        $this->redirectRoute('wallet.index');
    }

    public function render(): View
    {
        return view('livewire.wallet.top-up', [
            'payments' => Payment::query()->where('user_id', $this->currentUser()->id)->where('currency', $this->currency)
                ->where('status', 'succeeded')->latest('id')->limit(3)->get(),
        ]);
    }
}
