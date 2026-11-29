<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Bidding\Models\Bid;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Bid> */
class BidFactory extends Factory
{
    protected $model = Bid::class;

    public function definition(): array
    {
        return [
            'job_post_id' => JobPost::factory()->published(),
            'freelancer_id' => User::factory()->freelancer(),
            'amount_minor' => fake()->numberBetween(5, 200) * 1000,
            'currency' => 'USD',
            'delivery_days' => fake()->numberBetween(3, 60),
            'cover_letter' => fake()->paragraph(4),
        ];
    }
}
