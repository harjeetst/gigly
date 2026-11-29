<?php

declare(strict_types=1);

namespace App\Domain\Payments\Jobs;

use App\Domain\Payments\Data\GatewayEventData;
use App\Domain\Payments\Enums\GatewayEventType;
use App\Domain\Payments\Models\DeadLetter;
use App\Domain\Payments\Models\GatewayEvent;
use App\Domain\Payments\Services\ProcessWebhook;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class HandleGatewayEvent implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public int $uniqueFor = 600;

    /** @param  array<string, mixed>  $data  the verified, normalised event */
    public function __construct(public int $gatewayEventId, public array $data)
    {
        $this->onQueue('critical');
    }

    public function uniqueId(): string
    {
        return (string) $this->gatewayEventId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [5, 30, 120, 600, 1800];
    }

    public function handle(ProcessWebhook $process): void
    {
        GatewayEvent::query()->whereKey($this->gatewayEventId)->increment('attempts');

        DB::transaction(function () use ($process) {
            $record = GatewayEvent::query()->lockForUpdate()->findOrFail($this->gatewayEventId);

            if ($record->status === 'processed') {
                return;
            }

            $type = GatewayEventType::from((string) $this->data['type']);
            $process->apply(new GatewayEventData(...['type' => $type] + $this->data));

            $record->forceFill(['status' => 'processed', 'processed_at' => now()])->save();
            DeadLetter::query()->where('gateway_event_id', $record->id)->update(['resolved_at' => now()]);
        }, 3);
    }

    public function failed(?Throwable $e): void
    {
        GatewayEvent::query()->whereKey($this->gatewayEventId)->update(['status' => 'failed']);
        DeadLetter::create(['gateway_event_id' => $this->gatewayEventId, 'error' => Str::limit($e?->getMessage() ?? 'Unknown error', 2000)]);
    }

    /** Used by the admin panel to retry a dead letter. */
    public static function replay(GatewayEvent $event): void
    {
        $event->forceFill(['status' => 'received'])->save();
        self::dispatch($event->id, (array) $event->normalized);
    }
}
