<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Enums;

enum AccountType: string
{
    case Available = 'available';
    case Escrow = 'escrow';
    case PayoutPending = 'payout_pending';
    case PlatformFees = 'platform_fees';
    case GatewayClearing = 'gateway_clearing';

    public function isSystem(): bool
    {
        return $this === self::PlatformFees || $this === self::GatewayClearing;
    }

    /** Only the mirror of money held outside the platform may be negative. */
    public function allowsNegative(): bool
    {
        return $this === self::GatewayClearing;
    }
}
