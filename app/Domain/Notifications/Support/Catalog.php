<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Support;

use App\Domain\Bidding\Events\BidAccepted;
use App\Domain\Bidding\Events\BidReceived;
use App\Domain\Bidding\Events\BidRejected;
use App\Domain\Contracts\Events\ContractCancelled;
use App\Domain\Contracts\Events\ContractCompleted;
use App\Domain\Contracts\Events\MilestoneFunded;
use App\Domain\Contracts\Events\PaymentReleased;
use App\Domain\Contracts\Events\RevisionRequested;
use App\Domain\Contracts\Events\WorkSubmitted;
use App\Domain\Disputes\Events\DisputeOpened;
use App\Domain\Disputes\Events\DisputeResolved;
use App\Domain\Jobs\Events\FreelancerInvited;
use App\Domain\Messaging\Events\MessageReceived;
use App\Domain\Payments\Events\TopUpSucceeded;
use App\Domain\Reviews\Events\ReviewPublished;
use App\Domain\Shared\Events\DomainEvent;
use App\Domain\Wallet\Events\PayoutReviewed;

/** What each notifiable event says and where it links. */
class Catalog
{
    /** @return array<class-string<DomainEvent>, array{label: string, title: string, route: string, param: string|null, email: bool}> */
    public static function all(): array
    {
        $row = fn (string $label, string $title, string $route, ?string $param = null, bool $email = true) => compact('label', 'title', 'route', 'param', 'email');

        return [
            BidReceived::class => $row('New bids', 'New bid on :title', 'jobs.mine'),
            BidAccepted::class => $row('Accepted bids', 'Bid accepted: :title', 'contracts.show', 'contractId'),
            BidRejected::class => $row('Rejected bids', 'Your bid on :title was not selected', 'jobs.index', null, false),
            FreelancerInvited::class => $row('Job invitations', 'You were invited to bid on :title', 'jobs.mine'),
            MilestoneFunded::class => $row('Milestone funding', 'Milestone funded: :title', 'contracts.show', 'contractId'),
            WorkSubmitted::class => $row('Submitted work', 'Work submitted for :title', 'contracts.show', 'contractId'),
            RevisionRequested::class => $row('Revision requests', 'Revision requested: :title', 'contracts.show', 'contractId'),
            PaymentReleased::class => $row('Released payments', 'Payment released: :title', 'contracts.show', 'contractId'),
            ContractCompleted::class => $row('Completed contracts', 'Contract completed: :title', 'contracts.show', 'contractId'),
            ContractCancelled::class => $row('Cancelled contracts', 'Contract cancelled: :title', 'contracts.show', 'contractId'),
            MessageReceived::class => $row('Messages', 'New message from :title', 'messages.index', null, false),
            TopUpSucceeded::class => $row('Wallet top-ups', 'Funds added to your wallet', 'wallet.index'),
            DisputeOpened::class => $row('Opened disputes', 'Dispute opened on :title', 'disputes.show', 'disputeId'),
            DisputeResolved::class => $row('Resolved disputes', 'Dispute resolved on :title', 'disputes.show', 'disputeId'),
            ReviewPublished::class => $row('Reviews', 'You received a review for :title', 'contracts.show', 'contractId'),
            PayoutReviewed::class => $row('Withdrawals', 'Your withdrawal was reviewed', 'wallet.index'),
        ];
    }
}
