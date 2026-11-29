<?php

declare(strict_types=1);

namespace App\Livewire\Contracts;

use App\Domain\Contracts\Models\Contract;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use Toasts, WithPagination;

    public function render(): View
    {
        return view('livewire.contracts.index', [
            'contracts' => Contract::query()->forUser($this->currentUser()->id)->with(['client', 'freelancer'])->latest('id')->paginate(12),
        ])->title(__('Contracts'));
    }
}
