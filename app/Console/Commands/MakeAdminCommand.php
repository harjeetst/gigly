<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Identity\Actions\AssignMarketplaceRoles;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Services\Audit;
use Illuminate\Console\Command;

class MakeAdminCommand extends Command
{
    protected $signature = 'gigly:make-admin {email : an existing, registered account}';

    protected $description = 'Grant the admin role to a user';

    public function handle(AssignMarketplaceRoles $assign): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No such user.');

            return self::FAILURE;
        }

        $assign->handle($user, [Role::Admin]);
        Audit::log('user.made_admin', $user);
        $this->info("{$user->email} is now an admin.");

        return self::SUCCESS;
    }
}
