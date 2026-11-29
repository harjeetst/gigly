<x-layouts.app>
    <section class="py-14 text-center">
        <p class="badge-green mx-auto mb-4">{{ __('Escrow-protected freelance marketplace') }}</p>
        <h1 class="mx-auto max-w-2xl text-4xl! sm:text-5xl!">{{ __('Great work, paid safely.') }}</h1>
        <p class="mx-auto mt-4 max-w-xl text-soft">{{ __('Post a job, compare bids, and fund milestones into escrow. Money moves only when the work is approved.') }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            @guest
                <a class="btn-primary" href="{{ route('register', ['as' => 'client']) }}">{{ __('Hire talent') }}</a>
                <a class="btn-secondary" href="{{ route('register', ['as' => 'freelancer']) }}">{{ __('Find work') }}</a>
            @else
                <a class="btn-primary" href="{{ route('dashboard') }}">{{ __('Go to dashboard') }}</a>
            @endguest
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-3" aria-label="{{ __('Marketplace figures') }}">
        <x-ui.stat :label="__('Open jobs')" :value="number_format($stats['openJobs'])" />
        <x-ui.stat :label="__('Freelancers')" :value="number_format($stats['freelancers'])" />
        <x-ui.stat :label="__('Released to freelancers')" :value="$paidOut" />
    </section>

    <section class="mt-10 grid gap-4 sm:grid-cols-3">
        @foreach ([
            [__('Escrow by milestone'), __('Funds are held before work starts and released on approval.')],
            [__('A ledger you can audit'), __('Every cent is a double-entry record you can export.')],
            [__('Fair resolution'), __('Open a dispute with evidence and an admin mediates.')],
        ] as [$title, $text])
            <div class="card"><h3>{{ $title }}</h3><p class="hint mt-2">{{ $text }}</p></div>
        @endforeach
    </section>

    @if ($stats['latest'])
        <section class="mt-12">
            <div class="mb-4 flex items-center justify-between"><h2>{{ __('Latest jobs') }}</h2><a class="link text-sm" href="{{ route('jobs.index') }}">{{ __('Browse all') }} →</a></div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($stats['latest'] as $job)
                    <a class="card hover:border-brand-500" href="{{ route('jobs.show', $job['slug']) }}"><h3>{{ $job['title'] }}</h3><p class="mt-3"><span class="badge-green">{{ $job['budget'] }}</span></p></a>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
