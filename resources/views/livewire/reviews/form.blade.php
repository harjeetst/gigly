<section class="card space-y-3">
    <h2>{{ __('Reviews') }}</h2>
    @if ($theirs)
        <div class="rounded-xl bg-muted p-3 text-sm"><p class="font-semibold">{{ $theirs->reviewer->name }} · {{ str_repeat('★', $theirs->rating) }}</p><p>{{ $theirs->comment }}</p></div>
    @endif
    @if ($mine)
        <p class="text-sm">{{ __('Your rating') }}: {{ str_repeat('★', $mine->rating) }}</p>
        @unless ($mine->published_at)<p class="hint">{{ __('Hidden until the other side reviews or the window closes.') }}</p>@endunless
    @elseif ($blocked)
        <p class="hint">{{ $blocked }}</p>
    @else
        <form wire:submit="save" class="space-y-3">
            <x-ui.field name="rating" type="select" :label="__('Rating')" wire:model="rating">
                @for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} ★</option>@endfor
            </x-ui.field>
            <x-ui.field name="comment" type="textarea" :label="__('Comment')" wire:model="comment" />
            <button class="btn-primary">{{ __('Submit review') }}</button>
        </form>
    @endif
</section>
