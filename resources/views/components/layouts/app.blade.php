@props(['title' => null])
<x-layouts.base :title="$title">
    <x-layouts.nav />
    <main id="main" class="container-page py-8">
        @auth
            @unless (auth()->user()->hasVerifiedEmail())
                <div class="card mb-6 border-amber-400 text-sm" role="status">
                    {{ __('Please verify your email address to post jobs, bid or move money.') }}
                    <a class="link" href="{{ route('verification.notice') }}">{{ __('Resend link') }}</a>
                </div>
            @endunless
        @endauth
        {{ $slot }}
    </main>
    <footer class="container-page border-t border-line py-8 text-sm text-soft">
        &copy; {{ date('Y') }} {{ config('app.name') }} · {{ __('Payments run in test mode.') }}
    </footer>
</x-layouts.base>
