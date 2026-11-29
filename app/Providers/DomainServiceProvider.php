<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Identity\Contracts\KycProvider;
use App\Domain\Identity\Models\KycVerification;
use App\Domain\Identity\Models\PortfolioItem;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Services\FakeKycProvider;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Jobs\Policies\JobPostPolicy;
use App\Domain\Jobs\Search\DatabaseJobSearch;
use App\Domain\Jobs\Search\JobSearch;
use App\Domain\Jobs\Search\MeilisearchJobSearch;
use App\Domain\Shared\Contracts\VirusScanner;
use App\Domain\Shared\Models\StoredFile;
use App\Domain\Shared\Services\SignatureVirusScanner;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Meilisearch\Client;

/** Binds module interfaces and registers cross-module wiring. */
class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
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
            'kyc_verification' => KycVerification::class,
            'portfolio_item' => PortfolioItem::class,
            'file' => StoredFile::class,
        ]);

        Gate::policy(JobPost::class, JobPostPolicy::class);

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(20)->by((string) $request->ip()));
    }
}
