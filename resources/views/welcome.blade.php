<x-layouts.app>
    <section class="py-14 text-center">
        <h1 class="mx-auto max-w-2xl text-4xl! sm:text-5xl!">{{ __('Great work, paid safely.') }}</h1>
        <p class="mx-auto mt-4 max-w-xl text-soft">{{ __('Post a job, compare bids, and fund milestones into escrow. Money moves only when the work is approved.') }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a class="btn-primary" href="{{ route('register', ['as' => 'client']) }}">{{ __('Hire talent') }}</a>
            <a class="btn-secondary" href="{{ route('register', ['as' => 'freelancer']) }}">{{ __('Find work') }}</a>
        </div>
    </section>
    <section class="grid gap-4 sm:grid-cols-3">
        @foreach ([
            [__('Escrow by milestone'), __('Funds are held before work starts and released on approval.')],
            [__('A ledger you can audit'), __('Every cent is a double-entry record you can export.')],
            [__('Fair resolution'), __('Open a dispute with evidence and an admin mediates.')],
        ] as [$title, $text])
            <div class="card"><h3>{{ $title }}</h3><p class="hint mt-2">{{ $text }}</p></div>
        @endforeach
    </section>
</x-layouts.app>
