<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Data;

use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Validation\ValidationException;

final readonly class BidData
{
    /** @param  list<array{title: string, amount_minor: int}>  $milestones */
    public function __construct(
        public int $amountMinor,
        public int $deliveryDays,
        public string $coverLetter,
        public array $milestones = [],
    ) {}

    /** @return array<string, array<int, mixed>> */
    public static function rules(): array
    {
        $money = ['regex:/^\d{1,8}(\.\d{1,2})?$/'];

        return [
            'amount' => ['required', ...$money],
            'delivery_days' => ['required', 'integer', 'min:1', 'max:365'],
            'cover_letter' => ['required', 'string', 'min:30', 'max:5000'],
            'milestones' => ['array', 'max:10'],
            'milestones.*.title' => ['required', 'string', 'max:150'],
            'milestones.*.amount' => ['required', ...$money],
        ];
    }

    /** @param  array<string, mixed>  $data  already validated with rules() */
    public static function fromValidated(array $data, string $currency): self
    {
        $amount = Money::fromDecimal((string) $data['amount'], $currency);
        /** @var list<array{title: string, amount: string}> $rows */
        $rows = array_values((array) ($data['milestones'] ?? []));
        $milestones = array_map(fn (array $m) => [
            'title' => $m['title'],
            'amount_minor' => Money::fromDecimal((string) $m['amount'], $currency)->amount,
        ], $rows);

        if ($amount->amount < 100) {
            throw ValidationException::withMessages(['amount' => __('The minimum bid is 1.00.')]);
        }

        if ($milestones && (array_sum(array_column($milestones, 'amount_minor')) !== $amount->amount || min(array_column($milestones, 'amount_minor')) < 100)) {
            throw ValidationException::withMessages(['milestones' => __('Milestones must each be at least 1.00 and add up to the bid amount.')]);
        }

        return new self($amount->amount, (int) $data['delivery_days'], (string) $data['cover_letter'], $milestones);
    }
}
