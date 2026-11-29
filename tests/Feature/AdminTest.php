<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\SubmitKyc;
use App\Domain\Identity\Enums\KycStatus;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Models\AuditLog;
use App\Domain\Wallet\Actions\RequestPayout;
use App\Domain\Wallet\Enums\PayoutStatus;
use App\Domain\Wallet\Services\PlatformFee;
use App\Livewire\Admin;
use Laravel\Pennant\Feature;
use Livewire\Livewire;

$pages = ['', '/users', '/kyc', '/jobs', '/disputes', '/payouts', '/webhooks', '/settings', '/audit'];

beforeEach(fn () => $this->admin = User::factory()->admin()->create());

it('is closed to non-admins, on page load and on component calls', function () use ($pages) {
    $user = User::factory()->client()->create();

    foreach ($pages as $page) {
        $this->actingAs($user)->get("/admin{$page}")->assertForbidden();
    }

    Livewire::actingAs($user)->test(Admin\Settings::class)->assertForbidden();
});

it('renders every admin page with data', function () use ($pages) {
    $user = User::factory()->freelancer()->create();
    fund($user, 10_000);
    app(RequestPayout::class)->handle($user, usd(2_000), 'IBAN', 'k');
    app(SubmitKyc::class)->handle($user, 'passport', 'AB123456');
    contractFor();

    foreach ($pages as $page) {
        $this->actingAs($this->admin)->get("/admin{$page}")->assertOk();
    }
});

it('approves KYC and payouts and records the audit trail', function () {
    $user = User::factory()->freelancer()->create();
    fund($user, 10_000);
    $payout = app(RequestPayout::class)->handle($user, usd(2_000), 'IBAN', 'k');
    $kyc = app(SubmitKyc::class)->handle($user, 'passport', 'AB123456');

    Livewire::actingAs($this->admin)->test(Admin\Kyc::class)->call('decide', $kyc->id, true);
    Livewire::actingAs($this->admin)->test(Admin\Payouts::class)->call('approve', $payout->id);

    expect($user->fresh()?->kyc_status)->toBe(KycStatus::Verified)
        ->and($payout->fresh()?->status)->toBe(PayoutStatus::Paid)
        ->and(AuditLog::query()->pluck('action')->all())->toContain('kyc.approved', 'payout.paid');
});

it('changes the fee and toggles a feature flag', function () {
    Livewire::actingAs($this->admin)->test(Admin\Settings::class)->set('feePercent', '12.5')->call('save')->assertHasNoErrors();
    expect(app(PlatformFee::class)->basisPoints())->toBe(1250);

    expect(Feature::for($this->admin)->active('milestone-proposals'))->toBeTrue();
    Livewire::actingAs($this->admin)->test(Admin\Settings::class)->call('toggle', 'milestone-proposals');
    Feature::flushCache();
    expect(Feature::for($this->admin)->active('milestone-proposals'))->toBeFalse();
});

it('suspends users, who are then signed out', function () {
    $user = User::factory()->client()->create();

    Livewire::actingAs($this->admin)->test(Admin\Users::class)->call('suspend', $user->id, true);

    $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect('/login');
});

it('takes down a job', function () {
    $job = JobPost::factory()->published()->create();

    Livewire::actingAs($this->admin)->test(Admin\Jobs::class)->call('takeDown', $job->id);

    expect($job->fresh()?->status)->toBe(JobStatus::Cancelled);
});
