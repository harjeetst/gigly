<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Domain\Wallet\Models\LedgerEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/** @mixin LedgerEntry */
class LedgerEntryResource extends JsonApiResource
{
    public function toType(Request $request): string
    {
        return 'transactions';
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'transaction' => $this->transaction->uuid,
            'type' => $this->transaction->type->value,
            'account' => $this->account->type->value,
            'amount' => $this->amount,
            'balance_after' => $this->balance_after,
            'currency' => $this->currency,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
