<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Payments\Actions\CreateTopUp;
use App\Domain\Payments\Data\GatewayEventData;
use App\Domain\Payments\Enums\GatewayEventType;
use App\Domain\Payments\Services\ProcessWebhook;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoadTestSetupCommand extends Command
{
    protected $signature = 'gigly:loadtest-setup {--users=50}';

    protected $description = 'Create funded freelancers with API tokens and print k6 input as JSON (never in production)';

    public function handle(CreateTopUp $topUp, ProcessWebhook $webhook): int
    {
        if (app()->isProduction() || config('gigly.payments.gateway') !== 'fake') {
            $this->error('Load test data needs a non-production environment with the fake gateway.');

            return self::FAILURE;
        }

        $tokens = [];

        foreach (User::factory()->count((int) $this->option('users'))->freelancer()->create() as $user) {
            $user->forceFill(['api_plan' => 'pro'])->save();
            $user->freelancerProfile()->update(['connects_balance' => 100_000]);
            // Money arrives through the real payment path so reconciliation stays true.
            $payment = $topUp->handle($user->id, Money::of(5_000_000, 'USD'), (string) Str::uuid());
            DB::transaction(fn () => $webhook->apply(new GatewayEventData(
                'load_'.$payment->id, GatewayEventType::PaymentSucceeded, 'payment.succeeded',
                $payment->gateway_reference, null, $payment->amount_minor, $payment->currency,
            )));
            $tokens[] = $user->createToken('k6', ['jobs:read', 'bids:write', 'wallet:read', 'wallet:write'], now()->addDay())->plainTextToken;
        }

        $this->line((string) json_encode(['tokens' => $tokens, 'jobs' => JobPost::query()->open()->where('currency', 'USD')->pluck('id')->all()]));

        return self::SUCCESS;
    }
}
