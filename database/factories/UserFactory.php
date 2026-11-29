<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Identity\Actions\AssignMarketplaceRoles;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function client(): static
    {
        return $this->withRole(Role::Client);
    }

    public function freelancer(): static
    {
        return $this->withRole(Role::Freelancer);
    }

    public function admin(): static
    {
        return $this->withRole(Role::Admin);
    }

    private function withRole(Role $role): static
    {
        return $this->afterCreating(fn (User $user) => app(AssignMarketplaceRoles::class)->handle($user, [$role]));
    }
}
