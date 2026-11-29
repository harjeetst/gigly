<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Toasts;
use Livewire\Component;
use Livewire\WithPagination;

abstract class AdminPage extends Component
{
    use Toasts, WithPagination;

    /** Runs on every request, including Livewire updates that bypass page route middleware. */
    public function boot(): void
    {
        abort_unless((bool) auth()->user()?->hasRole('admin'), 403);
    }
}
