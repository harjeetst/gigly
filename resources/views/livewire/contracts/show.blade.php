<div class="space-y-6">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1>{{ $contract->title }}</h1>
            <p class="hint">{{ __('Client') }}: {{ $contract->client->name }} · {{ __('Freelancer') }}: {{ $contract->freelancer->name }} · {{ __('Fee') }}: {{ $contract->fee_bps / 100 }}%</p>
        </div>
        <div class="flex items-center gap-3"><span class="text-xl font-semibold">{{ $contract->money() }}</span><x-ui.status :status="$contract->status" /></div>
    </header>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="min-w-0 space-y-4">
            @foreach ($contract->milestones as $milestone)
                <section class="card space-y-3" wire:key="ms{{ $milestone->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2>{{ $milestone->position }}. {{ $milestone->title }}</h2>
                        <div class="flex items-center gap-3"><span class="font-semibold">{{ $milestone->money() }}</span><x-ui.status :status="$milestone->status" /></div>
                    </div>
                    @if ($milestone->status->value === 'submitted' && $milestone->auto_release_at)
                        <p class="hint">{{ __('Releases automatically') }} <x-ui.time :at="$milestone->auto_release_at" relative /> {{ __('unless reviewed.') }}</p>
                    @endif

                    @foreach ($milestone->submissions as $submission)
                        <div class="rounded-xl bg-muted p-3 text-sm">
                            <p class="whitespace-pre-line">{{ $submission->note }}</p>
                            @foreach ($submission->files as $file)
                                @if ($file->scan_status->value === 'clean')
                                    <a class="link block" href="{{ $file->url() }}">📎 {{ $file->original_name }}</a>
                                @else
                                    <span class="hint block">📎 {{ $file->original_name }} ({{ $file->scan_status->value === 'pending' ? __('scanning') : __('blocked') }})</span>
                                @endif
                            @endforeach
                            @if ($submission->revision_note)<p class="mt-2 border-l-2 border-amber-500 pl-2">{{ $submission->revision_note }}</p>@endif
                            <p class="hint mt-1"><x-ui.time :at="$submission->created_at" relative /></p>
                        </div>
                    @endforeach

                    @unless ($contract->status->isFinished())
                        @if ($isClient && $milestone->status->value === 'pending')
                            <button class="btn-primary" wire:click="fund({{ $milestone->id }})" wire:loading.attr="disabled">{{ __('Fund into escrow') }}</button>
                        @endif
                        @if ($isFreelancer && in_array($milestone->status->value, ['funded', 'revision_requested']))
                            <form class="space-y-3" wire:submit="submitWork({{ $milestone->id }})">
                                <x-ui.field name="notes.{{ $milestone->id }}" type="textarea" :label="__('Delivery note')" wire:model="notes.{{ $milestone->id }}" />
                                <x-ui.field name="deliverables" type="file" multiple :label="__('Files')" wire:model="deliverables" />
                                <button class="btn-primary" wire:loading.attr="disabled">{{ __('Submit work') }}</button>
                            </form>
                        @endif
                        @if ($isClient && $milestone->status->value === 'submitted')
                            <x-ui.field name="notes.{{ $milestone->id }}" type="textarea" :label="__('Revision notes (only if asking for changes)')" wire:model="notes.{{ $milestone->id }}" />
                            <div class="flex flex-wrap gap-2">
                                <button class="btn-primary" wire:click="approve({{ $milestone->id }})" wire:loading.attr="disabled" wire:confirm="{{ __('Release the payment? This cannot be undone.') }}">{{ __('Approve and release') }}</button>
                                <button class="btn-secondary" wire:click="requestRevision({{ $milestone->id }})">{{ __('Request revision') }}</button>
                            </div>
                        @endif
                        @if (($isClient || $isFreelancer) && in_array($milestone->status->value, ['funded', 'submitted', 'revision_requested']) && Route::has('disputes.create'))
                            <a class="btn-ghost btn-sm" href="{{ route('disputes.create', $milestone) }}">{{ __('Open a dispute') }}</a>
                        @endif
                        @if ($milestone->status->value === 'disputed' && Route::has('disputes.show'))
                            <a class="link text-sm" href="{{ route('disputes.for-milestone', $milestone) }}">{{ __('View dispute') }}</a>
                        @endif
                    @endunless
                </section>
            @endforeach

            @if ($isClient && ! $contract->status->isFinished())
                <form class="card grid gap-3 sm:grid-cols-[1fr_10rem_auto] sm:items-end" wire:submit="addMilestone">
                    <x-ui.field name="newTitle" :label="__('New milestone')" wire:model="newTitle" />
                    <x-ui.field name="newAmount" :label="__('Amount')" inputmode="decimal" wire:model="newAmount" />
                    <button class="btn-secondary">{{ __('Add') }}</button>
                </form>
            @endif
            @if (($isClient || $isFreelancer) && ! $contract->status->isFinished())
                <button class="btn-ghost" wire:click="cancel" wire:confirm="{{ __('Cancel this contract?') }}">{{ __('Cancel contract') }}</button>
            @endif
        </div>

        <aside class="space-y-4">
            @if (class_exists(\App\Livewire\Reviews\Form::class) && $contract->status->value === 'completed')
                <livewire:reviews.form :contract-id="$contract->id" />
            @endif
            @if (class_exists(\App\Livewire\Messaging\Chat::class) && ($isClient || $isFreelancer))
                <livewire:messaging.chat :contract-id="$contract->id" />
            @endif
        </aside>
    </div>
</div>
