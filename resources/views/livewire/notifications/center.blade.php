<div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
    <section class="space-y-3">
        <div class="flex items-center justify-between"><h1>{{ __('Notifications') }}</h1><button class="btn-secondary btn-sm" wire:click="markAllRead">{{ __('Mark all read') }}</button></div>
        @forelse ($items as $item)
            <button type="button" wire:click="open('{{ $item->id }}')" wire:key="{{ $item->id }}" class="card flex w-full items-center justify-between gap-3 py-4! text-left hover:border-brand-500">
                <span class="{{ $item->read_at ? 'text-soft' : 'font-semibold' }}">{{ $item->data['title'] ?? '' }}</span>
                <span class="flex shrink-0 items-center gap-2">@unless ($item->read_at)<span class="badge-green">{{ __('New') }}</span>@endunless<x-ui.time class="hint" :at="$item->created_at" relative /></span>
            </button>
        @empty
            <x-ui.empty :title="__('You are all caught up')" />
        @endforelse
        {{ $items->links() }}
    </section>
    <form class="card h-fit" wire:submit="savePreferences">
        <h2 class="mb-3">{{ __('Preferences') }}</h2>
        <table class="table">
            <thead><tr><th>{{ __('Event') }}</th><th>{{ __('In app') }}</th><th>{{ __('Email') }}</th></tr></thead>
            <tbody>
                @foreach ($rows as $key => $label)
                    <tr>
                        <td>{{ __($label) }}</td>
                        <td><input type="checkbox" class="check" wire:model="prefs.{{ $key }}.in_app" aria-label="{{ __($label) }} {{ __('in app') }}"></td>
                        <td><input type="checkbox" class="check" wire:model="prefs.{{ $key }}.email" aria-label="{{ __($label) }} {{ __('email') }}"></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <button class="btn-primary mt-4 w-full">{{ __('Save preferences') }}</button>
    </form>
</div>
