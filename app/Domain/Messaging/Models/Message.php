<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Contracts\GuardsFiles;
use App\Domain\Shared\Models\StoredFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property-read Conversation $conversation
 * @property-read User $user
 */
class Message extends Model implements GuardsFiles
{
    protected $fillable = ['conversation_id', 'user_id', 'body'];

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphMany<StoredFile, $this> */
    public function files(): MorphMany
    {
        return $this->morphMany(StoredFile::class, 'attachable');
    }

    public function allowsFileAccess(User $user): bool
    {
        $this->loadMissing('conversation');

        return $this->conversation->hasParticipant($user);
    }
}
