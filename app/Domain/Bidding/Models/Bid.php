<?php

declare(strict_types=1);

namespace App\Domain\Bidding\Models;

use App\Domain\Bidding\Enums\BidStatus;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\Concerns\TransitionsState;
use App\Domain\Shared\ValueObjects\Money;
use Database\Factories\BidFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read JobPost $jobPost
 * @property-read User $freelancer
 */
class Bid extends Model
{
    /** @use HasFactory<BidFactory> */
    use HasFactory, TransitionsState;

    protected $fillable = ['amount_minor', 'delivery_days', 'cover_letter', 'milestones'];

    protected $attributes = ['status' => 'submitted', 'milestones' => null, 'connects_spent' => 0];

    protected function casts(): array
    {
        return ['status' => BidStatus::class, 'amount_minor' => 'integer', 'delivery_days' => 'integer', 'milestones' => 'array', 'connects_spent' => 'integer'];
    }

    protected static function newFactory(): BidFactory
    {
        return BidFactory::new();
    }

    /** @return BelongsTo<JobPost, $this> */
    public function jobPost(): BelongsTo
    {
        return $this->belongsTo(JobPost::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }

    public function money(): Money
    {
        return Money::of($this->amount_minor, $this->currency);
    }
}
