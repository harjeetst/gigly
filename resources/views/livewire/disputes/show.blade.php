<div class="mx-auto max-w-3xl space-y-4">
    <div class="flex items-center justify-between"><h1>{{ __('Dispute #:id', ['id' => $dispute->id]) }}</h1><x-ui.status :status="$dispute->status" /></div>
    <section class="card space-y-2">
        <p class="font-semibold">{{ $dispute->contract->title }} — {{ $dispute->milestone->title }} ({{ $dispute->milestone->money() }})</p>
        <p class="hint">{{ $dispute->contract->client->name }} / {{ $dispute->contract->freelancer->name }}</p>
        <p class="whitespace-pre-line text-sm">{{ $dispute->reason }}</p>
        @foreach ($dispute->files as $file)
            @if ($file->scan_status->value === 'clean')<a class="link block text-sm" href="{{ $file->url() }}">📎 {{ $file->original_name }}</a>@else<span class="hint block">📎 {{ $file->original_name }}</span>@endif
        @endforeach
    </section>

    @if ($dispute->outcome)
        <section class="card">
            <h2>{{ __('Resolution') }}: {{ __(Str::headline($dispute->outcome->value)) }}</h2>
            <p class="hint">{{ __('Freelancer share before fee') }}: {{ \App\Domain\Shared\ValueObjects\Money::of($dispute->freelancer_amount_minor, $dispute->milestone->currency) }}</p>
            <p class="mt-2 text-sm">{{ $dispute->resolution_note }}</p>
        </section>
    @endif

    @foreach ($dispute->comments as $c)
        <div class="card py-3!" wire:key="dc{{ $c->id }}"><p class="text-sm font-semibold">{{ $c->user->name }} <x-ui.time class="hint font-normal" :at="$c->created_at" relative /></p><p class="whitespace-pre-line text-sm">{{ $c->body }}</p></div>
    @endforeach

    @if ($dispute->status->value !== 'resolved')
        <form wire:submit="addComment" class="card space-y-3">
            <x-ui.field name="comment" type="textarea" :label="__('Add a comment')" wire:model="comment" />
            <x-ui.field name="evidence" type="file" multiple :label="__('Evidence')" wire:model="evidence" />
            <button class="btn-secondary">{{ __('Post') }}</button>
        </form>
        @can('resolve', $dispute)
            <form wire:submit="resolve" class="card space-y-3 border-brand-500">
                <h2>{{ __('Mediator decision') }}</h2>
                <x-ui.field name="outcome" type="select" :label="__('Outcome')" wire:model.live="outcome">
                    <option value="release">{{ __('Release to freelancer') }}</option><option value="refund">{{ __('Refund client') }}</option><option value="split">{{ __('Split') }}</option>
                </x-ui.field>
                @if ($outcome === 'split')<x-ui.field name="freelancerAmount" :label="__('Freelancer share (before fee)')" wire:model="freelancerAmount" inputmode="decimal" />@endif
                <x-ui.field name="note" type="textarea" :label="__('Reasoning')" wire:model="note" />
                <button class="btn-primary" wire:confirm="{{ __('Post this decision? Money moves immediately.') }}">{{ __('Resolve') }}</button>
            </form>
        @endcan
    @endif
</div>
