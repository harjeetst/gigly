<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Data;

use App\Domain\Jobs\Enums\BudgetType;
use App\Domain\Jobs\Enums\ExperienceLevel;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Validation\Rule;

final readonly class JobData
{
    /** @param  list<int>  $skillIds */
    public function __construct(
        public int $categoryId,
        public string $title,
        public string $description,
        public BudgetType $budgetType,
        public Money $budgetMin,
        public Money $budgetMax,
        public ExperienceLevel $experienceLevel,
        public array $skillIds,
        public ?string $deadline = null,
    ) {}

    /**
     * Validation shared by the web form and the API. Budgets are decimal strings.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'min:10', 'max:150'],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'budget_type' => ['required', Rule::enum(BudgetType::class)],
            'budget_min' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'budget_max' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/', 'gte:budget_min'],
            'currency' => ['required', Rule::in(config('gigly.currencies'))],
            'experience_level' => ['required', Rule::enum(ExperienceLevel::class)],
            'skill_ids' => ['required', 'array', 'min:1', 'max:10'],
            'skill_ids.*' => ['integer', 'distinct', 'exists:skills,id'],
            'deadline' => ['nullable', 'date', 'after:today'],
        ];
    }

    /** @param  array<string, mixed>  $data  already validated with rules() */
    public static function fromValidated(array $data): self
    {
        return new self(
            (int) $data['category_id'],
            (string) $data['title'],
            (string) $data['description'],
            BudgetType::from((string) $data['budget_type']),
            Money::fromDecimal((string) $data['budget_min'], (string) $data['currency']),
            Money::fromDecimal((string) $data['budget_max'], (string) $data['currency']),
            ExperienceLevel::from((string) $data['experience_level']),
            array_values(array_map('intval', (array) $data['skill_ids'])),
            ($data['deadline'] ?? null) ?: null,
        );
    }

    /** @return array<string, mixed> */
    public function attributes(): array
    {
        return [
            'category_id' => $this->categoryId,
            'title' => $this->title,
            'description' => $this->description,
            'budget_type' => $this->budgetType,
            'budget_min_minor' => $this->budgetMin->amount,
            'budget_max_minor' => $this->budgetMax->amount,
            'currency' => $this->budgetMin->currency,
            'experience_level' => $this->experienceLevel,
            'deadline' => $this->deadline,
        ];
    }
}
