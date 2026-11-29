<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\ReviewKyc;
use App\Domain\Identity\Actions\SubmitKyc;
use App\Domain\Identity\Enums\KycStatus;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Livewire\Profile\Edit;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

function registration(array $overrides = []): array
{
    return $overrides + [
        'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'roles' => ['client', 'freelancer'],
        'password' => 'correct-horse-42', 'password_confirmation' => 'correct-horse-42',
    ];
}

it('registers a user with both marketplace roles and asks for verification', function () {
    Notification::fake();

    $this->post('/register', registration())->assertRedirect('/email/verify');

    $user = User::query()->where('email', 'ada@example.com')->firstOrFail();
    expect($user->isClient())->toBeTrue()
        ->and($user->isFreelancer())->toBeTrue()
        ->and($user->freelancerProfile?->connects_balance)->toBe(60);
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('never allows self-registration as admin', function () {
    $this->post('/register', registration(['roles' => ['admin']]))->assertSessionHasErrors('roles.0');
    expect(User::count())->toBe(0);
});

it('logs in and locks out after repeated failures', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
    $this->post('/logout');

    foreach (range(1, 5) as $i) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('requires the second factor before authenticating', function () {
    $user = User::factory()->create();
    $twoFactor = app(TwoFactor::class);
    $twoFactor->begin($user);
    $totp = new Google2FA;
    expect($twoFactor->confirm($user, $totp->getCurrentOtp((string) $user->two_factor_secret)))->toBeTrue();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
    $this->assertGuest();

    $this->post('/two-factor-challenge', ['code' => '000000x'])->assertSessionHasErrors('code');
    $recovery = $user->two_factor_recovery_codes[0];
    $this->post('/two-factor-challenge', ['code' => $recovery])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);

    expect($user->fresh()?->two_factor_recovery_codes)->not->toContain($recovery);
});

it('stores the 2FA secret encrypted', function () {
    $user = User::factory()->create();
    app(TwoFactor::class)->begin($user);

    expect(DB::table('users')->where('id', $user->id)->value('two_factor_secret'))->not->toBe($user->two_factor_secret);
});

it('sends a reset link without revealing whether the account exists', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
    $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('status');
    Notification::assertSentTo($user, ResetPassword::class);
});

it('walks the KYC state machine', function () {
    $user = User::factory()->client()->create();
    $admin = User::factory()->admin()->create();

    $verification = app(SubmitKyc::class)->handle($user, 'passport', 'X1234567');
    expect($user->fresh()?->kyc_status)->toBe(KycStatus::Pending);

    expect(fn () => app(SubmitKyc::class)->handle($user, 'passport', 'X1234567'))->toThrow(DomainRuleException::class);

    app(ReviewKyc::class)->handle($verification, $admin, true);
    expect($user->fresh()?->kyc_status)->toBe(KycStatus::Verified)
        ->and($user->clientProfile()->first()?->verified_at)->not->toBeNull();
});

it('does not let a user delete someone else\'s portfolio item', function () {
    $owner = User::factory()->freelancer()->create();
    $item = $owner->portfolioItems()->create(['title' => 'Mine']);

    Livewire::actingAs(User::factory()->freelancer()->create())->test(Edit::class)->call('removePortfolio', $item->id);

    expect($item->fresh())->not->toBeNull();
});

it('renders the account pages', function () {
    $user = User::factory()->freelancer()->client()->create();

    foreach (['/', '/login', '/register'] as $url) {
        $this->get($url)->assertOk();
    }

    $this->actingAs($user);
    foreach (['/dashboard', '/profile', '/settings', "/freelancers/{$user->id}"] as $url) {
        $this->get($url)->assertOk();
    }
});
