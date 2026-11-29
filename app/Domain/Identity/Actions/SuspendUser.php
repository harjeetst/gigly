<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Services\Audit;

class SuspendUser
{
    public function handle(User $target, User $admin, bool $suspend): void
    {
        if ($target->isAdmin() || $target->id === $admin->id) {
            throw new DomainRuleException(__('Admins cannot be suspended here.'), 403);
        }

        $target->forceFill(['suspended_at' => $suspend ? now() : null])->save();

        if ($suspend) {
            $target->tokens()->delete();
        }

        Audit::log($suspend ? 'user.suspended' : 'user.reinstated', $target, userId: $admin->id);
    }
}
