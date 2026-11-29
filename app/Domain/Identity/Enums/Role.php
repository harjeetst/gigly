<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

enum Role: string
{
    case Client = 'client';
    case Freelancer = 'freelancer';
    case Admin = 'admin';
}
