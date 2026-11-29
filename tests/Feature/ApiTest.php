<?php

declare(strict_types=1);

use App\Domain\Bidding\Models\Bid;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Wallet\Enums\AccountType;
use App\Domain\Wallet\Models\PayoutRequest;
use App\Http\Support\TokenAbilities;
use Laravel\Sanctum\Sanctum;

function actingWithToken(User $user, array $abilities = TokenAbilities::ALL): User
{
    Sanctum::actingAs($user, $abilities);

    return $user;
}

function idem(string $key = 'key-12345678'): array
{
    return ['Idempotency-Key' => $key];
}

it('issues scoped tokens and revokes them', function () {
    $user = User::factory()->client()->create();

    $token = $this->postJson('/api/v1/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'cli', 'abilities' => ['jobs:read']])
        ->assertCreated()->json('token');

    $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.attributes.email', $user->email);
    $this->withToken($token)->getJson('/api/v1/wallet')->assertForbidden();
    $this->withToken($token)->deleteJson('/api/v1/tokens/current')->assertNoContent();
    expect($user->tokens()->count())->toBe(0);
});

it('answers errors as RFC 7807 problem documents', function (string $url, int $status, bool $auth) {
    if ($auth) {
        actingWithToken(User::factory()->client()->create());
    }

    $this->getJson($url)->assertStatus($status)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonStructure(['type', 'title', 'status', 'detail', 'request_id']);
})->with([
    'unauthenticated' => ['/api/v1/me', 401, false],
    'missing' => ['/api/v1/jobs/999999', 404, true],
    'invalid filter' => ['/api/v1/jobs?filter[budget_type]=nope', 422, true],
    'unknown route' => ['/api/v1/nothing', 404, false],
]);

it('lists jobs as JSON:API with filtering and cursors', function () {
    JobPost::factory()->published()->count(3)->create();
    actingWithToken(User::factory()->freelancer()->create());

    $first = $this->getJson('/api/v1/jobs?page[size]=2')->assertOk()
        ->assertJsonCount(2, 'data')->assertJsonPath('data.0.type', 'jobs')->assertJsonStructure(['data' => [['id', 'attributes' => ['title']]]]);

    $this->getJson('/api/v1/jobs?page[size]=2&page[cursor]='.$first->json('meta.next_cursor'))
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.next_cursor', null);
});

it('requires an idempotency key and replays the first response', function () {
    $job = JobPost::factory()->published()->create();
    $freelancer = actingWithToken(User::factory()->freelancer()->create());
    $body = ['amount' => '250.00', 'delivery_days' => 5, 'cover_letter' => str_repeat('I can do this. ', 4)];
    $url = "/api/v1/jobs/{$job->id}/bids";

    $this->postJson($url, $body)->assertStatus(400);
    $first = $this->postJson($url, $body, idem())->assertCreated();
    $this->postJson($url, $body, idem())->assertCreated()->assertHeader('Idempotent-Replayed', 'true')->assertJsonPath('data.id', $first->json('data.id'));
    $this->postJson($url, ['amount' => '1.00'] + $body, idem())->assertStatus(422);
    $this->postJson($url, $body, idem('another-key-1'))->assertStatus(409);

    expect(Bid::query()->where('freelancer_id', $freelancer->id)->count())->toBe(1);
});

it('never double-spends on a retried payout', function () {
    $user = actingWithToken(User::factory()->freelancer()->create());
    fund($user, 10_000);
    $body = ['amount' => 4_000, 'currency' => 'USD', 'destination' => 'IBAN1234'];

    $this->postJson('/api/v1/wallet/payouts', $body, idem())->assertCreated();
    $this->postJson('/api/v1/wallet/payouts', $body, idem())->assertCreated();

    expect(PayoutRequest::count())->toBe(1)->and(balanceOf($user, AccountType::Available))->toBe(6_000);
    $this->getJson('/api/v1/wallet')->assertOk()->assertJsonPath('data.type', 'wallets');
    $this->getJson('/api/v1/wallet/transactions')->assertOk()->assertJsonPath('data.0.type', 'transactions');
});

it('walks bid acceptance, funding, delivery and approval', function () {
    $job = JobPost::factory()->published()->create();
    $bid = Bid::factory()->create(['job_post_id' => $job->id, 'amount_minor' => 20_000]);
    $client = $job->client;
    fund($client, 20_000);

    actingWithToken($client);
    $contract = $this->postJson("/api/v1/bids/{$bid->id}/accept", [], idem('accept-0001'))->assertCreated();
    $milestone = Milestone::query()->value('id');
    $this->postJson("/api/v1/milestones/{$milestone}/fund", [], idem('fund-00001'))->assertOk()->assertJsonPath('data.attributes.status', 'funded');

    actingWithToken($bid->freelancer);
    $this->postJson("/api/v1/milestones/{$milestone}/submit", ['note' => 'Done'], idem('submit-001'))->assertOk();
    $this->postJson("/api/v1/milestones/{$milestone}/approve", [], idem('approve-01'))->assertForbidden();

    actingWithToken($client);
    $this->postJson("/api/v1/milestones/{$milestone}/approve", [], idem('approve-02'))->assertOk()->assertJsonPath('data.attributes.status', 'released');
    $this->getJson('/api/v1/contracts/'.$contract->json('data.id').'?include=milestones')->assertOk()->assertJsonPath('included.0.type', 'milestones');
    $this->getJson('/api/v1/contracts')->assertOk()->assertJsonCount(1, 'data');
});

it('does not expose other people\'s resources', function () {
    $contract = contractFor();
    $bid = Bid::query()->firstOrFail();
    actingWithToken(User::factory()->client()->freelancer()->create());

    $this->getJson("/api/v1/contracts/{$contract->id}")->assertForbidden();
    $this->getJson("/api/v1/jobs/{$contract->job_post_id}/bids")->assertForbidden();
    $this->deleteJson("/api/v1/bids/{$bid->id}")->assertForbidden();
    $this->getJson('/api/v1/contracts')->assertOk()->assertJsonCount(0, 'data');
});

it('rate limits by plan', function () {
    config(['gigly.api_rate_limits' => ['free' => 2, 'pro' => 5]]);
    actingWithToken(User::factory()->create());

    $this->getJson('/api/v1/me')->assertOk();
    $this->getJson('/api/v1/me')->assertOk();
    $this->getJson('/api/v1/me')->assertStatus(429)->assertHeader('Retry-After');
});

it('publishes OpenAPI documentation', function () {
    $this->get('/docs/api')->assertOk();
    $paths = $this->getJson('/docs/api.json')->assertOk()->json('paths');

    expect(array_keys($paths))->toContain('/jobs', '/wallet', '/contracts', '/bids', '/conversations/{conversation}/messages');
});
