<?php

declare(strict_types=1);

namespace App\Http\Support;

final class TokenAbilities
{
    public const ALL = [
        'jobs:read', 'jobs:write', 'bids:read', 'bids:write', 'contracts:read', 'contracts:write',
        'wallet:read', 'wallet:write', 'messages:read', 'messages:write', 'webhooks:manage',
    ];
}
