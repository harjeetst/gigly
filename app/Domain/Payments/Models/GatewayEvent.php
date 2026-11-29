<?php

declare(strict_types=1);

namespace App\Domain\Payments\Models;

use Illuminate\Database\Eloquent\Model;

/** The raw webhook exactly as received. */
class GatewayEvent extends Model
{
    protected $fillable = ['gateway', 'event_id', 'type', 'payload', 'normalized', 'status'];

    protected $attributes = ['status' => 'received', 'attempts' => 0, 'processed_at' => null];

    protected function casts(): array
    {
        return ['normalized' => 'array', 'attempts' => 'integer', 'processed_at' => 'datetime'];
    }
}
