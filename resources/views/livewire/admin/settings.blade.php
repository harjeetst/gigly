<div class="space-y-4">
    <x-layouts.admin-nav />
    <h1>{{ __('Fees and feature flags') }}</h1>
    <form wire:submit="save" class="card grid gap-4 sm:grid-cols-2">
        <x-ui.field name="feePercent" :label="__('Platform fee (%)')" wire:model="feePercent" inputmode="decimal" :hint="__('Maximum 50%. Existing contracts keep their agreed fee.')" />
        <x-ui.field name="autoReleaseDays" type="number" :label="__('Auto-release after (days)')" wire:model="autoReleaseDays" />
        <div><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>
    <section class="card space-y-3">
        <h2>{{ __('Feature flags') }}</h2>
        @foreach ($flags as $flag => $on)
            <div class="flex items-center justify-between"><span>{{ Str::headline($flag) }}</span>
                <button class="{{ $on ? 'btn-primary' : 'btn-secondary' }} btn-sm" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" wire:click="toggle('{{ $flag }}')">{{ $on ? __('On') : __('Off') }}</button></div>
        @endforeach
    </section>
</div>
