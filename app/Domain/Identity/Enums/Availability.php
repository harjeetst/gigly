<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

enum Availability: string
{
    case Available = 'available';
    case PartTime = 'part_time';
    case Unavailable = 'unavailable';
}
