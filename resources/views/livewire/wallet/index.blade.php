@php use App\Domain\Shared\ValueObjects\Money; @endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1>{{ __('Wallet') }}</h1>
        <div>
            <label class="sr-only" for="currency">{{ __('Currency') }}</label>
            <select id="currency" class="input w-auto" wire:model.live="currency">
                @foreach (config('gigly.currencies') as $code)<option value="{{ $code }}">{{ $code }}</option>@endforeach
            </select>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat :label="__('Available')" :value="Money::of($balances['available'] ?? 0, $currency)" />
        <x-ui.stat :label="__('In escrow')" :value="Money::of($balances['escrow'] ?? 0, $currency)" :hint="__('Held for funded milestones')" />
        <x-ui.stat :label="__('Pending withdrawal')" :value="Money::of($balances['payout_pending'] ?? 0, $currency)" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card lg:col-span-2"><h2 class="mb-4">{{ __('Last six months') }}</h2><x-ui.flow-chart :flow="$flow" :currency="$currency" /></section>
        <div class="space-y-4">
            @if (class_exists(\App\Livewire\Wallet\TopUp::class))
                <livewire:wallet.top-up :currency="$currency" :key="'topup-'.$currency" />
            @endif
            <form class="card space-y-3" wire:submit="withdraw">
                <h2>{{ __('Withdraw') }}</h2>
                <x-ui.field name="withdrawAmount" :label="__('Amount (:currency)', ['currency' => $currency])" inputmode="decimal" wire:model="withdrawAmount" />
                <x-ui.field name="destination" :label="__('Bank account or payout reference')" wire:model="destination" />
                <button class="btn-secondary w-full" wire:loading.attr="disabled">{{ __('Request withdrawal') }}</button>
                @foreach ($payouts as $payout)
                    <div class="flex justify-between text-sm"><span>{{ $payout->money() }}</span><x-ui.status :status="$payout->status" /></div>
                @endforeach
            </form>
        </div>
    </div>

    <section class="card space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2>{{ __('Transactions') }}</h2>
            <a class="btn-secondary btn-sm" href="{{ $exportUrl }}">{{ __('Export CSV') }}</a>
        </div>
        <div class="grid gap-3 sm:grid-cols-4">
            <x-ui.field name="type" type="select" :label="__('Type')" wire:model.live="type">
                <option value="">{{ __('All') }}</option>
                @foreach ($types as $t)<option value="{{ $t->value }}">{{ __(Str::headline($t->value)) }}</option>@endforeach
            </x-ui.field>
            <x-ui.field name="account" type="select" :label="__('Account')" wire:model.live="account">
                <option value="">{{ __('All') }}</option><option value="available">{{ __('Available') }}</option><option value="escrow">{{ __('Escrow') }}</option><option value="payout_pending">{{ __('Pending withdrawal') }}</option>
            </x-ui.field>
            <x-ui.field name="from" type="date" :label="__('From')" wire:model.live="from" />
            <x-ui.field name="to" type="date" :label="__('To')" wire:model.live="to" />
        </div>
        @if ($entries->isEmpty())
            <x-ui.empty :title="__('No transactions yet')" :text="__('Add funds or complete work to see activity here.')" />
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Account') }}</th><th class="text-right!">{{ __('Amount') }}</th><th class="text-right!">{{ __('Balance') }}</th></tr></thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            <tr wire:key="e{{ $entry->id }}">
                                <td><x-ui.time :at="$entry->created_at" /></td>
                                <td>{{ __(Str::headline($entry->transaction->type->value)) }}</td>
                                <td>{{ __(Str::headline($entry->account->type->value)) }}</td>
                                <td class="text-right tabular-nums {{ $entry->amount > 0 ? 'text-emerald-700 dark:text-emerald-400' : '' }}">{{ $entry->amount > 0 ? '+' : '' }}{{ $entry->money() }}</td>
                                <td class="text-right tabular-nums">{{ Money::of($entry->balance_after, $entry->currency) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $entries->links() }}
        @endif
    </section>
</div>
