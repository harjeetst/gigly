<x-layouts.auth :title="__('Log in')">
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-ui.field name="email" type="email" :label="__('Email')" required autofocus autocomplete="username" />
        <x-ui.field name="password" type="password" :label="__('Password')" required autocomplete="current-password" />
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="remember" value="1"> {{ __('Remember me') }}</label>
        <button class="btn-primary w-full">{{ __('Log in') }}</button>
    </form>
    <p class="mt-4 flex justify-between text-sm">
        <a class="link" href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
        <a class="link" href="{{ route('register') }}">{{ __('Create account') }}</a>
    </p>
</x-layouts.auth>
