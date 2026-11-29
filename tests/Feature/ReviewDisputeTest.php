<?php

declare(strict_types=1);

use App\Domain\Contracts\Actions\ReleaseMilestone;
use App\Domain\Contracts\Actions\SubmitWork;
use App\Domain\Contracts\Enums\ContractStatus;
use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Sagas\MilestoneFundingSaga;
use App\Domain\Disputes\Actions\OpenDispute;
use App\Domain\Disputes\Actions\ResolveDispute;
use App\Domain\Disputes\Enums\DisputeOutcome;
use App\Domain\Disputes\Models\Dispute;
use App\Domain\Identity\Models\User;
use App\Domain\Reviews\Actions\SubmitReview;
use App\Domain\Reviews\Models\Review;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Wallet\Enums\AccountType;
use App\Domain\Wallet\Services\Reconciler;
use App\Livewire\Disputes\Show;
use Livewire\Livewire;

beforeEach(function () {
    $this->contract = contractFor(50_000);
    $this->milestone = $this->contract->milestones->first();
    $this->client = $this->contract->client;
    $this->freelancer = $this->contract->freelancer;
    $this->admin = User::factory()->admin()->create();
    fund($this->client, 50_000);
    app(MilestoneFundingSaga::class)->start($this->milestone);
});

function dispute($test): Dispute
{
    return app(OpenDispute::class)->handle($test->milestone, $test->client, str_repeat('The work is incomplete. ', 3));
}

function complete($test): void
{
    app(SubmitWork::class)->handle($test->milestone, $test->freelancer, 'Done');
    app(ReleaseMilestone::class)->handle($test->milestone);
}

it('freezes the money while disputed', function () {
    app(SubmitWork::class)->handle($this->milestone, $this->freelancer, 'Done');
    dispute($this);

    $this->travel(30)->days();
    $this->artisan('gigly:auto-release')->assertSuccessful();

    expect($this->contract->fresh()?->status)->toBe(ContractStatus::Disputed)
        ->and(fn () => app(ReleaseMilestone::class)->handle($this->milestone))->toThrow(DomainRuleException::class)
        ->and(fn () => dispute($this))->toThrow(DomainRuleException::class)
        ->and(balanceOf($this->client, AccountType::Escrow))->toBe(50_000);
});

it('posts the right entries for each outcome', function (DisputeOutcome $outcome, int $share, int $freelancer, int $client, int $fee, MilestoneStatus $status, ContractStatus $contract) {
    $dispute = dispute($this);

    app(ResolveDispute::class)->handle($dispute, $this->admin, $outcome, 'Reviewed the evidence', $share);

    externalTotals(['USD' => 50_000]);
    expect(balanceOf($this->freelancer, AccountType::Available))->toBe($freelancer)
        ->and(balanceOf($this->client, AccountType::Available))->toBe($client)
        ->and(balanceOf(null, AccountType::PlatformFees))->toBe($fee)
        ->and(balanceOf($this->client, AccountType::Escrow))->toBe(0)
        ->and($this->milestone->fresh()?->status)->toBe($status)
        ->and($this->contract->fresh()?->status)->toBe($contract)
        ->and(app(Reconciler::class)->check())->toBe([])
        ->and(fn () => app(ResolveDispute::class)->handle($dispute, $this->admin, $outcome, 'again', $share))->toThrow(DomainRuleException::class);
})->with([
    'release' => [DisputeOutcome::Release, 0, 45_000, 0, 5_000, MilestoneStatus::Released, ContractStatus::Completed],
    'refund' => [DisputeOutcome::Refund, 0, 0, 50_000, 0, MilestoneStatus::Refunded, ContractStatus::Cancelled],
    'split' => [DisputeOutcome::Split, 30_000, 27_000, 20_000, 3_000, MilestoneStatus::Split, ContractStatus::Completed],
]);

it('restricts who can resolve', function () {
    $dispute = dispute($this);

    expect(fn () => app(ResolveDispute::class)->handle($dispute, $this->client, DisputeOutcome::Refund, 'mine'))->toThrow(DomainRuleException::class);
    Livewire::actingAs($this->freelancer)->test(Show::class, ['dispute' => $dispute])
        ->set('outcome', 'release')->set('note', 'Pay me please now')->call('resolve')->assertForbidden();
    $this->actingAs(User::factory()->create())->get("/disputes/{$dispute->id}")->assertForbidden();
    $this->actingAs($this->admin)->get("/disputes/{$dispute->id}")->assertOk();
});

it('keeps reviews blind until both sides write, then aggregates', function () {
    complete($this);
    $contract = $this->contract->fresh();

    app(SubmitReview::class)->handle($contract, $this->client, 4, 'Solid work overall');
    expect(Review::query()->published()->count())->toBe(0);

    app(SubmitReview::class)->handle($contract, $this->freelancer, 5, 'Great client to work with');

    $profile = $this->freelancer->freelancerProfile()->first();
    expect(Review::query()->published()->count())->toBe(2)
        ->and($profile?->rating_avg)->toBe(4.0)
        ->and($profile?->success_score)->toBe(100)
        ->and($this->client->clientProfile()->first()?->rating_avg)->toBe(5.0);
    $this->get("/freelancers/{$this->freelancer->id}")->assertSee('Solid work overall');
});

it('blocks review abuse', function () {
    $review = fn (User $user) => app(SubmitReview::class)->handle($this->contract->fresh(), $user, 5, 'Nice nice nice');

    expect(fn () => $review($this->client))->toThrow(DomainRuleException::class, 'completed');
    complete($this);
    expect(fn () => $review(User::factory()->create()))->toThrow(DomainRuleException::class);
    $review($this->client);
    expect(fn () => $review($this->client))->toThrow(DomainRuleException::class, 'already');
    $this->travel(31)->days();
    expect(fn () => $review($this->freelancer))->toThrow(DomainRuleException::class, 'window');

    $this->artisan('gigly:publish-reviews')->assertSuccessful();
    expect(Review::query()->published()->count())->toBe(1);
});
