<x-layouts.app :title="$user->name">
    <div class="grid gap-6 lg:grid-cols-3">
        <aside class="card h-fit space-y-3">
            <div class="grid size-16 place-items-center rounded-2xl bg-brand-100 text-2xl font-bold text-brand-800" aria-hidden="true">{{ Str::of($user->name)->substr(0, 1) }}</div>
            <h1>{{ $user->name }}</h1>
            <p class="hint">{{ $profile->headline }}</p>
            @if ($user->kyc_status->value === 'verified')<span class="badge-green">✓ {{ __('Identity verified') }}</span>@endif
            <dl class="grid grid-cols-2 gap-3 pt-2 text-sm">
                <div><dt class="text-soft">{{ __('Hourly rate') }}</dt><dd class="font-semibold">{{ $profile->hourly_rate_minor ? \App\Domain\Shared\ValueObjects\Money::of($profile->hourly_rate_minor, $profile->currency) : '—' }}</dd></div>
                <div><dt class="text-soft">{{ __('Rating') }}</dt><dd class="font-semibold">★ {{ number_format($profile->rating_avg, 1) }} ({{ $profile->reviews_count }})</dd></div>
                <div><dt class="text-soft">{{ __('Job success') }}</dt><dd class="font-semibold">{{ $profile->success_score === null ? '—' : $profile->success_score.'%' }}</dd></div>
                <div><dt class="text-soft">{{ __('Availability') }}</dt><dd class="font-semibold">{{ __(Str::headline($profile->availability->value)) }}</dd></div>
            </dl>
        </aside>
        <div class="space-y-6 lg:col-span-2">
            <section class="card"><h2>{{ __('About') }}</h2><p class="mt-2 whitespace-pre-line text-sm">{{ $profile->bio ?: __('No description yet.') }}</p>
                <div class="mt-4 flex flex-wrap gap-2">@foreach ($user->skills as $skill)<span class="badge-gray">{{ $skill->name }}</span>@endforeach</div>
            </section>
            <section class="card"><h2>{{ __('Portfolio') }}</h2>
                @forelse ($user->portfolioItems as $item)
                    <div class="mt-3"><p class="font-medium">{{ $item->title }}</p><p class="hint">{{ $item->description }}</p>
                        @if ($item->url)<a class="link text-sm" href="{{ $item->url }}" rel="noopener nofollow ugc" target="_blank">{{ $item->url }}</a>@endif</div>
                @empty<p class="hint mt-2">{{ __('Nothing here yet.') }}</p>@endforelse
            </section>
            <section class="card"><h2>{{ __('Work history') }}</h2>
                @forelse ($user->workExperiences as $job)
                    <div class="mt-3"><p class="font-medium">{{ $job->title }} · {{ $job->company }}</p><p class="hint">{{ $job->started_on->format('M Y') }} – {{ $job->ended_on?->format('M Y') ?? __('Present') }}</p></div>
                @empty<p class="hint mt-2">{{ __('Nothing here yet.') }}</p>@endforelse
            </section>
            <section class="card"><h2>{{ __('Reviews') }}</h2>
                @forelse ($reviews as $review)
                    <div class="mt-3"><p class="font-medium"><span aria-label="{{ $review->rating }} / 5">{{ str_repeat('★', $review->rating) }}</span> {{ $review->reviewer->name }}</p><p class="hint">{{ $review->comment }}</p></div>
                @empty<p class="hint mt-2">{{ __('No reviews yet.') }}</p>@endforelse
            </section>
        </div>
    </div>
</x-layouts.app>
