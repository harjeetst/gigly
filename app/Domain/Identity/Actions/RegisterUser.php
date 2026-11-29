<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

class RegisterUser
{
    public function __construct(private AssignMarketplaceRoles $assignRoles) {}

    /**
     * @param  list<Role>  $roles  only Client and Freelancer are honoured
     */
    public function handle(string $name, string $email, string $password, array $roles, string $timezone = 'UTC'): User
    {
        $roles = array_values(array_filter($roles, fn (Role $r) => $r !== Role::Admin));

        $user = DB::transaction(function () use ($name, $email, $password, $roles, $timezone) {
            $user = User::create(compact('name', 'email', 'password', 'timezone'));
            $this->assignRoles->handle($user, $roles);

            return $user;
        });

        event(new Registered($user));

        return $user;
    }
}
