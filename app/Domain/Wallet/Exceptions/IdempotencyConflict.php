<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

/** The key was already used for a different movement of money. */
class IdempotencyConflict extends DomainRuleException
{
    public function __construct(string $key)
    {
        parent::__construct("Idempotency key [{$key}] was already used with different parameters.", 409);
    }
}
