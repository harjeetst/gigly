<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Identity\Actions\SuspendUser;
use App\Domain\Identity\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class Users extends AdminPage
{
    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function suspend(int $id, bool $suspend, SuspendUser $action): void
    {
        $action->handle(User::query()->findOrFail($id), $this->currentUser(), $suspend);
        $this->toast(__('User updated.'));
    }

    public function render(): View
    {
        $term = '%'.addcslashes($this->search, '%_\\').'%';

        return view('livewire.admin.users', [
            'users' => User::query()->with('roles')
                ->when($this->search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term)))
                ->orderByDesc('id')->paginate(20),
        ])->title(__('Users'));
    }
}
