<div class="grid gap-6 lg:grid-cols-[17rem_1fr]">
    <aside class="card h-fit space-y-4" aria-label="{{ __('Filters') }}">
        <x-ui.field name="query" type="search" :label="__('Search')" wire:model.live.debounce.400ms="query" :placeholder="__('Laravel, logo, SEO…')" />
        <x-ui.field name="category" type="select" :label="__('Category')" wire:model.live="category">
            <option value="">{{ __('Any') }}</option>
            @foreach ($categories as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
        </x-ui.field>
        <x-ui.field name="skill" type="select" :label="__('Skill')" wire:model.live="skill">
            <option value="">{{ __('Any') }}</option>
            @foreach ($skills as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
        </x-ui.field>
        <x-ui.field name="type" type="select" :label="__('Budget type')" wire:model.live="type">
            <option value="">{{ __('Any') }}</option><option value="fixed">{{ __('Fixed') }}</option><option value="hourly">{{ __('Hourly') }}</option>
        </x-ui.field>
        <div class="grid grid-cols-2 gap-2">
            <x-ui.field name="minBudget" :label="__('Min $')" inputmode="numeric" wire:model.live.debounce.500ms="minBudget" />
            <x-ui.field name="maxBudget" :label="__('Max $')" inputmode="numeric" wire:model.live.debounce.500ms="maxBudget" />
        </div>
        <x-ui.field name="level" type="select" :label="__('Experience')" wire:model.live="level">
            <option value="">{{ __('Any') }}</option><option value="entry">{{ __('Entry') }}</option><option value="intermediate">{{ __('Intermediate') }}</option><option value="expert">{{ __('Expert') }}</option>
        </x-ui.field>
        <x-ui.field name="posted" type="select" :label="__('Posted')" wire:model.live="posted">
            <option value="">{{ __('Any time') }}</option><option value="1">{{ __('Last 24 hours') }}</option><option value="7">{{ __('Last week') }}</option><option value="30">{{ __('Last month') }}</option>
        </x-ui.field>
        <button type="button" class="btn-ghost w-full" wire:click="clear">{{ __('Clear filters') }}</button>
    </aside>

    <section class="min-w-0 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1>{{ __('Find work') }}</h1>
            <div class="flex items-center gap-2">
                @can('create', \App\Domain\Jobs\Models\JobPost::class)<a class="btn-primary" href="{{ route('jobs.create') }}">{{ __('Post a job') }}</a>@endcan
                <label class="sr-only" for="sort">{{ __('Sort by') }}</label>
                <select id="sort" class="input w-auto" wire:model.live="sort">
                    <option value="newest">{{ __('Newest') }}</option>
                    <option value="relevance">{{ __('Most relevant') }}</option>
                    <option value="budget_high">{{ __('Highest budget') }}</option>
                    <option value="budget_low">{{ __('Lowest budget') }}</option>
                </select>
            </div>
        </div>

        <div wire:loading.delay class="w-full"><x-ui.skeleton :rows="3" /></div>

        <div wire:loading.delay.remove class="space-y-4">
            @forelse ($jobs as $job)
                <article class="card" wire:key="job-{{ $job->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2><a class="hover:underline" href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a></h2>
                            <p class="hint mt-1">{{ $job->category->name }} · {{ __(Str::headline($job->experience_level->value)) }} · <x-ui.time :at="$job->published_at" relative /> · {{ trans_choice(':count bid|:count bids', $job->bids_count) }}</p>
                        </div>
                        @auth
                            <button type="button" class="btn-ghost btn-sm" wire:click="toggleSave({{ $job->id }})" aria-pressed="{{ in_array($job->id, $saved) ? 'true' : 'false' }}"
                                x-data="{ on: {{ in_array($job->id, $saved) ? 'true' : 'false' }} }" x-on:click="on = !on" x-text="on ? '★ {{ __('Saved') }}' : '☆ {{ __('Save') }}'"></button>
                        @endauth
                    </div>
                    <p class="mt-3 line-clamp-2 text-sm">{{ Str::limit($job->description, 220) }}</p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="badge-green">{{ $job->budgetLabel() }}</span>
                        @foreach ($job->skills as $s)<span class="badge-gray">{{ $s->name }}</span>@endforeach
                    </div>
                </article>
            @empty
                <x-ui.empty :title="__('No jobs match those filters')" :text="__('Try removing a filter or searching for something broader.')">
                    <button class="btn-secondary" wire:click="clear">{{ __('Clear filters') }}</button>
                </x-ui.empty>
            @endforelse
        </div>

        <div class="flex justify-between">
            @if ($cursor)<button class="btn-secondary" wire:click="$set('cursor', '')">{{ __('First page') }}</button>@else<span></span>@endif
            @if ($nextCursor)<button class="btn-secondary" wire:click="$set('cursor', '{{ $nextCursor }}')">{{ __('Next page') }} →</button>@endif
        </div>
    </section>
</div>
