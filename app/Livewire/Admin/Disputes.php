<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Disputes\Models\Dispute;
use Illuminate\Contracts\View\View;

class Disputes extends AdminPage
{
    public function render(): View
    {
        return view('livewire.admin.disputes', [
            'disputes' => Dispute::query()->with(['contract', 'milestone'])->orderByRaw("status = 'resolved'")->orderByDesc('id')->paginate(20),
        ])->title(__('Disputes'));
    }
}
