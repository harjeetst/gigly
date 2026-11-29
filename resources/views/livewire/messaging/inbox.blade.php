<div class="space-y-4">
    <h1>{{ __('Messages') }}</h1>
    @if ($conversations->isEmpty())
        <x-ui.empty :title="__('No conversations yet')" :text="__('Clients and bidders can message each other from a job.')" />
    @else
        <div class="grid gap-4 md:grid-cols-[18rem_1fr]">
            <ul class="card space-y-1 p-2!">
                @foreach ($conversations as $c)
                    @php $other = $c->client_id === auth()->id() ? $c->freelancer : $c->client; @endphp
                    <li wire:key="cv{{ $c->id }}">
                        <button type="button" wire:click="$set('selected', {{ $c->id }})" class="nav-link block w-full text-left {{ $selected === $c->id ? 'bg-muted' : '' }}">
                            <span class="block font-semibold text-ink">{{ $other->name }}</span>
                            <span class="block truncate text-xs">{{ $c->jobPost->title }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
            @if ($selected)
                <livewire:messaging.chat :conversation-id="$selected" :key="'chat'.$selected" />
            @else
                <x-ui.empty :title="__('Pick a conversation')" />
            @endif
        </div>
    @endif
</div>
