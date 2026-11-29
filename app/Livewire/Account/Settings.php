<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Domain\Identity\Actions\SubmitKyc;
use App\Domain\Identity\Enums\KycStatus;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Shared\Services\Audit;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Settings extends Component
{
    use Toasts;

    public string $name = '';

    public string $timezone = 'UTC';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public string $twoFactorPassword = '';

    public string $code = '';

    public bool $showRecoveryCodes = false;

    public string $documentType = 'passport';

    public string $documentNumber = '';

    public function mount(): void
    {
        $this->name = $this->currentUser()->name;
        $this->timezone = $this->currentUser()->timezone;
    }

    public function saveAccount(): void
    {
        $this->currentUser()->update($this->validate([
            'name' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'timezone:all'],
        ]));
        $this->toast(__('Account saved.'));
    }

    public function changePassword(): void
    {
        $this->validate([
            'currentPassword' => ['required', 'current_password'],
            'newPassword' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $this->currentUser();
        $user->forceFill(['password' => $this->newPassword])->save();
        // Other sessions end through AuthenticateSession; API tokens are revoked here.
        $user->tokens()->delete();
        Auth::guard('web')->login($user);
        Audit::log('auth.password_changed', $user);
        $this->reset('currentPassword', 'newPassword', 'newPassword_confirmation');
        $this->toast(__('Password changed.'));
    }

    public function enableTwoFactor(TwoFactor $twoFactor): void
    {
        $this->confirmPassword();
        $twoFactor->begin($this->currentUser());
        $this->showRecoveryCodes = true;
    }

    public function confirmTwoFactor(TwoFactor $twoFactor): void
    {
        if (! $twoFactor->confirm($this->currentUser(), $this->code)) {
            throw ValidationException::withMessages(['code' => __('The code is not valid.')]);
        }

        $this->reset('code');
        $this->toast(__('Two-factor authentication is on.'));
    }

    public function disableTwoFactor(TwoFactor $twoFactor): void
    {
        $this->confirmPassword();
        $twoFactor->disable($this->currentUser());
        $this->showRecoveryCodes = false;
        $this->toast(__('Two-factor authentication is off.'));
    }

    public function submitKyc(SubmitKyc $submit): void
    {
        $this->validate([
            'documentType' => ['required', 'in:passport,national_id,driving_licence'],
            'documentNumber' => ['required', 'string', 'min:4', 'max:40'],
        ]);

        $submit->handle($this->currentUser(), $this->documentType, $this->documentNumber);
        $this->reset('documentNumber');
        $this->toast(__('Verification submitted for review.'));
    }

    public function render(TwoFactor $twoFactor): View
    {
        $user = $this->currentUser()->refresh();
        $pending = $user->two_factor_secret !== null && ! $user->hasTwoFactorEnabled();

        return view('livewire.account.settings', [
            'user' => $user,
            'qr' => $pending ? $twoFactor->qrCodeSvg($user) : null,
            'canSubmitKyc' => in_array($user->kyc_status, [KycStatus::NotStarted, KycStatus::Rejected], true),
        ])->title(__('Settings'));
    }

    private function confirmPassword(): void
    {
        if (! Hash::check($this->twoFactorPassword, $this->currentUser()->password)) {
            throw ValidationException::withMessages(['twoFactorPassword' => __('auth.password')]);
        }

        $this->reset('twoFactorPassword');
    }
}
