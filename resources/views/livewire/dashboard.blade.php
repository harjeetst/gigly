<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1>{{ __('Welcome back, :name', ['name' => Str::of($user->name)->before(' ')]) }}</h1>
        <div class="flex gap-2">
            @if ($user->isClient())<a class="btn-primary" href="{{ route('jobs.create') }}">{{ __('Post a job') }}</a>@endif
            @if ($user->isFreelancer())<a class="btn-secondary" href="{{ route('jobs.index') }}">{{ __('Find work') }}</a>@endif
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat :label="__('Available')" :value="$balances['available'] ?? $zero" />
        <x-ui.stat :label="__('Active contracts')" :value="$activeCount" />
        @if ($user->isClient())<x-ui.stat :label="__('In escrow')" :value="$balances['escrow'] ?? $zero" />@endif
        @if ($user->isFreelancer())
            <x-ui.stat :label="__('Open bids')" :value="$openBids" :hint="__(':n connects left', ['n' => $user->freelancerProfile?->connects_balance ?? 0])" />
            <x-ui.stat :label="__('Job success')" :value="$user->freelancerProfile?->success_score === null ? '—' : $user->freelancerProfile->success_score.'%'" :hint="'★ '.number_format($user->freelancerProfile->rating_avg ?? 0, 1)" />
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        @if ($awaitingReview->isNotEmpty())
            <section class="card lg:col-span-2">
                <h2>{{ __('Waiting for your review') }}</h2>
                @foreach ($awaitingReview as $m)
                    <a class="flex justify-between gap-3 border-b border-line py-3 last:border-0 hover:underline" href="{{ route('contracts.show', $m->contract) }}">
                        <span class="truncate">{{ $m->contract->title }} — {{ $m->title }}</span><span class="shrink-0 font-semibold">{{ $m->money() }}</span>
                    </a>
                @endforeach
            </section>
        @endif

        <section class="card">
            <h2>{{ __('Active contracts') }}</h2>
            @forelse ($contracts as $c)
                <a class="flex items-center justify-between gap-3 border-b border-line py-3 last:border-0 hover:underline" href="{{ route('contracts.show', $c) }}"><span class="truncate">{{ $c->title }}</span><x-ui.status :status="$c->status" /></a>
            @empty
                <p class="hint mt-3">{{ __('No active contracts.') }}</p>
            @endforelse
        </section>

        @if ($user->isClient())
            <section class="card">
                <h2>{{ __('Your jobs') }}</h2>
                @forelse ($jobs as $job)
                    <a class="flex items-center justify-between gap-3 border-b border-line py-3 last:border-0 hover:underline" href="{{ route('jobs.show', $job) }}">
                        <span class="truncate">{{ $job->title }}</span><span class="flex shrink-0 gap-2"><span class="hint">{{ trans_choice(':count bid|:count bids', $job->bids_count) }}</span><x-ui.status :status="$job->status" /></span></a>
                @empty
                    <x-ui.empty class="mt-3" :title="__('Post your first job')"><a class="btn-primary" href="{{ route('jobs.create') }}">{{ __('Post a job') }}</a></x-ui.empty>
                @endforelse
            </section>
        @endif

        @if ($user->isFreelancer())
            <section class="card">
                <h2>{{ __('Recent bids') }}</h2>
                @forelse ($bids as $bid)
                    <a class="flex items-center justify-between gap-3 border-b border-line py-3 last:border-0 hover:underline" href="{{ route('jobs.show', $bid->jobPost) }}"><span class="truncate">{{ $bid->jobPost->title }}</span><span class="flex shrink-0 items-center gap-2">{{ $bid->money() }} <x-ui.status :status="$bid->status" /></span></a>
                @empty
                    <p class="hint mt-3">{{ __('You have not bid yet.') }}</p>
                @endforelse
            </section>
            @if ($invitations->isNotEmpty())
                <section class="card"><h2>{{ __('Invitations') }}</h2>
                    @foreach ($invitations as $i)
                        @if ($i->jobPost)<a class="link block py-2" href="{{ route('jobs.show', $i->jobPost) }}">{{ $i->jobPost->title }}</a>@endif
                    @endforeach
                </section>
            @endif
        @endif
    </div>
</div>
