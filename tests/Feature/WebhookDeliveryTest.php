<?php

declare(strict_types=1);

use App\Domain\Bidding\Actions\SubmitBid;
use App\Domain\Bidding\Data\BidData;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Webhooks\Jobs\DeliverWebhook;
use App\Domain\Webhooks\Models\WebhookDelivery;
use App\Domain\Webhooks\Models\WebhookEndpoint;
use App\Domain\Webhooks\Services\UrlGuard;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    app()->instance(UrlGuard::class, new UrlGuard(fn (string $host) => $host === 'internal.example' ? ['10.0.0.5'] : ['93.184.216.34']));
    $this->job = JobPost::factory()->published()->create();
});

function endpoint(User $user, array $events = ['bid.received']): WebhookEndpoint
{
    return WebhookEndpoint::create(['user_id' => $user->id, 'url' => 'https://hooks.example/gigly', 'events' => $events, 'secret' => 'whsec_test']);
}

function placeBid(JobPost $job): void
{
    app(SubmitBid::class)->handle(User::factory()->freelancer()->create(), $job, new BidData(10_000, 3, str_repeat('Hello there. ', 4)));
}

it('rejects unsafe URLs', function (string $url) {
    expect(app(UrlGuard::class)->inspect($url))->toBeNull();
})->with([
    'http://hooks.example', 'https://127.0.0.1/x', 'https://169.254.169.254/meta', 'https://[::1]/', 'https://internal.example/x',
    'https://user:pass@hooks.example/', 'ftp://hooks.example', 'not a url', 'https://100.100.100.200/latest',
]);

it('registers endpoints over the API and shows the secret once', function () {
    Sanctum::actingAs($this->job->client, ['webhooks:manage']);
    $headers = ['Idempotency-Key' => 'hook-000001'];

    $this->postJson('/api/v1/webhook-endpoints', ['url' => 'https://127.0.0.1/', 'events' => ['bid.received']], $headers)->assertStatus(422);
    $this->postJson('/api/v1/webhook-endpoints', ['url' => 'https://hooks.example/a', 'events' => ['bid.received']], ['Idempotency-Key' => 'hook-000002'])
        ->assertCreated()->assertJsonStructure(['data' => ['attributes' => ['secret']]]);
    $this->getJson('/api/v1/webhook-endpoints')->assertOk()->assertJsonMissingPath('data.0.attributes.secret');
});

it('delivers subscribed events with a verifiable signature and logs the result', function () {
    Http::fake(['hooks.example/*' => Http::response('ok')]);
    endpoint($this->job->client);
    endpoint(User::factory()->create());

    placeBid($this->job);

    Http::assertSentCount(1);
    Http::assertSent(function ($request) {
        [$t, $v1] = array_map(fn ($part) => explode('=', $part)[1], explode(',', $request->header('X-Gigly-Signature')[0]));

        return hash_equals(hash_hmac('sha256', "{$t}.{$request->body()}", 'whsec_test'), $v1) && $request['type'] === 'bid.received';
    });
    expect(WebhookDelivery::query()->value('status'))->toBe('delivered');
});

it('skips events that were not subscribed to', function () {
    Http::fake();
    endpoint($this->job->client, ['payment.released']);

    placeBid($this->job);

    Http::assertNothingSent();
});

it('records failures for retry', function () {
    Queue::fake([DeliverWebhook::class]);
    Http::fake(['*' => Http::response('no', 500)]);
    $delivery = WebhookDelivery::create(['webhook_endpoint_id' => endpoint($this->job->client)->id, 'event_id' => Str::uuid()->toString(), 'event' => 'bid.received', 'payload' => []]);

    expect(fn () => (new DeliverWebhook($delivery->id))->handle(app(UrlGuard::class)))->toThrow(RuntimeException::class)
        ->and($delivery->fresh()?->response_code)->toBe(500)
        ->and($delivery->fresh()?->attempts)->toBe(1)
        ->and((new DeliverWebhook($delivery->id))->backoff())->toBe([10, 60, 300, 1800, 7200]);
});
