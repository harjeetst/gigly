<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Bidding\Listeners\RefundConnectsForCancelledJob;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Bidding\Policies\BidPolicy;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Contracts\Models\MilestoneSubmission;
use App\Domain\Contracts\Policies\ContractPolicy;
use App\Domain\Disputes\Models\Dispute;
use App\Domain\Disputes\Policies\DisputePolicy;
use App\Domain\Identity\Contracts\KycProvider;
use App\Domain\Identity\Models\KycVerification;
use App\Domain\Identity\Models\PortfolioItem;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Services\FakeKycProvider;
use App\Domain\Jobs\Events\JobCancelled;
use App\Domain\Jobs\Events\JobPublished;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Jobs\Policies\JobPostPolicy;
use App\Domain\Jobs\Search\DatabaseJobSearch;
use App\Domain\Jobs\Search\JobSearch;
use App\Domain\Jobs\Search\MeilisearchJobSearch;
use App\Domain\Messaging\Models\Conversation;
use App\Domain\Messaging\Models\Message;
use App\Domain\Messaging\Policies\ConversationPolicy;
use App\Domain\Notifications\Listeners\NotifyAudience;
use App\Domain\Notifications\Support\Catalog;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\Refund;
use App\Domain\Reviews\Models\Review;
use App\Domain\Shared\Contracts\VirusScanner;
use App\Domain\Shared\Models\Setting;
use App\Domain\Shared\Models\StoredFile;
use App\Domain\Shared\Services\SignatureVirusScanner;
use App\Domain\Wallet\Models\LedgerTransaction;
use App\Domain\Wallet\Models\PayoutRequest;
use App\Domain\Wallet\Models\Wallet;
use App\Domain\Webhooks\Listeners\QueueClientWebhooks;
use App\Domain\Webhooks\Models\WebhookEndpoint;
use App\Domain\Webhooks\Services\UrlGuard;
use Illuminate\Auth\Events\Registered;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;
use Meilisearch\Client;

/** Binds module interfaces and registers cross-module wiring. */
class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UrlGuard::class, fn () => new UrlGuard);
        $this->app->bind(KycProvider::class, FakeKycProvider::class);
        $this->app->bind(VirusScanner::class, SignatureVirusScanner::class);

        $this->app->bind(JobSearch::class, fn (Application $app) => config('scout.driver') === 'meilisearch'
            ? new MeilisearchJobSearch(new Client((string) config('scout.meilisearch.host'), config('scout.meilisearch.key')), $app->make(DatabaseJobSearch::class))
            : $app->make(DatabaseJobSearch::class));
    }

    public function boot(): void
    {
        // Stable aliases in polymorphic columns, independent of class names.
        Relation::enforceMorphMap([
            'user' => User::class,
            'job_post' => JobPost::class,
            'webhook_endpoint' => WebhookEndpoint::class,
            'dispute' => Dispute::class,
            'review' => Review::class,
            'conversation' => Conversation::class,
            'message' => Message::class,
            'payment' => Payment::class,
            'refund' => Refund::class,
            'bid' => Bid::class,
            'contract' => Contract::class,
            'milestone' => Milestone::class,
            'milestone_submission' => MilestoneSubmission::class,
            'ledger_transaction' => LedgerTransaction::class,
            'payout_request' => PayoutRequest::class,
            'kyc_verification' => KycVerification::class,
            'portfolio_item' => PortfolioItem::class,
            'file' => StoredFile::class,
        ]);

        Gate::policy(JobPost::class, JobPostPolicy::class);
        Gate::policy(Bid::class, BidPolicy::class);
        Gate::policy(Contract::class, ContractPolicy::class);

        Gate::policy(Conversation::class, ConversationPolicy::class);
        Gate::policy(Dispute::class, DisputePolicy::class);

        Event::listen(JobCancelled::class, RefundConnectsForCancelledJob::class);

        // Explicit invalidation: the landing cache is dropped when the set of open jobs changes.
        Event::listen([JobPublished::class, JobCancelled::class], fn () => Cache::tags(['landing'])->flush());

        foreach (array_keys(Catalog::all()) as $event) {
            Event::listen($event, NotifyAudience::class);
        }

        // Global switches managed in the admin panel; on unless turned off.
        foreach (['milestone-proposals', 'client-webhooks'] as $flag) {
            Feature::define($flag, fn () => Setting::int("feature:{$flag}", 1) === 1);
        }

        Event::listen(Registered::class, function (Registered $event) {
            if ($event->user instanceof User) {
                Wallet::for($event->user->id);
            }
        });

        RateLimiter::for('api', function (Request $request) {
            $user = $request->user();
            $plan = $user instanceof User ? $user->api_plan : 'free';

            return Limit::perMinute((int) config("gigly.api_rate_limits.{$plan}", 60))->by($user instanceof User ? "u{$user->id}" : (string) $request->ip());
        });

        // The API documentation is public.
        Gate::define('viewApiDocs', fn (?User $user = null) => true);

        foreach (array_keys(Catalog::all()) as $event) {
            Event::listen($event, QueueClientWebhooks::class);
        }

        // Per address, and per targeted account so a distributed attack is slowed too.
        RateLimiter::for('auth', fn (Request $request) => array_filter([
            Limit::perMinute(20)->by((string) $request->ip()),
            is_string($email = $request->input('email')) ? Limit::perMinute(10)->by('email:'.strtolower($email)) : null,
        ]));
    }
}
