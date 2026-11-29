<div class="space-y-4">
    <x-layouts.admin-nav />
    <h1>{{ __('Disputes') }}</h1>
    @forelse ($disputes as $d)
        <a class="card flex items-center justify-between gap-3" href="{{ route('disputes.show', $d) }}">
            <div><p class="font-semibold">#{{ $d->id }} {{ $d->contract->title }}</p><p class="hint">{{ $d->milestone->title }} · {{ $d->milestone->money() }}</p></div><x-ui.status :status="$d->status" />
        </a>
    @empty
        <x-ui.empty :title="__('No disputes')" />
    @endforelse
    {{ $disputes->links() }}
</div>
