<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Exceptions\DomainRuleException;
use Throwable;

trait Toasts
{
    protected function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('toast', message: $message, type: $type);
    }

    protected function currentUser(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    /** Business rule violations become toasts instead of error pages. */
    public function exception(Throwable $e, callable $stopPropagation): void
    {
        if ($e instanceof DomainRuleException) {
            $this->toast($e->getMessage(), 'error');
            $stopPropagation();
        }
    }
}
