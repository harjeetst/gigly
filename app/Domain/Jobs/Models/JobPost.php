<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Enums\BudgetType;
use App\Domain\Jobs\Enums\ExperienceLevel;
use App\Domain\Jobs\Enums\JobStatus;
use App\Domain\Shared\Concerns\TransitionsState;
use App\Domain\Shared\Contracts\GuardsFiles;
use App\Domain\Shared\Models\Skill;
use App\Domain\Shared\Models\StoredFile;
use App\Domain\Shared\ValueObjects\Money;
use Database\Factories\JobPostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

class JobPost extends Model implements GuardsFiles
{
    /** @use HasFactory<JobPostFactory> */
    use HasFactory, Searchable, SoftDeletes, TransitionsState;

    // Ownership, status and counters are set by actions, never by request input.
    protected $fillable = ['category_id', 'title', 'description', 'budget_type', 'budget_min_minor', 'budget_max_minor', 'currency', 'experience_level', 'deadline'];

    protected $attributes = ['status' => 'draft', 'currency' => 'USD', 'lock_version' => 0, 'bids_count' => 0, 'published_at' => null, 'deadline' => null, 'deleted_at' => null];

    protected function casts(): array
    {
        return [
            'status' => JobStatus::class,
            'budget_type' => BudgetType::class,
            'experience_level' => ExperienceLevel::class,
            'budget_min_minor' => 'integer',
            'budget_max_minor' => 'integer',
            'deadline' => 'date',
            'published_at' => 'datetime',
            'lock_version' => 'integer',
            'bids_count' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected static function newFactory(): JobPostFactory
    {
        return JobPostFactory::new();
    }

    /** @return BelongsTo<User, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsToMany<Skill, $this> */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class);
    }

    /** @return HasMany<JobInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(JobInvitation::class);
    }

    /** @return MorphMany<StoredFile, $this> */
    public function files(): MorphMany
    {
        return $this->morphMany(StoredFile::class, 'attachable');
    }

    /** @param  Builder<$this>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', JobStatus::Published);
    }

    public function budgetLabel(): string
    {
        $range = Money::of($this->budget_min_minor, $this->currency)->format().' – '.Money::of($this->budget_max_minor, $this->currency)->format();

        return $this->budget_type === BudgetType::Hourly ? $range.' / '.__('hr') : $range;
    }

    public function allowsFileAccess(User $user): bool
    {
        return $this->client_id === $user->id || $this->status === JobStatus::Published;
    }

    public function shouldBeSearchable(): bool
    {
        return $this->status === JobStatus::Published && ! $this->trashed();
    }

    /** @return array<string, mixed> */
    public function toSearchableArray(): array
    {
        $this->loadMissing('skills');

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category_id' => $this->category_id,
            'skill_ids' => $this->skills->pluck('id')->all(),
            'skills' => $this->skills->pluck('name')->all(),
            'budget_type' => $this->budget_type->value,
            'budget_min_minor' => $this->budget_min_minor,
            'budget_max_minor' => $this->budget_max_minor,
            'experience_level' => $this->experience_level->value,
            'published_at' => $this->published_at?->getTimestamp(),
        ];
    }

    /**
     * @param  Collection<int, static>  $models
     * @return Collection<int, static>
     */
    public function makeSearchableUsing($models)
    {
        return $models->load('skills');
    }
}
