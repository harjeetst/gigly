<?php

declare(strict_types=1);

namespace App\Domain\Shared\ValueObjects;

use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * An amount in integer minor units. All supported currencies have two decimal places.
 * Arithmetic never goes through floats.
 */
final readonly class Money implements JsonSerializable, Stringable
{
    private const SYMBOLS = ['USD' => '$', 'EUR' => '€', 'GBP' => '£', 'INR' => '₹'];

    public function __construct(public int $amount, public string $currency)
    {
        if (! isset(self::SYMBOLS[$currency])) {
            throw new InvalidArgumentException("Unsupported currency [{$currency}].");
        }
    }

    public static function of(int $amount, string $currency): self
    {
        return new self($amount, $currency);
    }

    /** Parses "12", "12.5" or "12.50". */
    public static function fromDecimal(string $value, string $currency): self
    {
        if (preg_match('/^(-?)(\d{1,12})(?:\.(\d{1,2}))?$/', trim($value), $m) !== 1) {
            throw new InvalidArgumentException("Invalid amount [{$value}].");
        }

        $minor = (int) $m[2] * 100 + (int) str_pad($m[3] ?? '', 2, '0');

        return new self($m[1] === '-' ? -$minor : $minor, $currency);
    }

    public function add(self $other): self
    {
        return new self($this->amount + $this->assertSame($other)->amount, $this->currency);
    }

    public function subtract(self $other): self
    {
        return new self($this->amount - $this->assertSame($other)->amount, $this->currency);
    }

    public function negate(): self
    {
        return new self(-$this->amount, $this->currency);
    }

    /** A share expressed in basis points (100 = 1%), rounded down. */
    public function basisPoints(int $bps): self
    {
        if ($bps < 0 || $bps > 10_000) {
            throw new InvalidArgumentException('Basis points must be between 0 and 10000.');
        }

        return new self(intdiv($this->amount * $bps, 10_000), $this->currency);
    }

    public function isPositive(): bool
    {
        return $this->amount > 0;
    }

    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    public function toDecimal(): string
    {
        $abs = abs($this->amount);

        return ($this->amount < 0 ? '-' : '').intdiv($abs, 100).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    public function format(): string
    {
        $abs = abs($this->amount);

        return ($this->amount < 0 ? '−' : '').self::SYMBOLS[$this->currency]
            .number_format(intdiv($abs, 100)).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    public function __toString(): string
    {
        return $this->format();
    }

    /** @return array{amount: int, currency: string} */
    public function jsonSerialize(): array
    {
        return ['amount' => $this->amount, 'currency' => $this->currency];
    }

    private function assertSame(self $other): self
    {
        if ($other->currency !== $this->currency) {
            throw new InvalidArgumentException("Currency mismatch: {$this->currency} vs {$other->currency}.");
        }

        return $other;
    }
}
