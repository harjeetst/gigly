<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Shared\Models\AuditLog as Entry;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class AuditLog extends AdminPage
{
    #[Url]
    public string $action = '';

    public function updatedAction(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.admin.audit-log', [
            'entries' => Entry::query()->with('user')
                ->when($this->action !== '', fn (Builder $q) => $q->where('action', 'like', addcslashes($this->action, '%_\\').'%'))
                ->orderByDesc('id')->paginate(30),
        ])->title(__('Audit log'));
    }
}
