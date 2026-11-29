<?php

declare(strict_types=1);

namespace App\Domain\Disputes\Models;

use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Disputes\Enums\DisputeOutcome;
use App\Domain\Disputes\Enums\DisputeStatus;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Concerns\TransitionsState;
use App\Domain\Shared\Contracts\GuardsFiles;
use App\Domain\Shared\Models\StoredFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property-read Contract $contract
 * @property-read Milestone $milestone
 */
class Dispute extends Model implements GuardsFiles
{
    use TransitionsState;

    protected $fillable = ['contract_id', 'milestone_id', 'opened_by', 'reason'];

    protected $attributes = ['status' => 'open', 'outcome' => null, 'freelancer_amount_minor' => null, 'resolution_note' => null, 'resolved_by' => null, 'resolved_at' => null];

    protected function casts(): array
    {
        return ['status' => DisputeStatus::class, 'outcome' => DisputeOutcome::class, 'freelancer_amount_minor' => 'integer', 'resolved_at' => 'datetime'];
    }

    /** @return BelongsTo<Contract, $this> */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    /** @return BelongsTo<Milestone, $this> */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    /** @return HasMany<DisputeComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(DisputeComment::class)->orderBy('id');
    }

    /** @return MorphMany<StoredFile, $this> */
    public function files(): MorphMany
    {
        return $this->morphMany(StoredFile::class, 'attachable');
    }

    public function allowsFileAccess(User $user): bool
    {
        $this->loadMissing('contract');

        return $this->contract->isParty($user);
    }
}
