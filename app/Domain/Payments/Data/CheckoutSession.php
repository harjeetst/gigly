<?php

declare(strict_types=1);

namespace App\Domain\Payments\Data;

final readonly class CheckoutSession
{
    public function __construct(public string $reference, public string $url) {}
}
