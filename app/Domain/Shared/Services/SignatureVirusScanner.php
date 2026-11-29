<?php

declare(strict_types=1);

namespace App\Domain\Shared\Services;

use App\Domain\Shared\Contracts\VirusScanner;

/**
 * Local stand-in that only recognises the EICAR test signature.
 * Bind a real scanner (e.g. ClamAV) to VirusScanner in production.
 */
class SignatureVirusScanner implements VirusScanner
{
    public function isClean($stream): bool
    {
        return ! str_contains((string) stream_get_contents($stream, 4096), 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE');
    }
}
