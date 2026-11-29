<?php

declare(strict_types=1);

namespace App\Livewire\Messaging;

use App\Domain\Contracts\Models\Contract;
use App\Domain\Messaging\Actions\MarkRead;
use App\Domain\Messaging\Actions\SendMessage;
use App\Domain\Messaging\Models\Conversation;
use App\Domain\Shared\Actions\StoreUpload;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Chat extends Component
{
    use Toasts, WithFileUploads;

    #[Locked]
    public int $conversationId;

    public string $body = '';

    /** @var list<UploadedFile> */
    public array $attachments = [];

    public function mount(?int $conversationId = null, ?int $contractId = null): void
    {
        if ($contractId !== null) {
            $contract = Contract::query()->findOrFail($contractId);
            $this->authorize('view', $contract);
            $conversationId = Conversation::query()->createOrFirst(
                ['job_post_id' => $contract->job_post_id, 'freelancer_id' => $contract->freelancer_id],
                ['client_id' => $contract->client_id],
            )->id;
        }

        $this->conversationId = (int) $conversationId;
        $this->authorize('view', $this->conversation());
    }

    public function send(SendMessage $send): void
    {
        $conversation = $this->conversation();
        $this->authorize('send', $conversation);
        $this->validate([
            'body' => ['required', 'string', 'max:5000'],
            'attachments' => ['array', 'max:3'],
            'attachments.*' => StoreUpload::rules(),
        ]);

        if (! RateLimiter::attempt("chat:{$this->currentUser()->id}", 30, fn () => true)) {
            $this->toast(__('You are sending messages too quickly.'), 'error');

            return;
        }

        $send->handle($conversation, $this->currentUser(), $this->body, $this->attachments);
        $this->reset('body', 'attachments');
    }

    public function render(MarkRead $markRead): View
    {
        $conversation = $this->conversation();
        $this->authorize('view', $conversation);
        $markRead->handle($conversation, $this->currentUser());
        $isClient = $this->currentUser()->id === $conversation->client_id;

        return view('livewire.messaging.chat', [
            'conversation' => $conversation,
            'messages' => $conversation->messages()->with(['user', 'files'])->latest('id')->limit(100)->get()->reverse(),
            'otherReadId' => $isClient ? $conversation->freelancer_read_id : $conversation->client_read_id,
            'otherName' => $isClient ? $conversation->freelancer->name : $conversation->client->name,
        ]);
    }

    private function conversation(): Conversation
    {
        return Conversation::query()->with(['client', 'freelancer'])->findOrFail($this->conversationId);
    }
}
