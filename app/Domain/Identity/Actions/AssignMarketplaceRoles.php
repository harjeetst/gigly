<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use Spatie\Permission\Models\Role as RoleModel;

class AssignMarketplaceRoles
{
    /** @param  list<Role>  $roles */
    public function handle(User $user, array $roles): void
    {
        foreach ($roles as $role) {
            RoleModel::findOrCreate($role->value, 'web');
            $user->assignRole($role->value);

            if ($role === Role::Freelancer) {
                $user->freelancerProfile()->firstOrCreate([])
                    ->wasRecentlyCreated && $user->freelancerProfile()->update(['connects_balance' => (int) config('gigly.connects.monthly_grant')]);
            }

            if ($role === Role::Client) {
                $user->clientProfile()->firstOrCreate([]);
            }
        }
    }
}
