<?php

declare(strict_types=1);

namespace App\Domain\Shared\Contracts;

interface VirusScanner
{
    /** @param  resource  $stream */
    public function isClean($stream): bool;
}
