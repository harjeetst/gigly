<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Identity\Enums\KycStatus;
use App\Domain\Shared\Concerns\TransitionsState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycVerification extends Model
{
    use TransitionsState;

    protected $fillable = ['user_id', 'provider', 'reference', 'status', 'document_type', 'document_number'];

    protected $hidden = ['document_number'];

    protected function casts(): array
    {
        return ['status' => KycStatus::class, 'document_number' => 'encrypted', 'reviewed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
