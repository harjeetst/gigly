<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Contracts\GuardsFiles;
use App\Domain\Shared\Models\StoredFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** @property-read Milestone $milestone */
class MilestoneSubmission extends Model implements GuardsFiles
{
    protected $fillable = ['milestone_id', 'note', 'revision_note'];

    protected $attributes = ['revision_note' => null];

    /** @return BelongsTo<Milestone, $this> */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    /** @return MorphMany<StoredFile, $this> */
    public function files(): MorphMany
    {
        return $this->morphMany(StoredFile::class, 'attachable');
    }

    public function allowsFileAccess(User $user): bool
    {
        $this->loadMissing('milestone.contract');

        return $this->milestone->contract->isParty($user);
    }
}
