<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Bidding\Actions\AcceptBid;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Contracts\Actions\ReleaseMilestone;
use App\Domain\Contracts\Actions\SubmitWork;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Contracts\Sagas\MilestoneFundingSaga;
use App\Domain\Disputes\Actions\OpenDispute;
use App\Domain\Identity\Actions\SubmitKyc;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\Category;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Messaging\Actions\SendMessage;
use App\Domain\Messaging\Actions\StartConversation;
use App\Domain\Payments\Actions\CreateTopUp;
use App\Domain\Payments\Data\GatewayEventData;
use App\Domain\Payments\Enums\GatewayEventType;
use App\Domain\Payments\Services\ProcessWebhook;
use App\Domain\Reviews\Actions\SubmitReview;
use App\Domain\Shared\Jobs\RelayOutbox;
use App\Domain\Shared\Models\OutboxMessage;
use App\Domain\Shared\Models\Skill;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Actions\RequestPayout;
use App\Domain\Wallet\Models\Wallet;
use Illuminate\Bus\UniqueLock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Realistic demo data. Money moves only through the real actions, so the seeded ledger reconciles.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Password123!';

    private const VERBS = ['Build', 'Redesign', 'Improve', 'Migrate', 'Audit', 'Create', 'Automate', 'Fix'];

    private const THINGS = ['a booking platform', 'our company website', 'an online store', 'a reporting dashboard', 'the onboarding flow', 'a mobile app', 'our content pipeline', 'a payment integration', 'the marketing funnel', 'an internal tool'];

    public function run(): void
    {
        // Seeding must not send mail or queue work.
        config(['queue.default' => 'null', 'scout.driver' => 'null', 'broadcasting.default' => 'null']);

        [$categories, $skills] = $this->taxonomy();

        $admin = $this->person('Asha Admin', 'admin@gigly.test', 'admin');
        $client = $this->person('Casey Client', 'client@gigly.test', 'client');
        $freelancer = $this->person('Farah Freelancer', 'freelancer@gigly.test', 'freelancer');

        $clients = User::factory()->count(19)->client()->create()->prepend($client);
        $freelancers = User::factory()->count(55)->freelancer()->create()->prepend($freelancer);

        $this->profiles($clients, $freelancers, $skills);
        $jobs = $this->jobs($clients, $categories, $skills, $client);
        $this->bids($jobs, $freelancers, $freelancer);
        $this->contracts($jobs, $client, $freelancer);
        $this->extras($client, $freelancer, $freelancers);

        // History is already reflected in the data; do not replay it as notifications.
        OutboxMessage::query()->whereNull('published_at')->update(['published_at' => now()]);
        // The relay jobs were discarded above, so free their uniqueness lock or real events would wait for it to expire.
        (new UniqueLock(Cache::store()))->release(new RelayOutbox);

        $this->command?->info('Demo logins (password '.self::PASSWORD.'): admin@gigly.test, client@gigly.test, freelancer@gigly.test');
    }

    private function person(string $name, string $email, string $role): User
    {
        return User::factory()->{$role}()->create(['name' => $name, 'email' => $email, 'password' => self::PASSWORD]);
    }

    /** @return array{0: array<string, Category>, 1: array<string, list<int>>} */
    private function taxonomy(): array
    {
        $this->call(TaxonomySeeder::class);
        $categories = [];
        $skills = [];

        foreach (TaxonomySeeder::CATEGORIES as $name => $names) {
            $categories[$name] = Category::query()->where('name', $name)->firstOrFail();
            $skills[$name] = array_values(Skill::query()->whereIn('name', $names)->pluck('id')->all());
        }

        return [$categories, $skills];
    }

    /**
     * @param  Collection<int, User>  $clients
     * @param  Collection<int, User>  $freelancers
     * @param  array<string, list<int>>  $skills
     */
    private function profiles($clients, $freelancers, array $skills): void
    {
        foreach ($clients as $user) {
            $user->clientProfile()->update(['company_name' => fake()->company(), 'country' => fake()->country(), 'about' => fake()->paragraph()]);
        }

        foreach ($freelancers as $user) {
            $area = (string) array_rand($skills);
            $user->freelancerProfile()->update([
                'headline' => "{$area} specialist",
                'bio' => fake()->paragraphs(2, true),
                'hourly_rate_minor' => fake()->numberBetween(15, 150) * 100,
                'country' => fake()->country(),
            ]);
            $user->skills()->sync(fake()->randomElements($skills[$area], min(3, count($skills[$area]))));
            $user->portfolioItems()->create(['title' => "Recent {$area} project", 'description' => fake()->sentence(12)]);
            $user->workExperiences()->create(['title' => "{$area} consultant", 'company' => fake()->company(), 'started_on' => now()->subYears(fake()->numberBetween(1, 8))]);
        }
    }

    /**
     * @param  Collection<int, User>  $clients
     * @param  array<string, Category>  $categories
     * @param  array<string, list<int>>  $skills
     * @return Collection<int, JobPost>
     */
    private function jobs($clients, array $categories, array $skills, User $demoClient)
    {
        return collect(range(1, 220))->map(function (int $i) use ($clients, $categories, $skills, $demoClient) {
            $area = (string) array_rand($categories);
            $min = fake()->numberBetween(2, 80) * 10_000;
            $owner = $i <= 15 ? $demoClient : $clients->random();

            $job = JobPost::factory()->published()->create([
                'client_id' => $owner->id,
                'category_id' => $categories[$area]->id,
                'title' => $title = self::VERBS[array_rand(self::VERBS)].' '.self::THINGS[array_rand(self::THINGS)]." ({$area})",
                'slug' => Str::slug($title).'-'.Str::lower(Str::random(8)),
                'description' => "We are looking for help from a {$area} specialist.\n\n".implode("\n\n", (array) fake()->paragraphs(3)),
                'budget_min_minor' => $min,
                'budget_max_minor' => $min * 2,
                'status' => $i > 210 ? JobStatus::Draft : JobStatus::Published,
                'published_at' => $i > 210 ? null : now()->subMinutes(fake()->numberBetween(10, 40_000)),
            ]);
            $job->skills()->sync(fake()->randomElements($skills[$area], 2));

            return $job;
        });
    }

    /**
     * @param  Collection<int, JobPost>  $jobs
     * @param  Collection<int, User>  $freelancers
     */
    private function bids($jobs, $freelancers, User $demoFreelancer): void
    {
        foreach ($jobs->where('status', JobStatus::Published)->values() as $index => $job) {
            $bidders = $freelancers->slice(1)->random(3);

            if ($index < 12 || $index % 15 === 0) {
                $bidders = $bidders->prepend($demoFreelancer);
            }

            foreach ($bidders as $bidder) {
                Bid::factory()->create([
                    'job_post_id' => $job->id,
                    'freelancer_id' => $bidder->id,
                    'amount_minor' => fake()->numberBetween($job->budget_min_minor, $job->budget_max_minor),
                    'cover_letter' => 'I have delivered similar work before. '.fake()->paragraph(),
                ]);
            }

            $job->forceFill(['bids_count' => $bidders->count()])->save();
        }
    }

    /** @param  Collection<int, JobPost>  $jobs */
    private function contracts($jobs, User $demoClient, User $demoFreelancer): void
    {
        $accept = app(AcceptBid::class);
        $chosen = $jobs->where('client_id', $demoClient->id)->take(6)->merge($jobs->where('client_id', '!=', $demoClient->id)->take(24))->values();

        foreach ($chosen as $index => $job) {
            $bid = Bid::query()->where('job_post_id', $job->id)
                ->orderByRaw('freelancer_id = ? DESC', [$demoFreelancer->id])->firstOrFail();
            $contract = $accept->handle($bid);
            $this->progress($contract, $index);
        }
    }

    /** Leaves contracts spread across every stage of their life. */
    private function progress(Contract $contract, int $index): void
    {
        $stage = $index % 6; // 0 unfunded, 1 funded, 2 in review, 3 disputed, 4 and 5 completed
        if ($stage === 0) {
            return;
        }

        $milestone = Milestone::query()->where('contract_id', $contract->id)->firstOrFail();
        $this->pay($contract->client, Money::of($milestone->amount_minor + 20_000, $milestone->currency));
        app(MilestoneFundingSaga::class)->start($milestone);

        if ($stage === 1) {
            return;
        }

        app(SubmitWork::class)->handle($milestone, $contract->freelancer, 'The deliverables are ready for your review.');

        if ($stage === 3) {
            app(OpenDispute::class)->handle($milestone->refresh(), $contract->client, 'The delivery is missing several items that we agreed on in the job description.');
        }

        if ($stage >= 4) {
            app(ReleaseMilestone::class)->handle($milestone);
            $contract->refresh();
            app(SubmitReview::class)->handle($contract, $contract->client, fake()->numberBetween(4, 5), 'Clear communication and solid delivery.');
            app(SubmitReview::class)->handle($contract, $contract->freelancer, 5, 'A well organised client who pays promptly.');
        }
    }

    private function pay(User $user, Money $amount): void
    {
        $payment = app(CreateTopUp::class)->handle($user->id, $amount, (string) Str::uuid());

        DB::transaction(fn () => app(ProcessWebhook::class)->apply(new GatewayEventData(
            id: 'seed_'.$payment->id,
            type: GatewayEventType::PaymentSucceeded,
            rawType: 'payment.succeeded',
            reference: $payment->gateway_reference,
            amountMinor: $payment->amount_minor,
            currency: $payment->currency,
        )));
    }

    /** @param  Collection<int, User>  $freelancers */
    private function extras(User $client, User $freelancer, $freelancers): void
    {
        Wallet::for($client->id);
        $this->pay($client, Money::of(500_000, 'USD'));
        $this->pay($freelancer, Money::of(30_000, 'USD'));
        app(RequestPayout::class)->handle($freelancer, Money::of(10_000, 'USD'), 'DE89 3704 0044 0532 0130 00', 'seed');

        foreach ($freelancers->slice(1, 3) as $applicant) {
            app(SubmitKyc::class)->handle($applicant, 'passport', 'P'.fake()->numerify('########'));
        }

        $contract = Contract::query()->where('client_id', $client->id)->where('freelancer_id', $freelancer->id)->first();

        if ($contract) {
            $thread = app(StartConversation::class)->handle($client, $contract->jobPost()->firstOrFail(), $freelancer);
            app(SendMessage::class)->handle($thread, $client, 'Hi! Looking forward to working together.');
            app(SendMessage::class)->handle($thread, $freelancer, 'Thanks. I will share a first draft this week.');
        }
    }
}
