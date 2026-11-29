<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Models;

use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = ['user_id', 'currency'];

    protected $attributes = ['currency' => 'USD'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<LedgerAccount, $this> */
    public function accounts(): HasMany
    {
        return $this->hasMany(LedgerAccount::class);
    }

    public static function for(int $userId): self
    {
        $wallet = static::query()->where('user_id', $userId)->first();

        if ($wallet) {
            return $wallet;
        }

        static::query()->insertOrIgnore(['user_id' => $userId, 'created_at' => now(), 'updated_at' => now()]);

        // A locking read sees a row another transaction committed after our snapshot began.
        return static::query()->where('user_id', $userId)->sharedLock()->firstOrFail();
    }
}
