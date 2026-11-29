<?php

declare(strict_types=1);

namespace App\Livewire\Messaging;

use App\Domain\Messaging\Models\Conversation;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class Inbox extends Component
{
    use Toasts;

    #[Url(as: 'c')]
    public ?int $selected = null;

    public function render(): View
    {
        $user = $this->currentUser();
        $conversations = Conversation::query()->forUser($user->id)->with(['client', 'freelancer', 'jobPost'])
            ->orderByDesc('last_message_at')->orderByDesc('id')->limit(50)->get();

        // Only a conversation from the user's own list can be opened.
        if ($this->selected !== null && ! $conversations->contains('id', $this->selected)) {
            $this->selected = null;
        }

        return view('livewire.messaging.inbox', ['conversations' => $conversations])->title(__('Messages'));
    }
}
