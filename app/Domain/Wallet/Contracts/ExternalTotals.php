<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Contracts;

/** What the outside world says we should be holding. Implemented by the Payments module. */
interface ExternalTotals
{
    /** @return array<string, int> currency => money received minus money sent back out, in minor units */
    public function netHeld(): array;
}
