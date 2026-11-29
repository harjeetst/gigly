<?php

declare(strict_types=1);

use App\Domain\Contracts\Actions\AddMilestone;
use App\Domain\Contracts\Actions\CancelContract;
use App\Domain\Contracts\Actions\ReleaseMilestone;
use App\Domain\Contracts\Actions\RequestRevision;
use App\Domain\Contracts\Actions\SubmitWork;
use App\Domain\Contracts\Enums\ContractStatus;
use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Sagas\MilestoneFundingSaga;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Wallet\Enums\AccountType;
use App\Livewire\Contracts\Show;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');
    $this->contract = contractFor(50_000);
    $this->milestone = $this->contract->milestones->first();
    $this->client = $this->contract->client;
    $this->freelancer = $this->contract->freelancer;
    fund($this->client, 60_000);
});

function fundMilestone($milestone): void
{
    expect(app(MilestoneFundingSaga::class)->start($milestone->fresh()))->toBeNull();
}

function submitWork($test): void
{
    app(SubmitWork::class)->handle($test->milestone, $test->freelancer, 'Done');
}

it('runs the full lifecycle from funding to completion', function () {
    fundMilestone($this->milestone);
    expect($this->contract->fresh()?->status)->toBe(ContractStatus::Active)
        ->and(balanceOf($this->client, AccountType::Escrow))->toBe(50_000);

    submitWork($this);
    expect($this->contract->fresh()?->status)->toBe(ContractStatus::InReview);

    app(RequestRevision::class)->handle($this->milestone, 'Please fix the header');
    expect($this->contract->fresh()?->status)->toBe(ContractStatus::Active)
        ->and($this->milestone->fresh()?->auto_release_at)->toBeNull();

    submitWork($this);
    app(ReleaseMilestone::class)->handle($this->milestone);
    app(ReleaseMilestone::class)->handle($this->milestone);

    expect($this->contract->fresh()?->status)->toBe(ContractStatus::Completed)
        ->and(balanceOf($this->freelancer, AccountType::Available))->toBe(45_000)
        ->and(balanceOf(null, AccountType::PlatformFees))->toBe(5_000)
        ->and(balanceOf($this->client, AccountType::Escrow))->toBe(0);
});

it('does not release work that was never submitted', function () {
    fundMilestone($this->milestone);

    expect(fn () => app(ReleaseMilestone::class)->handle($this->milestone))->toThrow(DomainRuleException::class)
        ->and(balanceOf($this->client, AccountType::Escrow))->toBe(50_000);
});

it('auto-releases only after the review window', function () {
    fundMilestone($this->milestone);
    submitWork($this);

    $this->artisan('gigly:auto-release')->assertSuccessful();
    expect($this->milestone->fresh()?->status)->toBe(MilestoneStatus::Submitted);

    $this->travel(8)->days();
    $this->artisan('gigly:auto-release')->assertSuccessful();

    expect($this->milestone->fresh()?->status)->toBe(MilestoneStatus::Released)
        ->and(balanceOf($this->freelancer, AccountType::Available))->toBe(45_000);
});

it('stays open while another milestone is unfunded', function () {
    app(AddMilestone::class)->handle($this->contract, 'Phase two', usd(5_000));
    fundMilestone($this->milestone);
    submitWork($this);
    app(ReleaseMilestone::class)->handle($this->milestone);

    expect($this->contract->fresh()?->status)->toBe(ContractStatus::Active)
        ->and($this->contract->fresh()?->total_minor)->toBe(55_000);
});

it('only lets the freelancer cancel once money is in escrow, refunding the client', function () {
    fundMilestone($this->milestone);

    expect(fn () => app(CancelContract::class)->handle($this->contract, $this->client))->toThrow(DomainRuleException::class);

    app(CancelContract::class)->handle($this->contract, $this->freelancer);

    expect($this->contract->fresh()?->status)->toBe(ContractStatus::Cancelled)
        ->and(balanceOf($this->client, AccountType::Available))->toBe(60_000)
        ->and(fn () => app(MilestoneFundingSaga::class)->start($this->milestone->fresh()))->toThrow(DomainRuleException::class);
});

it('serves deliverables only to the contract parties through signed URLs', function () {
    fundMilestone($this->milestone);
    $submission = app(SubmitWork::class)->handle($this->milestone, $this->freelancer, 'Done', [UploadedFile::fake()->createWithContent('work.txt', 'hello')]);
    $file = $submission->files()->firstOrFail();

    $this->actingAs($this->client)->get($file->url())->assertOk();
    $this->actingAs(User::factory()->client()->create())->get($file->url())->assertForbidden();
    $this->actingAs($this->client)->get("/files/{$file->id}")->assertForbidden();
});

it('quarantines files flagged by the virus scanner', function () {
    fundMilestone($this->milestone);
    $submission = app(SubmitWork::class)->handle($this->milestone, $this->freelancer, 'Done', [
        UploadedFile::fake()->createWithContent('virus.txt', 'X5O!P%@AP EICAR-STANDARD-ANTIVIRUS-TEST-FILE'),
    ]);

    $this->actingAs($this->client)->get($submission->files()->firstOrFail()->url())->assertStatus(423);
});

it('enforces roles in the workspace', function () {
    $this->actingAs(User::factory()->client()->create())->get("/contracts/{$this->contract->id}")->assertForbidden();
    $this->actingAs($this->client)->get("/contracts/{$this->contract->id}")->assertOk();
    $this->actingAs($this->freelancer)->get('/contracts')->assertOk();

    Livewire::actingAs($this->freelancer)->test(Show::class, ['contract' => $this->contract])->call('approve', $this->milestone->id)->assertForbidden();
    Livewire::actingAs($this->freelancer)->test(Show::class, ['contract' => $this->contract])->call('fund', $this->milestone->id)->assertForbidden();
    Livewire::actingAs($this->client)->test(Show::class, ['contract' => $this->contract])->call('fund', $this->milestone->id)->assertHasNoErrors();

    $foreign = contractFor()->milestones->first();
    Livewire::actingAs($this->client)->test(Show::class, ['contract' => $this->contract])->call('approve', $foreign->id)->assertNotFound();
});
