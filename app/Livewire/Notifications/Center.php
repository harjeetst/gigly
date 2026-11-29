<?php

declare(strict_types=1);

namespace App\Livewire\Notifications;

use App\Domain\Notifications\Models\NotificationPreference;
use App\Domain\Notifications\Support\Catalog;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Center extends Component
{
    use Toasts, WithPagination;

    /** @var array<string, array{in_app: bool, email: bool}> keyed by event name with dots replaced */
    public array $prefs = [];

    public function mount(): void
    {
        $saved = NotificationPreference::query()->where('user_id', $this->currentUser()->id)->get()->keyBy('event');

        foreach (Catalog::all() as $class => $entry) {
            $row = $saved->get($class::name());
            $this->prefs[$this->key($class::name())] = ['in_app' => $row->in_app ?? true, 'email' => $row->email ?? $entry['email']];
        }
    }

    public function savePreferences(): void
    {
        foreach (Catalog::all() as $class => $entry) {
            $values = $this->prefs[$this->key($class::name())] ?? null;

            if ($values) {
                NotificationPreference::query()->updateOrCreate(
                    ['user_id' => $this->currentUser()->id, 'event' => $class::name()],
                    ['in_app' => (bool) $values['in_app'], 'email' => (bool) $values['email']],
                );
            }
        }

        $this->toast(__('Preferences saved.'));
    }

    public function markAllRead(): void
    {
        $this->currentUser()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function open(string $id): void
    {
        $notification = $this->currentUser()->notifications()->findOrFail($id);
        $notification->markAsRead();
        $this->redirect((string) ($notification->data['url'] ?? route('dashboard')));
    }

    public function render(): View
    {
        $rows = [];
        foreach (Catalog::all() as $class => $entry) {
            $rows[$this->key($class::name())] = $entry['label'];
        }

        return view('livewire.notifications.center', [
            'items' => $this->currentUser()->notifications()->paginate(15),
            'rows' => $rows,
        ])->title(__('Notifications'));
    }

    private function key(string $event): string
    {
        return str_replace('.', '_', $event);
    }
}
