<?php

declare(strict_types=1);

namespace App\Domain\Payments\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeadLetter extends Model
{
    protected $table = 'gateway_dead_letters';

    protected $fillable = ['gateway_event_id', 'error', 'resolved_at'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    /** @return BelongsTo<GatewayEvent, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(GatewayEvent::class, 'gateway_event_id');
    }
}
