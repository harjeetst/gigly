<?php

declare(strict_types=1);

use App\Domain\Bidding\Actions\AcceptBid;
use App\Domain\Bidding\Actions\DecideBid;
use App\Domain\Bidding\Actions\SubmitBid;
use App\Domain\Bidding\Actions\UpdateBid;
use App\Domain\Bidding\Data\BidData;
use App\Domain\Bidding\Enums\BidStatus;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Actions\ChangeJobStatus;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Livewire\Bidding\Panel;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function bidData(int $amount = 50_000): BidData
{
    return new BidData($amount, 10, str_repeat('I have done this before. ', 3));
}

function connects(User $user): int
{
    return (int) $user->freelancerProfile()->value('connects_balance');
}

beforeEach(function () {
    $this->job = JobPost::factory()->published()->create();
    $this->freelancer = User::factory()->freelancer()->create();
});

it('submits a bid and spends connects', function () {
    Livewire::actingAs($this->freelancer)->test(Panel::class, ['jobId' => $this->job->id])
        ->set('amount', '500')->set('delivery_days', '7')->set('cover_letter', str_repeat('Happy to help. ', 4))
        ->call('submit')->assertHasNoErrors();

    expect(Bid::query()->value('amount_minor'))->toBe(50_000)
        ->and(connects($this->freelancer))->toBe(58)
        ->and($this->job->fresh()?->bids_count)->toBe(1);
});

it('allows one bid per job and never on your own job', function () {
    app(SubmitBid::class)->handle($this->freelancer, $this->job, bidData());

    expect(fn () => app(SubmitBid::class)->handle($this->freelancer, $this->job, bidData()))->toThrow(DomainRuleException::class)
        ->and(fn () => app(SubmitBid::class)->handle($this->job->client, $this->job, bidData()))->toThrow(DomainRuleException::class)
        ->and(connects($this->freelancer))->toBe(58);
});

it('refuses a bid without enough connects and rolls everything back', function () {
    $this->freelancer->freelancerProfile()->update(['connects_balance' => 1]);

    expect(fn () => app(SubmitBid::class)->handle($this->freelancer, $this->job, bidData()))->toThrow(DomainRuleException::class)
        ->and(Bid::count())->toBe(0);
});

it('refunds connects once when the job is cancelled', function () {
    app(SubmitBid::class)->handle($this->freelancer, $this->job, bidData());

    app(ChangeJobStatus::class)->handle($this->job, JobStatus::Cancelled);

    expect(connects($this->freelancer))->toBe(60);
});

it('requires milestones to add up', function () {
    BidData::fromValidated(['amount' => '100', 'delivery_days' => 3, 'cover_letter' => 'x', 'milestones' => [['title' => 'a', 'amount' => '40']]], 'USD');
})->throws(ValidationException::class);

it('edits only unshortlisted bids and forbids rebidding after withdrawal', function () {
    $bid = app(SubmitBid::class)->handle($this->freelancer, $this->job, bidData());
    app(UpdateBid::class)->handle($bid, bidData(60_000));
    expect($bid->fresh()?->amount_minor)->toBe(60_000);

    app(DecideBid::class)->shortlist($bid);
    expect(fn () => app(UpdateBid::class)->handle($bid, bidData()))->toThrow(DomainRuleException::class);

    app(DecideBid::class)->withdraw($bid);
    expect(fn () => app(SubmitBid::class)->handle($this->freelancer, $this->job, bidData()))->toThrow(DomainRuleException::class);
});

it('creates one contract with proposed milestones, closes the job and rejects the rest', function () {
    $winner = Bid::factory()->create(['job_post_id' => $this->job->id, 'amount_minor' => 30_000, 'milestones' => [
        ['title' => 'Design', 'amount_minor' => 10_000], ['title' => 'Build', 'amount_minor' => 20_000],
    ]]);
    $loser = Bid::factory()->create(['job_post_id' => $this->job->id]);

    $contract = app(AcceptBid::class)->handle($winner);

    expect($contract->milestones()->count())->toBe(2)
        ->and($contract->fee_bps)->toBe(1000)
        ->and($this->job->fresh()?->status)->toBe(JobStatus::Filled)
        ->and($loser->fresh()?->status)->toBe(BidStatus::Rejected)
        ->and(fn () => app(AcceptBid::class)->handle($loser))->toThrow(DomainRuleException::class)
        ->and(fn () => app(SubmitBid::class)->handle($this->freelancer, $this->job, bidData()))->toThrow(DomainRuleException::class)
        ->and(Contract::count())->toBe(1);
});

it('lets only the job owner decide on its bids', function () {
    $bid = Bid::factory()->create(['job_post_id' => $this->job->id]);
    $stranger = User::factory()->client()->create();

    expect($stranger->can('decide', $bid->load('jobPost')))->toBeFalse()
        ->and($bid->freelancer->can('decide', $bid))->toBeFalse()
        ->and($this->job->client->can('decide', $bid))->toBeTrue()
        ->and($stranger->can('view', $bid))->toBeFalse();

    // A bid id belonging to another job is not reachable through this job's panel.
    $foreign = Bid::factory()->create();
    Livewire::actingAs($this->job->client)->test(Panel::class, ['jobId' => $this->job->id])->call('accept', $foreign->id)->assertNotFound();
});
