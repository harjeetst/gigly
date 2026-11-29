<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Data;

use App\Domain\Wallet\Enums\AccountType;
use InvalidArgumentException;

/** Names a ledger account without requiring it to exist yet. The currency comes from the amount. */
final readonly class AccountRef
{
    private function __construct(public AccountType $type, public ?int $userId) {}

    public static function user(int $userId, AccountType $type): self
    {
        if ($type->isSystem()) {
            throw new InvalidArgumentException("{$type->value} is a system account.");
        }

        return new self($type, $userId);
    }

    public static function system(AccountType $type): self
    {
        if (! $type->isSystem()) {
            throw new InvalidArgumentException("{$type->value} is a user account.");
        }

        return new self($type, null);
    }

    public function ownerKey(): string
    {
        return $this->userId === null ? 'system' : "user:{$this->userId}";
    }
}
