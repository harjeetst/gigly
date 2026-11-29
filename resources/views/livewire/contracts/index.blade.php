<div class="space-y-4">
    <h1>{{ __('Contracts') }}</h1>
    @forelse ($contracts as $contract)
        <a class="card flex flex-wrap items-center justify-between gap-3 hover:border-brand-500" href="{{ route('contracts.show', $contract) }}" wire:key="c{{ $contract->id }}">
            <div><p class="font-semibold">{{ $contract->title }}</p><p class="hint">{{ $contract->client->name }} → {{ $contract->freelancer->name }}</p></div>
            <div class="flex items-center gap-3"><span class="font-semibold">{{ $contract->money() }}</span><x-ui.status :status="$contract->status" /></div>
        </a>
    @empty
        <x-ui.empty :title="__('No contracts yet')" :text="__('Contracts appear when a bid is accepted.')"><a class="btn-primary" href="{{ route('jobs.index') }}">{{ __('Browse jobs') }}</a></x-ui.empty>
    @endforelse
    {{ $contracts->links() }}
</div>
