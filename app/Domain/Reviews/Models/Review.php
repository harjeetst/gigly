<?php

declare(strict_types=1);

namespace App\Domain\Reviews\Models;

use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property-read User $reviewer */
class Review extends Model
{
    protected $fillable = ['contract_id', 'reviewer_id', 'reviewee_id', 'rating', 'comment'];

    protected $attributes = ['published_at' => null];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'published_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /** @param  Builder<$this>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at');
    }
}
