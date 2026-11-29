<?php

declare(strict_types=1);

namespace App\Domain\Webhooks\Jobs;

use App\Domain\Webhooks\Models\WebhookDelivery;
use App\Domain\Webhooks\Services\UrlGuard;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DeliverWebhook implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public int $uniqueFor = 600;

    public function __construct(public int $deliveryId)
    {
        $this->onQueue('low');
    }

    public function uniqueId(): string
    {
        return (string) $this->deliveryId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 60, 300, 1800, 7200];
    }

    public static function sign(string $body, string $secret, int $timestamp): string
    {
        return "t={$timestamp},v1=".hash_hmac('sha256', "{$timestamp}.{$body}", $secret);
    }

    public function handle(UrlGuard $guard): void
    {
        $delivery = WebhookDelivery::query()->with('endpoint')->find($this->deliveryId);
        $endpoint = $delivery?->endpoint;

        if (! $delivery || ! $endpoint || ! $endpoint->active || $delivery->status === 'delivered') {
            return;
        }

        $delivery->forceFill(['attempts' => $delivery->attempts + 1])->save();
        $target = $guard->inspect($endpoint->url);

        if ($target === null) {
            $delivery->forceFill(['status' => 'failed', 'error' => 'The URL is not allowed.'])->save();

            return;
        }

        $body = (string) json_encode(['id' => $delivery->event_id, 'type' => $delivery->event, 'data' => $delivery->payload]);

        try {
            $response = Http::timeout(10)
                ->withoutRedirecting()
                ->withOptions(['curl' => [CURLOPT_RESOLVE => ["{$target['host']}:{$target['port']}:{$target['ip']}"]]])
                ->withHeaders(['X-Gigly-Signature' => self::sign($body, $endpoint->secret, time()), 'X-Gigly-Event' => $delivery->event])
                ->withBody($body, 'application/json')
                ->post($endpoint->url);
        } catch (Throwable $e) {
            $delivery->forceFill(['error' => Str::limit($e->getMessage(), 490)])->save();

            throw $e;
        }

        $delivery->forceFill([
            'response_code' => $response->status(),
            'status' => $response->successful() ? 'delivered' : 'pending',
            'delivered_at' => $response->successful() ? now() : null,
            'error' => $response->successful() ? null : "HTTP {$response->status()}",
        ])->save();

        if (! $response->successful()) {
            throw new RuntimeException("Webhook endpoint answered {$response->status()}.");
        }
    }

    public function failed(?Throwable $e): void
    {
        WebhookDelivery::query()->whereKey($this->deliveryId)->update(['status' => 'failed']);
    }
}
