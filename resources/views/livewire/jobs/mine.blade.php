<div class="space-y-6">
    <h1>{{ __('My jobs') }}</h1>
    @foreach ([[__('Posted by me'), $posted], [__('Saved'), $saved]] as [$heading, $list])
        <section class="card">
            <h2>{{ $heading }}</h2>
            @forelse ($list as $job)
                <div class="flex items-center justify-between gap-3 border-b border-line py-3 last:border-0">
                    <a class="link truncate" href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a>
                    <div class="flex shrink-0 items-center gap-3"><span class="hint">{{ trans_choice(':count bid|:count bids', $job->bids_count) }}</span><x-ui.status :status="$job->status" /></div>
                </div>
            @empty
                <p class="hint mt-2">{{ __('Nothing here yet.') }}</p>
            @endforelse
        </section>
    @endforeach
    <section class="card">
        <h2>{{ __('Invitations') }}</h2>
        @forelse ($invitations as $invitation)
            @if ($invitation->jobPost)
                <div class="border-b border-line py-3 last:border-0"><a class="link" href="{{ route('jobs.show', $invitation->jobPost) }}">{{ $invitation->jobPost->title }}</a></div>
            @endif
        @empty
            <p class="hint mt-2">{{ __('No invitations yet.') }}</p>
        @endforelse
    </section>
</div>
