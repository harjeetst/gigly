<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Identity\Enums\Availability;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FreelancerProfile extends Model
{
    // Reputation figures and connects are system managed.
    protected $fillable = ['user_id', 'headline', 'bio', 'hourly_rate_minor', 'currency', 'availability', 'country'];

    protected $attributes = ['availability' => 'available', 'currency' => 'USD', 'connects_balance' => 0, 'reviews_count' => 0, 'rating_avg' => 0, 'success_score' => null];

    protected function casts(): array
    {
        return [
            'availability' => Availability::class,
            'hourly_rate_minor' => 'integer',
            'rating_avg' => 'float',
            'reviews_count' => 'integer',
            'success_score' => 'integer',
            'connects_balance' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
