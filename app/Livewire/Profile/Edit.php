<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Domain\Identity\Actions\AssignMarketplaceRoles;
use App\Domain\Identity\Enums\Availability;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Models\Skill;
use App\Domain\Shared\ValueObjects\Money;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Edit extends Component
{
    use Toasts;

    /** @var array<string, string|null> */
    public array $freelancer = ['headline' => '', 'bio' => '', 'hourly_rate' => '', 'availability' => 'available', 'country' => ''];

    /** @var array<string, string|null> */
    public array $client = ['company_name' => '', 'website' => '', 'about' => '', 'country' => ''];

    /** @var list<int|string> */
    public array $skillIds = [];

    /** @var array<string, string> */
    public array $portfolio = ['title' => '', 'url' => '', 'description' => ''];

    /** @var array<string, string> */
    public array $work = ['title' => '', 'company' => '', 'started_on' => '', 'ended_on' => ''];

    public function mount(): void
    {
        $user = $this->currentUser()->load('freelancerProfile', 'clientProfile', 'skills');

        if ($p = $user->freelancerProfile) {
            $this->freelancer = [
                'headline' => $p->headline, 'bio' => $p->bio, 'country' => $p->country, 'availability' => $p->availability->value,
                'hourly_rate' => $p->hourly_rate_minor === null ? '' : Money::of($p->hourly_rate_minor, $p->currency)->toDecimal(),
            ];
        }

        if ($c = $user->clientProfile) {
            $this->client = $c->only(['company_name', 'website', 'about', 'country']);
        }

        $this->skillIds = array_values($user->skills->pluck('id')->all());
    }

    public function saveFreelancer(): void
    {
        $user = $this->currentUser();
        abort_unless($user->isFreelancer(), 403);

        $data = $this->validate([
            'freelancer.headline' => ['nullable', 'string', 'max:150'],
            'freelancer.bio' => ['nullable', 'string', 'max:4000'],
            'freelancer.hourly_rate' => ['nullable', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'freelancer.availability' => ['required', Rule::enum(Availability::class)],
            'freelancer.country' => ['nullable', 'string', 'max:80'],
            'skillIds' => ['array', 'max:20'],
            'skillIds.*' => ['integer', 'exists:skills,id'],
        ]);

        $f = $data['freelancer'];
        $rate = (string) ($f['hourly_rate'] ?? '');
        unset($f['hourly_rate']);

        $user->freelancerProfile()->firstOrFail()->update($f + [
            'hourly_rate_minor' => $rate === '' ? null : Money::fromDecimal($rate, 'USD')->amount,
        ]);
        $user->skills()->sync($data['skillIds'] ?? []);

        $this->toast(__('Freelancer profile saved.'));
    }

    public function saveClient(): void
    {
        $user = $this->currentUser();
        abort_unless($user->isClient(), 403);

        $data = $this->validate([
            'client.company_name' => ['nullable', 'string', 'max:150'],
            'client.website' => ['nullable', 'url:http,https', 'max:255'],
            'client.about' => ['nullable', 'string', 'max:4000'],
            'client.country' => ['nullable', 'string', 'max:80'],
        ]);

        $user->clientProfile()->firstOrFail()->update($data['client']);
        $this->toast(__('Client profile saved.'));
    }

    public function addPortfolio(): void
    {
        abort_unless($this->currentUser()->isFreelancer(), 403);
        $data = $this->validate([
            'portfolio.title' => ['required', 'string', 'max:150'],
            'portfolio.url' => ['nullable', 'url:http,https', 'max:255'],
            'portfolio.description' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->currentUser()->portfolioItems()->create($data['portfolio']);
        $this->reset('portfolio');
        $this->toast(__('Portfolio item added.'));
    }

    public function addWork(): void
    {
        abort_unless($this->currentUser()->isFreelancer(), 403);
        $data = $this->validate([
            'work.title' => ['required', 'string', 'max:150'],
            'work.company' => ['required', 'string', 'max:150'],
            'work.started_on' => ['required', 'date', 'before_or_equal:today'],
            'work.ended_on' => ['nullable', 'date', 'after_or_equal:work.started_on'],
        ]);

        $this->currentUser()->workExperiences()->create(['ended_on' => $data['work']['ended_on'] ?: null] + $data['work']);
        $this->reset('work');
        $this->toast(__('Work history added.'));
    }

    // Deletes are scoped through the relationship so another user's ids are ignored.
    public function removePortfolio(int $id): void
    {
        $this->currentUser()->portfolioItems()->whereKey($id)->delete();
    }

    public function removeWork(int $id): void
    {
        $this->currentUser()->workExperiences()->whereKey($id)->delete();
    }

    public function becomeA(string $role, AssignMarketplaceRoles $assign): void
    {
        $role = Role::from($role);
        abort_if($role === Role::Admin, 403);

        $assign->handle($this->currentUser(), [$role]);
        $this->redirectRoute('profile.edit');
    }

    public function render(): View
    {
        /** @var User $user */
        $user = $this->currentUser()->load('portfolioItems', 'workExperiences', 'roles');

        return view('livewire.profile.edit', ['user' => $user, 'skills' => Skill::options()])->title(__('Profile'));
    }
}
