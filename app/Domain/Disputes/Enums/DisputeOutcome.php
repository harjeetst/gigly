<?php

declare(strict_types=1);

namespace App\Domain\Disputes\Enums;

enum DisputeOutcome: string
{
    case Release = 'release';
    case Refund = 'refund';
    case Split = 'split';
}
