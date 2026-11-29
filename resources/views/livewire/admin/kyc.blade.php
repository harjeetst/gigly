<div class="space-y-4">
    <x-layouts.admin-nav />
    <h1>{{ __('Identity review') }}</h1>
    @forelse ($pending as $v)
        <div class="card flex flex-wrap items-center justify-between gap-3" wire:key="k{{ $v->id }}">
            <div><p class="font-semibold">{{ $v->user?->name }}</p><p class="hint">{{ __(Str::headline($v->document_type)) }} · •••• {{ Str::substr($v->document_number, -4) }} · {{ $v->reference }}</p></div>
            <div class="flex gap-2"><button class="btn-primary btn-sm" wire:click="decide({{ $v->id }}, true)">{{ __('Approve') }}</button><button class="btn-secondary btn-sm" wire:click="decide({{ $v->id }}, false)">{{ __('Reject') }}</button></div>
        </div>
    @empty
        <x-ui.empty :title="__('Nothing waiting for review')" />
    @endforelse
    {{ $pending->links() }}
</div>
