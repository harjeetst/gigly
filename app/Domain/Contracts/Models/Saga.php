<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Progress record of a multi-step process that spans transactions and external systems. */
class Saga extends Model
{
    protected $fillable = ['type', 'key', 'reference_type', 'reference_id', 'state', 'step', 'context', 'error'];

    protected $attributes = ['state' => 'running', 'context' => null, 'error' => null];

    protected function casts(): array
    {
        return ['context' => 'array'];
    }

    /** @return MorphTo<Model, $this> */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
