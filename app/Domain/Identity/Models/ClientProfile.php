<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientProfile extends Model
{
    protected $fillable = ['user_id', 'company_name', 'website', 'about', 'country'];

    protected $attributes = ['reviews_count' => 0, 'rating_avg' => 0, 'verified_at' => null];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime', 'rating_avg' => 'float', 'reviews_count' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
