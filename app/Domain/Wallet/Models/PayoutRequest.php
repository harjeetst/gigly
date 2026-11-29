<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Concerns\TransitionsState;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Enums\PayoutStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayoutRequest extends Model
{
    use TransitionsState;

    protected $fillable = ['user_id', 'amount_minor', 'currency', 'destination', 'idempotency_key'];

    protected $hidden = ['destination'];

    protected $attributes = ['status' => 'requested', 'gateway_reference' => null, 'reviewed_by' => null, 'reviewed_at' => null, 'note' => null];

    protected function casts(): array
    {
        return ['status' => PayoutStatus::class, 'amount_minor' => 'integer', 'destination' => 'encrypted', 'reviewed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function money(): Money
    {
        return Money::of($this->amount_minor, $this->currency);
    }
}
