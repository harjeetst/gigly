<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Enums;

enum ExperienceLevel: string
{
    case Entry = 'entry';
    case Intermediate = 'intermediate';
    case Expert = 'expert';
}
