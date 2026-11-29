<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Enums;

enum TransactionType: string
{
    case TopUp = 'top_up';
    case EscrowHold = 'escrow_hold';
    case Release = 'release';
    case EscrowRefund = 'escrow_refund';
    case GatewayRefund = 'gateway_refund';
    case PayoutRequest = 'payout_request';
    case PayoutPaid = 'payout_paid';
    case PayoutRejected = 'payout_rejected';
    case DisputeSettlement = 'dispute_settlement';
}
