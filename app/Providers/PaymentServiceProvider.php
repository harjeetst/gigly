<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Contracts\Contracts\TopUpRequester;
use App\Domain\Payments\Actions\CreateTopUp;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Gateways\FakeGateway;
use App\Domain\Payments\Gateways\StripeGateway;
use App\Domain\Payments\Services\GatewayTotals;
use App\Domain\Wallet\Contracts\ExternalTotals;
use App\Domain\Wallet\Contracts\PayoutSender;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FakeGateway::class, fn () => new FakeGateway((string) (config('gigly.payments.fake_secret') ?: config('app.key'))));

        // Swapping providers means implementing PaymentGateway and adding a case here.
        $this->app->bind(PaymentGateway::class, fn () => match (config('gigly.payments.gateway')) {
            'stripe' => new StripeGateway(
                (string) config('services.stripe.secret') ?: throw new RuntimeException('STRIPE_SECRET is not set.'),
                (string) config('services.stripe.webhook_secret') ?: throw new RuntimeException('STRIPE_WEBHOOK_SECRET is not set.'),
            ),
            // The fake gateway creates money on request, so it must never run in production.
            'fake' => $this->app->isProduction()
                ? throw new RuntimeException('The fake payment gateway is disabled in production.')
                : $this->app->make(FakeGateway::class),
            default => throw new RuntimeException('Unknown payment gateway.'),
        });

        $this->app->bind(TopUpRequester::class, CreateTopUp::class);
        $this->app->bind(ExternalTotals::class, GatewayTotals::class);
        $this->app->bind(PayoutSender::class, GatewayTotals::class);
    }
}
