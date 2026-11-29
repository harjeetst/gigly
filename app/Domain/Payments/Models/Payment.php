<?php

declare(strict_types=1);

namespace App\Domain\Payments\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Shared\Concerns\TransitionsState;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use TransitionsState;

    protected $fillable = ['user_id', 'gateway', 'idempotency_key', 'amount_minor', 'currency', 'saga_id'];

    protected $attributes = ['status' => 'pending', 'gateway_reference' => null, 'gateway_intent' => null, 'saga_id' => null, 'checkout_url' => null];

    protected function casts(): array
    {
        return ['status' => PaymentStatus::class, 'amount_minor' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function money(): Money
    {
        return Money::of($this->amount_minor, $this->currency);
    }

    public function refundableMinor(): int
    {
        return $this->amount_minor - (int) $this->refunds()->where('status', '!=', 'failed')->sum('amount_minor');
    }
}
