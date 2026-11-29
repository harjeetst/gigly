<div class="space-y-4">
    @if ($isOwner)
        <h2>{{ __('Proposals') }} ({{ $bids->count() }})</h2>
        @forelse ($bids as $bid)
            <article class="card" wire:key="bid-{{ $bid->id }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <a class="link" href="{{ route('freelancers.show', $bid->freelancer) }}">{{ $bid->freelancer->name }}</a>
                        <p class="hint">★ {{ number_format($bid->freelancer->freelancerProfile->rating_avg ?? 0, 1) }} · {{ $bid->freelancer->freelancerProfile?->headline }}</p>
                    </div>
                    <div class="text-right"><p class="font-semibold">{{ $bid->money() }}</p><p class="hint">{{ trans_choice(':count day|:count days', $bid->delivery_days) }}</p></div>
                </div>
                <p class="mt-3 whitespace-pre-line text-sm">{{ $bid->cover_letter }}</p>
                @if ($bid->milestones)
                    <ol class="mt-3 list-decimal pl-5 text-sm">@foreach ($bid->milestones as $m)<li>{{ $m['title'] }} — {{ \App\Domain\Shared\ValueObjects\Money::of($m['amount_minor'], $bid->currency) }}</li>@endforeach</ol>
                @endif
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <x-ui.status :status="$bid->status" />
                    @if ($bid->status->isOpen() && $job->status->value === 'published')
                        <span class="grow"></span>
                        <form method="POST" action="{{ route('messages.start', [$job, $bid->freelancer]) }}">@csrf<button class="btn-ghost btn-sm">{{ __('Message') }}</button></form>
                        @if ($bid->status->value === 'submitted')<button class="btn-secondary btn-sm" wire:click="shortlist({{ $bid->id }})">{{ __('Shortlist') }}</button>@endif
                        <button class="btn-ghost btn-sm" wire:click="reject({{ $bid->id }})">{{ __('Reject') }}</button>
                        <button class="btn-primary btn-sm" wire:click="accept({{ $bid->id }})" wire:loading.attr="disabled" wire:confirm="{{ __('Accept this bid and create a contract?') }}">{{ __('Accept') }}</button>
                    @endif
                </div>
            </article>
        @empty
            <x-ui.empty :title="__('No proposals yet')" :text="__('Invite freelancers to get things moving.')" />
        @endforelse
    @elseif (auth()->user()->isFreelancer())
        @if ($mine && ! $editing)
            <div class="card space-y-3">
                <div class="flex items-center justify-between"><h2>{{ __('Your bid') }}</h2><x-ui.status :status="$mine->status" /></div>
                <p class="font-semibold">{{ $mine->money() }} · {{ trans_choice(':count day|:count days', $mine->delivery_days) }}</p>
                <p class="whitespace-pre-line text-sm">{{ $mine->cover_letter }}</p>
                <form method="POST" action="{{ route('messages.start', [$job, auth()->user()]) }}">@csrf<button class="btn-ghost btn-sm">{{ __('Message the client') }}</button></form>
                @if ($mine->status->isOpen())
                    <div class="flex gap-2">
                        @if ($mine->status->value === 'submitted')<button class="btn-secondary" wire:click="edit">{{ __('Edit bid') }}</button>@endif
                        <button class="btn-ghost" wire:click="withdraw" wire:confirm="{{ __('Withdraw your bid? Connects are not returned.') }}">{{ __('Withdraw') }}</button>
                    </div>
                @endif
            </div>
        @elseif ($job->status->value === 'published')
            <form class="card grid gap-4 sm:grid-cols-2" wire:submit="submit">
                <div class="flex items-center justify-between sm:col-span-2">
                    <h2>{{ $editing ? __('Edit your bid') : __('Submit a bid') }}</h2>
                    <span class="hint">{{ __(':have connects · costs :cost', ['have' => $connects ?? 0, 'cost' => config('gigly.connects.per_bid')]) }}</span>
                </div>
                <x-ui.field name="amount" :label="__('Total (:currency)', ['currency' => $job->currency])" inputmode="decimal" wire:model="amount" />
                <x-ui.field name="delivery_days" type="number" min="1" :label="__('Delivery (days)')" wire:model="delivery_days" />
                <x-ui.field class="sm:col-span-2" name="cover_letter" type="textarea" :label="__('Cover letter')" wire:model="cover_letter" />
                @if ($proposals)
                    <fieldset class="space-y-2 sm:col-span-2">
                        <legend class="label">{{ __('Milestones (optional)') }}</legend>
                        @foreach ($milestones as $i => $m)
                            <div class="flex gap-2" wire:key="m{{ $i }}">
                                <input class="input" aria-label="{{ __('Milestone title') }}" placeholder="{{ __('Title') }}" wire:model="milestones.{{ $i }}.title">
                                <input class="input w-32!" aria-label="{{ __('Milestone amount') }}" placeholder="{{ __('Amount') }}" wire:model="milestones.{{ $i }}.amount">
                                <button type="button" class="btn-ghost" wire:click="removeMilestone({{ $i }})" aria-label="{{ __('Remove milestone') }}">✕</button>
                            </div>
                        @endforeach
                        @error('milestones')<p class="error" role="alert">{{ $message }}</p>@enderror
                        <button type="button" class="btn-ghost btn-sm" wire:click="addMilestone">+ {{ __('Add milestone') }}</button>
                    </fieldset>
                @endif
                <div class="sm:col-span-2"><button class="btn-primary" wire:loading.attr="disabled">{{ $editing ? __('Save changes') : __('Send bid') }}</button></div>
            </form>
        @else
            <x-ui.empty :title="__('This job is closed to new bids')" />
        @endif
    @endif
</div>
