<x-layouts.auth :title="__('Verify your email')">
    <p class="hint mb-4">{{ __('We sent a verification link to your inbox. In local development, open Mailpit.') }}</p>
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button class="btn-primary w-full">{{ __('Resend link') }}</button>
    </form>
    <p class="mt-4 text-sm"><a class="link" href="{{ route('dashboard') }}">{{ __('Continue to dashboard') }}</a></p>
</x-layouts.auth>
