<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\Category;
use App\Domain\Shared\Jobs\PruneConsumerMarkers;
use App\Domain\Shared\Jobs\PruneOutbox;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Bus;

it('chains the cleanup jobs in order', function () {
    Bus::fake();

    collect(app(Schedule::class)->events())->first(fn ($e) => $e->description === 'cleanup')->run(app());

    Bus::assertChained([PruneOutbox::class, PruneConsumerMarkers::class]);
});

it('seeds reference data but no demo accounts in production', function () {
    app()->detectEnvironment(fn () => 'production');

    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    expect(Category::count())->toBeGreaterThan(0)->and(User::count())->toBe(0);
});

it('promotes a user to admin from the console', function () {
    $user = User::factory()->create();

    $this->artisan('gigly:make-admin', ['email' => $user->email])->assertSuccessful();
    $this->artisan('gigly:make-admin', ['email' => 'nobody@example.com'])->assertFailed();

    expect($user->fresh()?->isAdmin())->toBeTrue();
});
