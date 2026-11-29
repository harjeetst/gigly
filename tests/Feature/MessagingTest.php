<?php

declare(strict_types=1);

use App\Domain\Bidding\Models\Bid;
use App\Domain\Identity\Models\User;
use App\Domain\Messaging\Actions\SendMessage;
use App\Domain\Messaging\Actions\StartConversation;
use App\Domain\Messaging\Events\ConversationActivity;
use App\Domain\Messaging\Models\Message;
use App\Domain\Notifications\DomainNotification;
use App\Domain\Notifications\Models\NotificationPreference;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Jobs\RelayOutbox;
use App\Domain\Shared\Models\OutboxMessage;
use App\Livewire\Messaging\Chat;
use App\Livewire\Notifications\Center;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $bid = Bid::factory()->create();
    $this->job = $bid->jobPost;
    $this->client = $this->job->client;
    $this->freelancer = $bid->freelancer;
    $this->conversation = app(StartConversation::class)->handle($this->client, $this->job, $this->freelancer);
});

it('only lets the job owner and bidders talk', function () {
    $stranger = User::factory()->freelancer()->create();

    expect(fn () => app(StartConversation::class)->handle($stranger, $this->job, $stranger))->toThrow(DomainRuleException::class)
        ->and(fn () => app(SendMessage::class)->handle($this->conversation, $stranger, 'hi'))->toThrow(DomainRuleException::class);

    Livewire::actingAs($stranger)->test(Chat::class, ['conversationId' => $this->conversation->id])->assertForbidden();
    $this->actingAs($stranger)->get('/messages?c='.$this->conversation->id)->assertOk()->assertDontSee($this->job->title);
});

it('sends messages, broadcasts and records read receipts', function () {
    Event::fake([ConversationActivity::class]);

    Livewire::actingAs($this->freelancer)->test(Chat::class, ['conversationId' => $this->conversation->id])
        ->set('body', 'Hello there')->call('send')->assertHasNoErrors()->assertSee('Sent');

    Livewire::actingAs($this->client)->test(Chat::class, ['conversationId' => $this->conversation->id])->assertSee('Hello there');

    expect($this->conversation->fresh()?->client_read_id)->toBe(Message::query()->value('id'));
    Event::assertDispatched(ConversationActivity::class, fn ($e) => $e->kind === 'read');
});

it('notifies the recipient according to preferences', function () {
    Notification::fake();

    app(SendMessage::class)->handle($this->conversation, $this->freelancer, 'One');
    Notification::assertSentTo($this->client, DomainNotification::class, fn ($n) => $n->channels === ['database', 'broadcast']);

    Livewire::actingAs($this->client)->test(Center::class)->set('prefs.message_received.in_app', false)->set('prefs.message_received.email', true)->call('savePreferences');
    expect(NotificationPreference::query()->where('event', 'message.received')->value('email'))->toBeTrue();

    Notification::fake();
    app(SendMessage::class)->handle($this->conversation, $this->freelancer, 'Two');
    Notification::assertSentTo($this->client, DomainNotification::class, fn ($n) => $n->channels === ['mail']);
});

it('processes a redelivered outbox event only once', function () {
    app(SendMessage::class)->handle($this->conversation, $this->freelancer, 'Once');
    expect($this->client->notifications()->count())->toBe(1);

    OutboxMessage::query()->update(['published_at' => null]);
    (new RelayOutbox)->handle();

    expect($this->client->notifications()->count())->toBe(1);
    $this->actingAs($this->client)->get('/notifications')->assertOk()->assertSee('New message from');
});

it('authorizes the presence channel for participants only', function () {
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'k', 'broadcasting.connections.reverb.secret' => 's', 'broadcasting.connections.reverb.app_id' => 'a']);
    require base_path('routes/channels.php');
    $params = ['channel_name' => "presence-conversation.{$this->conversation->id}", 'socket_id' => '1.2'];

    $this->actingAs($this->client)->post('/broadcasting/auth', $params)->assertOk();
    $this->actingAs(User::factory()->create())->post('/broadcasting/auth', $params)->assertForbidden();
});
