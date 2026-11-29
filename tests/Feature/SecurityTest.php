<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Livewire\Account\Settings;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Livewire\Livewire;

it('refuses to run the fake gateway in production', function () {
    app()->detectEnvironment(fn () => 'production');

    app(PaymentGateway::class);
})->throws(RuntimeException::class, 'disabled in production');

it('keeps operational dashboards for admins even in local environments', function (string $url) {
    app()->detectEnvironment(fn () => 'local');

    $this->get($url)->assertForbidden();
    $this->actingAs(User::factory()->client()->create())->get($url)->assertForbidden();
})->with(['/horizon', '/pulse']);

it('does not let users assign themselves privileged attributes', function () {
    $user = User::factory()->create();

    expect(fn () => $user->update(['api_plan' => 'pro']))->toThrow(MassAssignmentException::class)
        ->and(fn () => $user->update(['suspended_at' => null]))->toThrow(MassAssignmentException::class);
});

it('revokes API tokens when the password changes', function () {
    $user = User::factory()->create();
    $user->createToken('old');

    Livewire::actingAs($user)->test(Settings::class)
        ->set('currentPassword', 'password')->set('newPassword', 'another-secret-99')->set('newPassword_confirmation', 'another-secret-99')
        ->call('changePassword')->assertHasNoErrors();

    expect($user->tokens()->count())->toBe(0);
});

it('slows password guessing against one account', function () {
    $body = ['email' => 'victim@example.com', 'password' => 'x', 'device_name' => 'a', 'abilities' => ['jobs:read']];

    foreach (range(1, 10) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$i}"])->postJson('/api/v1/tokens', $body)->assertStatus(422);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])->postJson('/api/v1/tokens', $body)->assertStatus(429);
});

it('rate limits sign-in submissions but not viewing the form', function () {
    foreach (range(1, 30) as $i) {
        $this->get('/login')->assertOk();
    }

    foreach (range(1, 10) as $i) {
        $this->post('/login', ['email' => 'a@example.com', 'password' => 'x']);
    }

    $this->post('/login', ['email' => 'a@example.com', 'password' => 'x'])->assertStatus(429);
});
