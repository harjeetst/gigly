<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read User $client
 * @property-read User $freelancer
 * @property-read JobPost $jobPost
 */
class Conversation extends Model
{
    protected $fillable = ['job_post_id', 'client_id', 'freelancer_id'];

    protected $attributes = ['client_read_id' => 0, 'freelancer_read_id' => 0, 'last_message_at' => null];

    protected function casts(): array
    {
        return ['client_read_id' => 'integer', 'freelancer_read_id' => 'integer', 'last_message_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /** @return BelongsTo<User, $this> */
    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }

    /** @return BelongsTo<JobPost, $this> */
    public function jobPost(): BelongsTo
    {
        return $this->belongsTo(JobPost::class)->withTrashed();
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** @param  Builder<$this>  $query */
    public function scopeForUser(Builder $query, int $userId): void
    {
        $query->where(fn (Builder $q) => $q->where('client_id', $userId)->orWhere('freelancer_id', $userId));
    }

    public function hasParticipant(User $user): bool
    {
        return $user->id === $this->client_id || $user->id === $this->freelancer_id;
    }
}
