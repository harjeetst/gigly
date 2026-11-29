<x-layouts.auth :title="__('Two-factor authentication')">
    <form method="POST" action="{{ route('two-factor.challenge') }}" class="space-y-4">
        @csrf
        <x-ui.field name="code" :label="__('Authentication or recovery code')" required autofocus autocomplete="one-time-code" />
        <button class="btn-primary w-full">{{ __('Verify') }}</button>
    </form>
</x-layouts.auth>
