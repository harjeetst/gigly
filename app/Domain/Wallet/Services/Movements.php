<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Services;

use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Data\AccountRef;
use App\Domain\Wallet\Data\Line;
use App\Domain\Wallet\Enums\AccountType;
use App\Domain\Wallet\Enums\TransactionType;
use App\Domain\Wallet\Models\LedgerTransaction;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/** The named money flows of the marketplace, expressed as ledger transactions. */
class Movements
{
    public function __construct(private Ledger $ledger) {}

    public function topUp(int $userId, Money $amount, string $key, ?Model $reference = null): LedgerTransaction
    {
        return $this->move(TransactionType::TopUp, $key, $this->clearing(), AccountRef::user($userId, AccountType::Available), $amount, $reference);
    }

    public function holdEscrow(int $clientId, Money $amount, string $key, ?Model $reference = null): LedgerTransaction
    {
        return $this->move(TransactionType::EscrowHold, $key, AccountRef::user($clientId, AccountType::Available), AccountRef::user($clientId, AccountType::Escrow), $amount, $reference);
    }

    public function refundEscrow(int $clientId, Money $amount, string $key, ?Model $reference = null): LedgerTransaction
    {
        return $this->move(TransactionType::EscrowRefund, $key, AccountRef::user($clientId, AccountType::Escrow), AccountRef::user($clientId, AccountType::Available), $amount, $reference);
    }

    public function refundToGateway(int $userId, Money $amount, string $key, ?Model $reference = null): LedgerTransaction
    {
        return $this->move(TransactionType::GatewayRefund, $key, AccountRef::user($userId, AccountType::Available), $this->clearing(), $amount, $reference);
    }

    /** Escrow to freelancer; the platform fee comes out of the freelancer's share. */
    public function release(int $clientId, int $freelancerId, Money $gross, int $feeBps, string $key, ?Model $reference = null): LedgerTransaction
    {
        $this->assertPositive($gross);
        $fee = $gross->basisPoints($feeBps);

        return $this->ledger->post(TransactionType::Release, $key, [
            new Line(AccountRef::user($clientId, AccountType::Escrow), $gross->negate()),
            new Line(AccountRef::user($freelancerId, AccountType::Available), $gross->subtract($fee)),
            new Line(AccountRef::system(AccountType::PlatformFees), $fee),
        ], $reference);
    }

    /** Splits an escrowed amount: part released to the freelancer (fee applies), the rest returned. */
    public function settleDispute(int $clientId, int $freelancerId, Money $escrowed, Money $toFreelancer, int $feeBps, string $key, ?Model $reference = null): LedgerTransaction
    {
        $this->assertPositive($escrowed);

        if ($toFreelancer->amount < 0 || $toFreelancer->amount > $escrowed->amount || $toFreelancer->currency !== $escrowed->currency) {
            throw new InvalidArgumentException('The freelancer share must be between zero and the escrowed amount.');
        }

        $fee = $toFreelancer->basisPoints($feeBps);

        return $this->ledger->post(TransactionType::DisputeSettlement, $key, [
            new Line(AccountRef::user($clientId, AccountType::Escrow), $escrowed->negate()),
            new Line(AccountRef::user($freelancerId, AccountType::Available), $toFreelancer->subtract($fee)),
            new Line(AccountRef::system(AccountType::PlatformFees), $fee),
            new Line(AccountRef::user($clientId, AccountType::Available), $escrowed->subtract($toFreelancer)),
        ], $reference);
    }

    public function reservePayout(int $userId, Money $amount, string $key, ?Model $reference = null): LedgerTransaction
    {
        return $this->move(TransactionType::PayoutRequest, $key, AccountRef::user($userId, AccountType::Available), AccountRef::user($userId, AccountType::PayoutPending), $amount, $reference);
    }

    public function completePayout(int $userId, Money $amount, string $key, ?Model $reference = null): LedgerTransaction
    {
        return $this->move(TransactionType::PayoutPaid, $key, AccountRef::user($userId, AccountType::PayoutPending), $this->clearing(), $amount, $reference);
    }

    public function returnPayout(int $userId, Money $amount, string $key, ?Model $reference = null): LedgerTransaction
    {
        return $this->move(TransactionType::PayoutRejected, $key, AccountRef::user($userId, AccountType::PayoutPending), AccountRef::user($userId, AccountType::Available), $amount, $reference);
    }

    private function move(TransactionType $type, string $key, AccountRef $from, AccountRef $to, Money $amount, ?Model $reference): LedgerTransaction
    {
        $this->assertPositive($amount);

        return $this->ledger->post($type, $key, [new Line($from, $amount->negate()), new Line($to, $amount)], $reference);
    }

    private function clearing(): AccountRef
    {
        return AccountRef::system(AccountType::GatewayClearing);
    }

    private function assertPositive(Money $amount): void
    {
        if (! $amount->isPositive()) {
            throw new InvalidArgumentException('The amount must be positive.');
        }
    }
}
