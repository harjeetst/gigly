<x-layouts.auth :title="__('Reset your password')">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <x-ui.field name="email" type="email" :label="__('Email')" required autofocus />
        <button class="btn-primary w-full">{{ __('Send reset link') }}</button>
    </form>
</x-layouts.auth>
