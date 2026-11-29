<?php

declare(strict_types=1);

namespace App\Domain\Shared\Models;

use Illuminate\Database\Eloquent\Model;

class OutboxMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['event_id', 'event_class', 'payload'];

    protected $attributes = ['published_at' => null, 'attempts' => 0, 'last_error' => null];

    protected function casts(): array
    {
        return ['payload' => 'array', 'published_at' => 'datetime', 'attempts' => 'integer'];
    }
}
