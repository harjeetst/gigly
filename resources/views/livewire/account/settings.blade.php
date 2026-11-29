<div class="mx-auto max-w-3xl space-y-6">
    <h1>{{ __('Settings') }}</h1>

    <form wire:submit="saveAccount" class="card grid gap-4 sm:grid-cols-2">
        <h2 class="sm:col-span-2">{{ __('Account') }}</h2>
        <x-ui.field name="name" :label="__('Name')" wire:model="name" />
        <x-ui.field name="timezone" type="select" :label="__('Time zone')" wire:model="timezone">
            @foreach (timezone_identifiers_list() as $zone)<option value="{{ $zone }}">{{ $zone }}</option>@endforeach
        </x-ui.field>
        <div class="sm:col-span-2"><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>

    <form wire:submit="changePassword" class="card space-y-4">
        <h2>{{ __('Password') }}</h2>
        <x-ui.field name="currentPassword" type="password" :label="__('Current password')" wire:model="currentPassword" />
        <x-ui.field name="newPassword" type="password" :label="__('New password')" wire:model="newPassword" />
        <x-ui.field name="newPassword_confirmation" type="password" :label="__('Confirm new password')" wire:model="newPassword_confirmation" />
        <button class="btn-primary">{{ __('Change password') }}</button>
    </form>

    <section class="card space-y-4">
        <div class="flex items-center justify-between">
            <h2>{{ __('Two-factor authentication') }}</h2>
            <span class="{{ $user->hasTwoFactorEnabled() ? 'badge-green' : 'badge-gray' }}">{{ $user->hasTwoFactorEnabled() ? __('On') : __('Off') }}</span>
        </div>
        @if ($qr)
            <p class="hint">{{ __('Scan with an authenticator app, then enter the 6-digit code.') }}</p>
            <div class="inline-block rounded-xl bg-white p-3" role="img" aria-label="{{ __('QR code') }}">{!! $qr !!}</div>
            <p class="hint">{{ __('Manual key') }}: <code>{{ $user->two_factor_secret }}</code></p>
            @if ($showRecoveryCodes)
                <div class="rounded-xl bg-muted p-3 font-mono text-sm">
                    <p class="mb-2 font-sans">{{ __('Store these recovery codes somewhere safe:') }}</p>
                    @foreach ($user->two_factor_recovery_codes ?? [] as $recovery)<div>{{ $recovery }}</div>@endforeach
                </div>
            @endif
            <form wire:submit="confirmTwoFactor" class="flex items-end gap-3">
                <x-ui.field name="code" :label="__('Code')" wire:model="code" inputmode="numeric" autocomplete="one-time-code" />
                <button class="btn-primary">{{ __('Confirm') }}</button>
            </form>
        @else
            <x-ui.field name="twoFactorPassword" type="password" :label="__('Confirm your password')" wire:model="twoFactorPassword" />
            @if ($user->hasTwoFactorEnabled())
                <button class="btn-danger" wire:click="disableTwoFactor">{{ __('Turn off') }}</button>
            @else
                <button class="btn-primary" wire:click="enableTwoFactor">{{ __('Turn on') }}</button>
            @endif
        @endif
    </section>

    <section class="card space-y-4">
        <div class="flex items-center justify-between">
            <h2>{{ __('Identity verification') }}</h2>
            <x-ui.status :status="$user->kyc_status" />
        </div>
        @if ($canSubmitKyc)
            <form wire:submit="submitKyc" class="grid gap-4 sm:grid-cols-2">
                <x-ui.field name="documentType" type="select" :label="__('Document')" wire:model="documentType">
                    <option value="passport">{{ __('Passport') }}</option>
                    <option value="national_id">{{ __('National ID') }}</option>
                    <option value="driving_licence">{{ __('Driving licence') }}</option>
                </x-ui.field>
                <x-ui.field name="documentNumber" :label="__('Document number')" wire:model="documentNumber" :hint="__('Stored encrypted.')" />
                <div><button class="btn-primary">{{ __('Submit') }}</button></div>
            </form>
        @endif
    </section>
</div>
