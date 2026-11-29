<?php

declare(strict_types=1);

namespace App\Domain\Payments\Enums;

/** Gateway-neutral meaning of a webhook. */
enum GatewayEventType: string
{
    case PaymentSucceeded = 'payment.succeeded';
    case PaymentFailed = 'payment.failed';
    case RefundSucceeded = 'refund.succeeded';
    case Ignored = 'ignored';
}
