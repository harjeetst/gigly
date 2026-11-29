<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Enums\BudgetType;
use App\Domain\Jobs\Enums\ExperienceLevel;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\Category;
use App\Domain\Jobs\Models\JobPost;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<JobPost> */
class JobPostFactory extends Factory
{
    protected $model = JobPost::class;

    public function definition(): array
    {
        $title = Str::ucfirst(implode(' ', (array) fake()->words(6)));
        $min = fake()->numberBetween(5, 200) * 1000;

        return [
            'client_id' => User::factory()->client(),
            'category_id' => Category::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(8)),
            'description' => fake()->paragraphs(3, true),
            'budget_type' => BudgetType::Fixed,
            'budget_min_minor' => $min,
            'budget_max_minor' => $min * 2,
            'currency' => 'USD',
            'experience_level' => fake()->randomElement(ExperienceLevel::cases()),
            'status' => JobStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => JobStatus::Published, 'published_at' => now()->subMinutes(fake()->numberBetween(1, 40000))]);
    }
}
