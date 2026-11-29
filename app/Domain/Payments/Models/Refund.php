<?php

declare(strict_types=1);

namespace App\Domain\Payments\Models;

use Illuminate\Database\Eloquent\Model;

class Refund extends Model
{
    protected $fillable = ['payment_id', 'amount_minor', 'currency', 'gateway_reference', 'idempotency_key', 'status'];

    protected $attributes = ['status' => 'pending', 'gateway_reference' => null];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer'];
    }
}
