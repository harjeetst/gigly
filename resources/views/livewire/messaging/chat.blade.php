<section class="card flex h-[32rem] flex-col gap-3 p-4!" x-data="chat({{ $conversationId }})">
    <header class="flex items-center justify-between">
        <h2>{{ $otherName }}</h2>
        <span class="text-xs" :class="online > 1 ? 'badge-green' : 'badge-gray'" x-text="online > 1 ? @js(__('Online')) : @js(__('Offline'))"></span>
    </header>
    {{-- Polling is the fallback when websockets are unavailable. --}}
    <div class="flex-1 space-y-3 overflow-y-auto" wire:poll.30s x-ref="log" role="log" aria-live="polite" aria-label="{{ __('Messages') }}">
        @forelse ($messages as $message)
            @php $mine = $message->user_id === auth()->id(); @endphp
            <div class="flex {{ $mine ? 'justify-end' : '' }}" wire:key="msg{{ $message->id }}">
                <div class="max-w-[85%] rounded-2xl px-3 py-2 text-sm {{ $mine ? 'bg-brand-600 text-white' : 'bg-muted' }}">
                    <p class="whitespace-pre-line break-words">{{ $message->body }}</p>
                    @foreach ($message->files as $file)
                        @if ($file->scan_status->value === 'clean')<a class="block underline" href="{{ $file->url() }}">📎 {{ $file->original_name }}</a>
                        @else<span class="block opacity-80">📎 {{ $file->original_name }} ({{ __($file->scan_status->value) }})</span>@endif
                    @endforeach
                    <p class="mt-1 text-[11px] opacity-80"><x-ui.time :at="$message->created_at" relative />@if ($mine) · {{ $message->id <= $otherReadId ? __('Read') : __('Sent') }}@endif</p>
                </div>
            </div>
        @empty
            <p class="hint text-center">{{ __('No messages yet. Say hello.') }}</p>
        @endforelse
    </div>
    <p class="hint h-4 text-xs" x-text="typing ? typing + ' ' + @js(__('is typing…')) : ''" aria-live="polite"></p>
    <form wire:submit="send" class="space-y-2">
        <div class="flex gap-2">
            <label class="sr-only" for="body{{ $conversationId }}">{{ __('Message') }}</label>
            <input id="body{{ $conversationId }}" class="input" wire:model="body" placeholder="{{ __('Write a message…') }}" autocomplete="off" x-on:input="whisper(@js(auth()->user()->name))">
            <button class="btn-primary" wire:loading.attr="disabled" wire:target="send,attachments">{{ __('Send') }}</button>
        </div>
        <input type="file" multiple wire:model="attachments" class="text-xs" aria-label="{{ __('Attach files') }}">
        @error('body')<p class="error">{{ $message }}</p>@enderror
    </form>
</section>
