<?php

declare(strict_types=1);

namespace App\Domain\Shared\Contracts;

use App\Domain\Identity\Models\User;

/** Implemented by models that own files, to decide who may download them. */
interface GuardsFiles
{
    public function allowsFileAccess(User $user): bool;
}
