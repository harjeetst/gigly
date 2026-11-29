<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

class InsufficientFunds extends DomainRuleException
{
    public function __construct()
    {
        parent::__construct(__('domain.insufficient_funds'), 422);
    }
}
