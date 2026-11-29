<?php

declare(strict_types=1);

use App\Domain\Contracts\Models\Contract;
use App\Domain\Disputes\Models\Dispute;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Messaging\Models\Conversation;
use App\Domain\Wallet\Services\Reconciler;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Renders every page against realistic data. Lazy loading is forbidden outside production,
 * so an N+1 introduced anywhere on these pages fails here.
 */
it('seeds a reconciled demo and renders every page for each role without lazy loading', function () {
    $this->seed(DemoSeeder::class);

    expect(Model::preventsLazyLoading())->toBeTrue()
        ->and(JobPost::count())->toBeGreaterThanOrEqual(200)
        ->and(User::role('freelancer')->count())->toBeGreaterThanOrEqual(50)
        ->and(DB::table('bids')->count())->toBeGreaterThanOrEqual(500)
        ->and(app(Reconciler::class)->check())->toBe([]);

    $client = User::query()->where('email', 'client@gigly.test')->firstOrFail();
    $freelancer = User::query()->where('email', 'freelancer@gigly.test')->firstOrFail();
    $admin = User::query()->where('email', 'admin@gigly.test')->firstOrFail();
    $contracts = Contract::query()->where('client_id', $client->id)->get();
    $ownJobs = JobPost::query()->where('client_id', $client->id)->get();
    $conversation = Conversation::query()->firstOrFail();

    $common = ['/', '/jobs', '/dashboard', '/profile', '/settings', '/wallet', '/contracts', '/messages', "/messages?c={$conversation->id}", '/notifications', '/my-jobs'];
    $pages = [
        [$client, [...$common, '/jobs/create', ...$contracts->map(fn ($c) => "/contracts/{$c->id}"), ...$ownJobs->take(8)->map(fn ($j) => "/jobs/{$j->slug}"), "/jobs/{$ownJobs->first()->slug}/edit"]],
        [$freelancer, [...$common, "/freelancers/{$freelancer->id}", ...Contract::query()->where('freelancer_id', $freelancer->id)->get()->map(fn ($c) => "/contracts/{$c->id}"), '/jobs/'.JobPost::query()->open()->firstOrFail()->slug]],
        [$admin, ['/admin', '/admin/users', '/admin/kyc', '/admin/jobs', '/admin/disputes', '/admin/payouts', '/admin/settings', '/admin/audit', '/disputes/'.Dispute::query()->value('id')]],
    ];

    foreach ($pages as [$user, $urls]) {
        // A fresh session per person, as in a real browser.
        $this->flushSession();

        foreach ($urls as $url) {
            $response = $this->actingAs($user->fresh())->get($url);
            expect($response->getStatusCode())->toBe(200, "{$user->email} {$url}: ".($response->exception?->getMessage() ?? ''));
        }
    }
});
