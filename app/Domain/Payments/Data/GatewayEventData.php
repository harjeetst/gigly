<?php

declare(strict_types=1);

namespace App\Domain\Payments\Data;

use App\Domain\Payments\Enums\GatewayEventType;

final readonly class GatewayEventData
{
    public function __construct(
        public string $id,
        public GatewayEventType $type,
        public string $rawType,
        public ?string $reference = null,
        public ?string $intent = null,
        public ?int $amountMinor = null,
        public ?string $currency = null,
        public ?string $refundReference = null,
    ) {}
}
