<div class="grid gap-6 lg:grid-cols-[1fr_18rem]">
    <div class="min-w-0 space-y-6">
        <article class="card">
            <div class="flex flex-wrap items-center gap-2"><x-ui.status :status="$job->status" /><span class="hint">{{ $job->category->name }}</span></div>
            <h1 class="mt-2">{{ $job->title }}</h1>
            <p class="hint mt-1">{{ __('Posted') }} <x-ui.time :at="$job->published_at" relative /></p>
            <div class="mt-5 whitespace-pre-line text-sm leading-6">{{ $job->description }}</div>
            <div class="mt-5 flex flex-wrap gap-2">@foreach ($job->skills as $s)<span class="badge-gray">{{ $s->name }}</span>@endforeach</div>
            @if ($job->files->isNotEmpty() && auth()->check())
                <h3 class="mt-6">{{ __('Attachments') }}</h3>
                <ul class="mt-2 space-y-1 text-sm">@foreach ($job->files as $file)<li><a class="link" href="{{ $file->url() }}">{{ $file->original_name }}</a></li>@endforeach</ul>
            @endif
        </article>

        @if (class_exists(\App\Livewire\Bidding\Panel::class) && auth()->check())
            <livewire:bidding.panel :job-id="$job->id" />
        @elseif (! auth()->check())
            <x-ui.empty :title="__('Want to bid on this job?')"><a class="btn-primary" href="{{ route('login') }}">{{ __('Log in to bid') }}</a></x-ui.empty>
        @endif
    </div>

    <aside class="space-y-4">
        <div class="card space-y-2 text-sm">
            <p class="text-lg font-semibold">{{ $job->budgetLabel() }}</p>
            <p>{{ __(Str::headline($job->budget_type->value)) }} · {{ __(Str::headline($job->experience_level->value)) }}</p>
            @if ($job->deadline)<p>{{ __('Deadline') }}: {{ $job->deadline->format('M j, Y') }}</p>@endif
            <hr class="border-line">
            <p class="font-medium">{{ $job->client->clientProfile?->company_name ?: $job->client->name }}</p>
            @if ($job->client->clientProfile?->verified_at)<span class="badge-green">✓ {{ __('Verified client') }}</span>@endif
            <p class="hint">★ {{ number_format($job->client->clientProfile->rating_avg ?? 0, 1) }} ({{ $job->client->clientProfile->reviews_count ?? 0 }})</p>
        </div>

        @if ($isOwner)
            <div class="card space-y-2">
                <h3>{{ __('Manage') }}</h3>
                @if ($job->status->isEditable())<a class="btn-secondary w-full" href="{{ route('jobs.edit', $job) }}">{{ __('Edit') }}</a>@endif
                @foreach (['published' => __('Publish'), 'paused' => __('Pause'), 'closed' => __('Close'), 'cancelled' => __('Cancel job')] as $value => $label)
                    @if (in_array(\App\Domain\Jobs\Enums\JobStatus::from($value), $job->status->allowedTransitions(), true))
                        <button class="{{ $value === 'cancelled' ? 'btn-danger' : ($value === 'published' ? 'btn-primary' : 'btn-secondary') }} w-full"
                            wire:click="setStatus('{{ $value }}')" @if ($value === 'cancelled') wire:confirm="{{ __('Cancel this job? Bidders get their connects back.') }}" @endif>{{ $label }}</button>
                    @endif
                @endforeach
            </div>
            @if ($job->status->value === 'published')
                <form class="card space-y-3" wire:submit="invite">
                    <x-ui.field name="inviteEmail" type="email" :label="__('Invite a freelancer by email')" wire:model="inviteEmail" />
                    <button class="btn-secondary w-full">{{ __('Send invitation') }}</button>
                </form>
            @endif
        @endif
    </aside>
</div>
