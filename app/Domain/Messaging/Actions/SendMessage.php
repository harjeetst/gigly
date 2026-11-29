<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Messaging\Events\ConversationActivity;
use App\Domain\Messaging\Events\MessageReceived;
use App\Domain\Messaging\Models\Conversation;
use App\Domain\Messaging\Models\Message;
use App\Domain\Shared\Actions\StoreUpload;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Services\Outbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SendMessage
{
    public function __construct(private StoreUpload $upload) {}

    /** @param  list<UploadedFile>  $files */
    public function handle(Conversation $conversation, User $sender, string $body, array $files = []): Message
    {
        if (! $conversation->hasParticipant($sender)) {
            throw new DomainRuleException(__('You are not part of this conversation.'), 403);
        }

        return DB::transaction(function () use ($conversation, $sender, $body, $files) {
            $message = Message::create(['conversation_id' => $conversation->id, 'user_id' => $sender->id, 'body' => $body]);

            foreach ($files as $file) {
                $this->upload->handle($file, $message, $sender);
            }

            $mine = $sender->id === $conversation->client_id ? 'client_read_id' : 'freelancer_read_id';
            $conversation->forceFill(['last_message_at' => now(), $mine => $message->id])->save();

            $recipient = $sender->id === $conversation->client_id ? $conversation->freelancer_id : $conversation->client_id;
            Outbox::record(new MessageReceived($message->id, $conversation->id, $recipient, $sender->name));
            ConversationActivity::dispatch($conversation->id, 'message');

            return $message;
        });
    }
}
