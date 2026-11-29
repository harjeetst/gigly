<?php

declare(strict_types=1);

namespace App\Domain\Identity\Services;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Services\Audit;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactor
{
    public function __construct(private Google2FA $totp) {}

    /** Starts enrolment; 2FA is not enforced until a code is confirmed. */
    public function begin(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => $this->totp->generateSecretKey(32),
            'two_factor_recovery_codes' => array_map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)), range(1, 8)),
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    public function confirm(User $user, string $code): bool
    {
        if (! $this->verifyTotp($user, $code)) {
            return false;
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        Audit::log('2fa.enabled', $user, userId: $user->id);

        return true;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        Audit::log('2fa.disabled', $user, userId: $user->id);
    }

    /** Accepts a TOTP code or a single-use recovery code. */
    public function challenge(User $user, string $code): bool
    {
        if ($this->verifyTotp($user, $code)) {
            return true;
        }

        $codes = (array) ($user->two_factor_recovery_codes ?? []);
        $index = array_search(Str::upper(trim($code)), $codes, true);

        if ($index === false) {
            return false;
        }

        unset($codes[$index]);
        $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
        Audit::log('2fa.recovery_code_used', $user, userId: $user->id);

        return true;
    }

    public function qrCodeSvg(User $user): string
    {
        $url = $this->totp->getQRCodeUrl((string) config('app.name'), $user->email, (string) $user->two_factor_secret);

        return (new Writer(new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd)))->writeString($url);
    }

    private function verifyTotp(User $user, string $code): bool
    {
        $secret = (string) $user->two_factor_secret;

        if ($secret === '' || preg_match('/^\d{6}$/', $code) !== 1) {
            return false;
        }

        // Reject replays of a code within its validity window.
        return (bool) $this->totp->verifyKey($secret, $code) && Cache::add("2fa:{$user->id}:{$code}", true, 90);
    }
}
