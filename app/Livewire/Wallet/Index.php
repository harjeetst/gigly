<?php

declare(strict_types=1);

namespace App\Livewire\Wallet;

use App\Domain\Payments\Models\Payment;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Actions\RequestPayout;
use App\Domain\Wallet\Enums\TransactionType;
use App\Domain\Wallet\Models\LedgerAccount;
use App\Domain\Wallet\Models\PayoutRequest;
use App\Domain\Wallet\Models\Wallet;
use App\Domain\Wallet\Queries\Statement;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use Toasts, WithPagination;

    #[Url]
    public string $type = '';

    #[Url]
    public string $account = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public string $currency = 'USD';

    public string $withdrawAmount = '';

    public string $destination = '';

    /** Regenerated after each success, so a double submit cannot withdraw twice. */
    #[Locked]
    public string $payoutKey = '';

    public function mount(): void
    {
        $this->currency = Wallet::for($this->currentUser()->id)->currency;
        $this->payoutKey = (string) Str::uuid();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['type', 'account', 'from', 'to', 'currency'], true)) {
            $this->resetPage();
        }
    }

    public function withdraw(RequestPayout $request): void
    {
        $user = $this->currentUser();
        abort_unless($user->hasVerifiedEmail(), 403);

        $this->validate([
            'withdrawAmount' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'destination' => ['required', 'string', 'min:4', 'max:200'],
            'currency' => [Rule::in(config('gigly.currencies'))],
        ]);

        $request->handle($user, Money::fromDecimal($this->withdrawAmount, $this->currency), $this->destination, $this->payoutKey);

        $this->reset('withdrawAmount', 'destination');
        $this->payoutKey = (string) Str::uuid();
        $this->toast(__('Withdrawal requested. An admin will review it.'));
    }

    public function render(Statement $statement): View
    {
        $user = $this->currentUser();
        $filters = ['type' => $this->type, 'account' => $this->account, 'from' => $this->from, 'to' => $this->to, 'currency' => $this->currency];
        $balances = LedgerAccount::query()->where('owner_key', "user:{$user->id}")->where('currency', $this->currency)->get()
            ->mapWithKeys(fn (LedgerAccount $a) => [$a->type->value => $a->balance]);

        return view('livewire.wallet.index', [
            // Top-ups are credited by a queued webhook handler, so keep refreshing while one is in flight.
            'processing' => Payment::query()->where('user_id', $user->id)->where('status', 'pending')->where('created_at', '>', now()->subMinutes(5))->exists(),
            'balances' => $balances,
            'entries' => $statement->query($user->id, $filters)->paginate(15),
            'flow' => $statement->monthlyFlow($user->id, $this->currency),
            'payouts' => PayoutRequest::query()->where('user_id', $user->id)->latest('id')->limit(5)->get(),
            'types' => TransactionType::cases(),
            'exportUrl' => route('wallet.export', array_filter($filters)),
        ])->title(__('Wallet'));
    }
}
