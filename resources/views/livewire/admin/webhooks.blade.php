<div class="space-y-4">
    <x-layouts.admin-nav />
    <h1>{{ __('Webhook dead letters') }}</h1>
    @forelse ($letters as $letter)
        <div class="card flex flex-wrap items-center justify-between gap-3" wire:key="d{{ $letter->id }}">
            <div class="min-w-0"><p class="font-semibold">{{ $letter->event?->type }} · {{ $letter->event?->event_id }}</p><p class="error break-words">{{ $letter->error }}</p></div>
            <button class="btn-secondary btn-sm" wire:click="replay({{ $letter->id }})">{{ __('Replay') }}</button>
        </div>
    @empty
        <x-ui.empty :title="__('No failed webhooks')" />
    @endforelse
    {{ $letters->links() }}
</div>
