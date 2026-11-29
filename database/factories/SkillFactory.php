<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Shared\Models\Skill;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Skill> */
class SkillFactory extends Factory
{
    protected $model = Skill::class;

    public function definition(): array
    {
        $name = Str::title(implode(' ', (array) fake()->unique()->words(2)));

        return ['name' => $name, 'slug' => Str::slug($name)];
    }
}
