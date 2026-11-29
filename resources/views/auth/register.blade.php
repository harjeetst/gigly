<x-layouts.auth :title="__('Create your account')">
    <form method="POST" action="{{ route('register') }}" class="space-y-4" x-data x-init="$refs.tz.value = Intl.DateTimeFormat().resolvedOptions().timeZone">
        @csrf
        <input type="hidden" name="timezone" x-ref="tz">
        <fieldset>
            <legend class="label">{{ __('I want to') }}</legend>
            <div class="grid grid-cols-2 gap-3">
                @foreach (['client' => __('Hire talent'), 'freelancer' => __('Find work')] as $value => $label)
                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-line p-3 text-sm font-medium has-checked:border-brand-500 has-checked:bg-muted">
                        <input type="checkbox" class="check" name="roles[]" value="{{ $value }}" @checked(in_array($value, old('roles', [request('as', 'client')])))> {{ $label }}
                    </label>
                @endforeach
            </div>
            @error('roles')<p class="error" role="alert">{{ $message }}</p>@enderror
        </fieldset>
        <x-ui.field name="name" :label="__('Full name')" required autocomplete="name" />
        <x-ui.field name="email" type="email" :label="__('Email')" required autocomplete="username" />
        <x-ui.field name="password" type="password" :label="__('Password')" :hint="__('At least 10 characters with letters and numbers.')" required autocomplete="new-password" />
        <x-ui.field name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
        <button class="btn-primary w-full">{{ __('Create account') }}</button>
    </form>
    <p class="mt-4 text-sm"><a class="link" href="{{ route('login') }}">{{ __('Already have an account?') }}</a></p>
</x-layouts.auth>
