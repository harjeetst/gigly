<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Listeners;

use App\Domain\Identity\Models\User;
use App\Domain\Notifications\DomainNotification;
use App\Domain\Notifications\Models\NotificationPreference;
use App\Domain\Notifications\Support\Catalog;
use App\Domain\Shared\Events\DomainEvent;
use App\Domain\Shared\Services\Consume;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyAudience implements ShouldQueue
{
    public string $queue = 'notifications';

    public function handle(DomainEvent $event): void
    {
        $entry = Catalog::all()[$event::class] ?? null;

        if ($entry === null) {
            return;
        }

        Consume::once($event, self::class, function () use ($event, $entry) {
            $payload = $event->payload();
            $title = __($entry['title'], ['title' => (string) ($payload['title'] ?? '')]);
            $url = route($entry['route'], $entry['param'] ? [$payload[$entry['param']]] : []);

            $preferences = NotificationPreference::query()->whereIn('user_id', $event->audience())
                ->where('event', $event::name())->get()->keyBy('user_id');

            foreach (User::query()->whereKey($event->audience())->get() as $user) {
                $preference = $preferences->get($user->id);
                $channels = [
                    ...(($preference->in_app ?? true) ? ['database', 'broadcast'] : []),
                    ...(($preference->email ?? $entry['email']) ? ['mail'] : []),
                ];

                if ($channels) {
                    $user->notify(new DomainNotification($title, $url, $channels));
                }
            }
        });
    }
}
