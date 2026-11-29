@php use App\Domain\Shared\ValueObjects\Money; @endphp
<div class="space-y-6">
    <x-layouts.admin-nav />
    <h1>{{ __('Platform overview') }}</h1>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat :label="__('Platform revenue')" :value="Money::of($revenue, $currency)" />
        <x-ui.stat :label="__('Held in escrow')" :value="Money::of($escrow, $currency)" />
        @foreach ($counts as $label => $count)<x-ui.stat :label="$label" :value="number_format($count)" />@endforeach
    </div>
    <section class="card"><h2 class="mb-4">{{ __('Fee revenue by month') }}</h2><x-ui.flow-chart :flow="$flow" :currency="$currency" /></section>
    <section class="card space-y-3">
        <div class="flex items-center justify-between"><h2>{{ __('Ledger reconciliation') }}</h2><button class="btn-secondary" wire:click="reconcile" wire:loading.attr="disabled">{{ __('Run now') }}</button></div>
        @if ($reconciliation === [])<p class="badge-green">{{ __('No discrepancies') }}</p>@endif
        @foreach ($reconciliation ?? [] as $problem)<p class="error">{{ $problem }}</p>@endforeach
    </section>
</div>
