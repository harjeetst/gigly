<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Enums;

enum BudgetType: string
{
    case Fixed = 'fixed';
    case Hourly = 'hourly';
}
