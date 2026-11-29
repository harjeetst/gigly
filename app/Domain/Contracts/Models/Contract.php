<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Models;

use App\Domain\Contracts\Enums\ContractStatus;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Concerns\TransitionsState;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read User $client
 * @property-read User $freelancer
 */
class Contract extends Model
{
    use TransitionsState;

    protected $guarded = ['*'];

    protected $attributes = ['status' => 'pending_funding', 'completed_at' => null];

    protected function casts(): array
    {
        return ['status' => ContractStatus::class, 'total_minor' => 'integer', 'fee_bps' => 'integer', 'completed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /** @return BelongsTo<User, $this> */
    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }

    /** @return BelongsTo<JobPost, $this> */
    public function jobPost(): BelongsTo
    {
        return $this->belongsTo(JobPost::class)->withTrashed();
    }

    /** @return HasMany<Milestone, $this> */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('position');
    }

    /** @param  Builder<$this>  $query */
    public function scopeForUser(Builder $query, int $userId): void
    {
        $query->where(fn (Builder $q) => $q->where('client_id', $userId)->orWhere('freelancer_id', $userId));
    }

    public function isParty(User $user): bool
    {
        return $user->id === $this->client_id || $user->id === $this->freelancer_id;
    }

    public function money(): Money
    {
        return Money::of($this->total_minor, $this->currency);
    }
}
