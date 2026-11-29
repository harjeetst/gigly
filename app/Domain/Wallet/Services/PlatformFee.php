<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Services;

use App\Domain\Shared\Models\Setting;
use App\Domain\Shared\ValueObjects\Money;

class PlatformFee
{
    public function basisPoints(): int
    {
        return Setting::int('platform_fee_bps', (int) config('gigly.platform_fee_bps'));
    }

    public function on(Money $gross, ?int $bps = null): Money
    {
        return $gross->basisPoints($bps ?? $this->basisPoints());
    }
}
