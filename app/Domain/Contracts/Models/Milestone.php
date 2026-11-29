<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Models;

use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Shared\Concerns\TransitionsState;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property-read Contract $contract */
class Milestone extends Model
{
    use TransitionsState;

    protected $guarded = ['*'];

    protected $attributes = ['status' => 'pending', 'funded_at' => null, 'submitted_at' => null, 'auto_release_at' => null, 'settled_at' => null];

    protected function casts(): array
    {
        return [
            'status' => MilestoneStatus::class,
            'amount_minor' => 'integer',
            'position' => 'integer',
            'funded_at' => 'datetime',
            'submitted_at' => 'datetime',
            'auto_release_at' => 'datetime',
            'settled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Contract, $this> */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    /** @return HasMany<MilestoneSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(MilestoneSubmission::class)->latest('id');
    }

    public function money(): Money
    {
        return Money::of($this->amount_minor, $this->currency);
    }
}
