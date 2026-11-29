<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Payments\Jobs\HandleGatewayEvent;
use App\Domain\Payments\Models\DeadLetter;
use App\Domain\Shared\Services\Audit;
use Illuminate\Contracts\View\View;

class Webhooks extends AdminPage
{
    public function replay(int $id): void
    {
        $letter = DeadLetter::query()->with('event')->findOrFail($id);
        $event = $letter->event;
        abort_if($event === null, 404);

        HandleGatewayEvent::replay($event);
        Audit::log('webhook.replayed', null, ['gateway_event_id' => $event->id]);
        $this->toast(__('Event queued again.'));
    }

    public function render(): View
    {
        return view('livewire.admin.webhooks', [
            'letters' => DeadLetter::query()->with('event')->whereNull('resolved_at')->latest('id')->paginate(20),
        ])->title(__('Dead letters'));
    }
}
