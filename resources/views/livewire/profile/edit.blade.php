<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1>{{ __('Profile') }}</h1>
        <div class="flex gap-2">
            @if ($user->isFreelancer())
                <a class="btn-secondary" href="{{ route('freelancers.show', $user) }}">{{ __('View public profile') }}</a>
            @else
                <button class="btn-secondary" wire:click="becomeA('freelancer')">{{ __('Start freelancing') }}</button>
            @endif
            @unless ($user->isClient())
                <button class="btn-secondary" wire:click="becomeA('client')">{{ __('Start hiring') }}</button>
            @endunless
        </div>
    </div>

    @if ($user->isFreelancer())
        <form wire:submit="saveFreelancer" class="card grid gap-4 sm:grid-cols-2">
            <h2 class="sm:col-span-2">{{ __('Freelancer') }}</h2>
            <x-ui.field class="sm:col-span-2" name="freelancer.headline" :label="__('Headline')" wire:model="freelancer.headline" />
            <x-ui.field class="sm:col-span-2" name="freelancer.bio" type="textarea" :label="__('About you')" wire:model="freelancer.bio" />
            <x-ui.field name="freelancer.hourly_rate" :label="__('Hourly rate (USD)')" inputmode="decimal" wire:model="freelancer.hourly_rate" />
            <x-ui.field name="freelancer.availability" type="select" :label="__('Availability')" wire:model="freelancer.availability">
                <option value="available">{{ __('Available') }}</option>
                <option value="part_time">{{ __('Part time') }}</option>
                <option value="unavailable">{{ __('Unavailable') }}</option>
            </x-ui.field>
            <x-ui.field name="freelancer.country" :label="__('Country')" wire:model="freelancer.country" />
            <fieldset class="sm:col-span-2">
                <legend class="label">{{ __('Skills') }}</legend>
                <div class="flex max-h-48 flex-wrap gap-2 overflow-y-auto">
                    @foreach ($skills as $id => $name)
                        <label class="badge-gray cursor-pointer gap-1.5 has-checked:bg-brand-100 has-checked:text-brand-900">
                            <input type="checkbox" class="check" value="{{ $id }}" wire:model="skillIds"> {{ $name }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="sm:col-span-2"><button class="btn-primary" wire:loading.attr="disabled">{{ __('Save') }}</button></div>
        </form>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="card space-y-4">
                <h2>{{ __('Portfolio') }}</h2>
                @forelse ($user->portfolioItems as $item)
                    <div class="flex items-start justify-between gap-3 border-b border-line pb-3" wire:key="p{{ $item->id }}">
                        <div><p class="font-medium">{{ $item->title }}</p><p class="hint">{{ $item->url }}</p></div>
                        <button class="btn-ghost btn-sm" wire:click="removePortfolio({{ $item->id }})">{{ __('Remove') }}</button>
                    </div>
                @empty
                    <p class="hint">{{ __('Show your best work to win more bids.') }}</p>
                @endforelse
                <form wire:submit="addPortfolio" class="space-y-3">
                    <x-ui.field name="portfolio.title" :label="__('Title')" wire:model="portfolio.title" />
                    <x-ui.field name="portfolio.url" :label="__('Link')" wire:model="portfolio.url" />
                    <button class="btn-secondary">{{ __('Add item') }}</button>
                </form>
            </section>
            <section class="card space-y-4">
                <h2>{{ __('Work history') }}</h2>
                @forelse ($user->workExperiences as $job)
                    <div class="flex items-start justify-between gap-3 border-b border-line pb-3" wire:key="w{{ $job->id }}">
                        <div><p class="font-medium">{{ $job->title }} · {{ $job->company }}</p><p class="hint">{{ $job->started_on->format('M Y') }} – {{ $job->ended_on?->format('M Y') ?? __('Present') }}</p></div>
                        <button class="btn-ghost btn-sm" wire:click="removeWork({{ $job->id }})">{{ __('Remove') }}</button>
                    </div>
                @empty
                    <p class="hint">{{ __('No work history yet.') }}</p>
                @endforelse
                <form wire:submit="addWork" class="grid gap-3 sm:grid-cols-2">
                    <x-ui.field name="work.title" :label="__('Role')" wire:model="work.title" />
                    <x-ui.field name="work.company" :label="__('Company')" wire:model="work.company" />
                    <x-ui.field name="work.started_on" type="date" :label="__('Started')" wire:model="work.started_on" />
                    <x-ui.field name="work.ended_on" type="date" :label="__('Ended')" wire:model="work.ended_on" />
                    <div><button class="btn-secondary">{{ __('Add role') }}</button></div>
                </form>
            </section>
        </div>
    @endif

    @if ($user->isClient())
        <form wire:submit="saveClient" class="card grid gap-4 sm:grid-cols-2">
            <h2 class="sm:col-span-2">{{ __('Client') }}</h2>
            <x-ui.field name="client.company_name" :label="__('Company')" wire:model="client.company_name" />
            <x-ui.field name="client.website" :label="__('Website')" wire:model="client.website" />
            <x-ui.field class="sm:col-span-2" name="client.about" type="textarea" :label="__('About')" wire:model="client.about" />
            <x-ui.field name="client.country" :label="__('Country')" wire:model="client.country" />
            <div class="sm:col-span-2"><button class="btn-primary">{{ __('Save') }}</button></div>
        </form>
    @endif
</div>
