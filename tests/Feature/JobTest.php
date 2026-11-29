<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Actions\ChangeJobStatus;
use App\Domain\Jobs\Actions\InviteFreelancer;
use App\Domain\Jobs\Actions\UpdateJob;
use App\Domain\Jobs\Data\JobData;
use App\Domain\Jobs\Data\JobSearchCriteria;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Jobs\Events\JobPublished;
use App\Domain\Jobs\Models\Category;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Jobs\Search\DatabaseJobSearch;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Models\OutboxMessage;
use App\Domain\Shared\Models\Skill;
use App\Livewire\Jobs\Browse;
use App\Livewire\Jobs\Form;
use App\Livewire\Jobs\Show;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

function jobForm(array $overrides = []): array
{
    return $overrides + [
        'category_id' => Category::factory()->create()->id,
        'title' => 'Build a booking system',
        'description' => str_repeat('We need a reliable booking system. ', 4),
        'budget_type' => 'fixed', 'budget_min' => '500', 'budget_max' => '900.50', 'currency' => 'USD',
        'experience_level' => 'expert', 'skill_ids' => [Skill::factory()->create()->id], 'deadline' => '',
    ];
}

it('lets a client create and publish a job through the form', function () {
    Event::fake([JobPublished::class]);
    $client = User::factory()->client()->create();
    $form = jobForm();

    Livewire::actingAs($client)->test(Form::class)->set('form', $form)->call('save', true)->assertHasNoErrors();

    $job = JobPost::query()->firstOrFail();
    expect($job->status)->toBe(JobStatus::Published)
        ->and($job->budget_max_minor)->toBe(90050)
        ->and($job->slug)->toStartWith('build-a-booking-system-');
    Event::assertDispatched(JobPublished::class);
});

it('validates budgets and skills', function () {
    Livewire::actingAs(User::factory()->client()->create())->test(Form::class)
        ->set('form', jobForm(['budget_min' => '900', 'budget_max' => '100', 'skill_ids' => []]))
        ->call('save')
        ->assertHasErrors(['form.budget_max', 'form.skill_ids']);
});

it('forbids freelancers and strangers from managing jobs', function () {
    $job = JobPost::factory()->published()->create();

    $this->actingAs(User::factory()->freelancer()->create())->get('/jobs/create')->assertForbidden();
    $this->actingAs(User::factory()->client()->create())->get("/jobs/{$job->slug}/edit")->assertForbidden();
    Livewire::actingAs(User::factory()->client()->create())->test(Show::class, ['job' => $job])
        ->call('setStatus', 'closed')->assertForbidden();
});

it('hides drafts from everyone but the owner', function () {
    $job = JobPost::factory()->create();

    $this->get("/jobs/{$job->slug}")->assertForbidden();
    $this->actingAs($job->client)->get("/jobs/{$job->slug}")->assertOk();
});

it('enforces the job state machine', function () {
    $job = JobPost::factory()->create();
    app(ChangeJobStatus::class)->handle($job, JobStatus::Cancelled);

    expect(fn () => app(ChangeJobStatus::class)->handle($job, JobStatus::Published))->toThrow(DomainRuleException::class);
});

it('detects concurrent edits with the lock version', function () {
    $job = JobPost::factory()->published()->create();
    $data = JobData::fromValidated(jobForm());

    app(UpdateJob::class)->handle($job, $data, 0);

    expect(fn () => app(UpdateJob::class)->handle($job, $data, 0))->toThrow(DomainRuleException::class);
});

it('filters and cursor-paginates published jobs only', function () {
    $jobs = JobPost::factory()->published()->count(5)->create();
    JobPost::factory()->create();
    $search = app(DatabaseJobSearch::class);

    $first = $search->search(new JobSearchCriteria(perPage: 3));
    $second = $search->search(new JobSearchCriteria(perPage: 3, cursor: $first->nextCursor));

    expect($first->items)->toHaveCount(3)
        ->and($second->items)->toHaveCount(2)
        ->and($second->nextCursor)->toBeNull()
        ->and($first->items->pluck('id')->intersect($second->items->pluck('id')))->toBeEmpty();

    $target = $jobs->first();
    $filtered = $search->search(new JobSearchCriteria(categoryId: $target->category_id));
    expect($filtered->items->pluck('id')->all())->toBe([$target->id]);
});

it('renders the browse page without lazy loading and toggles saved jobs', function () {
    JobPost::factory()->published()->count(3)->create()->each(fn (JobPost $j) => $j->skills()->attach(Skill::factory()->create()));
    $user = User::factory()->freelancer()->create();
    $id = JobPost::query()->value('id');

    Livewire::actingAs($user)->test(Browse::class)->assertOk()->call('toggleSave', $id);
    $this->assertDatabaseHas('saved_jobs', ['user_id' => $user->id, 'job_post_id' => $id]);
    $this->actingAs($user)->get('/my-jobs')->assertOk();
    $this->get('/jobs')->assertOk();
});

it('invites a freelancer once', function () {
    $job = JobPost::factory()->published()->create();
    $freelancer = User::factory()->freelancer()->create();

    app(InviteFreelancer::class)->handle($job, $freelancer);
    app(InviteFreelancer::class)->handle($job, $freelancer);

    expect($job->invitations()->count())->toBe(1)
        ->and(OutboxMessage::query()->where('event_class', 'like', '%FreelancerInvited')->count())->toBe(1);
});

it('closes jobs past their deadline', function () {
    $stale = JobPost::factory()->published()->create(['deadline' => today()->subDay()]);

    $this->artisan('gigly:close-stale-jobs')->assertSuccessful();

    expect($stale->fresh()?->status)->toBe(JobStatus::Closed);
});
