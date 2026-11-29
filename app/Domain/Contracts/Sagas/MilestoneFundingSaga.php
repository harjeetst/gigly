<?php

declare(strict_types=1);

namespace App\Domain\Contracts\Sagas;

use App\Domain\Contracts\Actions\HoldMilestoneFunds;
use App\Domain\Contracts\Contracts\TopUpRequester;
use App\Domain\Contracts\Enums\MilestoneStatus;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Contracts\Models\Saga;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Data\AccountRef;
use App\Domain\Wallet\Enums\AccountType;
use App\Domain\Wallet\Services\Ledger;

/**
 * Steps: collect (only if the wallet is short) → hold → done.
 * Compensation: money already collected simply stays in the client's wallet, where it can be
 * spent or withdrawn; nothing is ever taken without being credited.
 */
class MilestoneFundingSaga
{
    public const TYPE = 'milestone_funding';

    public function __construct(private Ledger $ledger, private HoldMilestoneFunds $hold, private TopUpRequester $topUps) {}

    /** @return string|null a checkout URL when the client has to pay first, null when funded */
    public function start(Milestone $milestone): ?string
    {
        $milestone->loadMissing('contract');

        if ($milestone->status !== MilestoneStatus::Pending || $milestone->contract->status->isFinished()) {
            throw new DomainRuleException(__('This milestone cannot be funded.'));
        }

        $clientId = $milestone->contract->client_id;
        $saga = Saga::query()->createOrFirst(
            ['key' => self::TYPE.":{$milestone->id}"],
            ['type' => self::TYPE, 'reference_type' => $milestone->getMorphClass(), 'reference_id' => $milestone->id, 'step' => 'collect'],
        );

        $available = $this->ledger->balance(AccountRef::user($clientId, AccountType::Available), $milestone->currency);
        $shortfall = $milestone->amount_minor - $available;

        if ($shortfall <= 0) {
            $this->advance($saga);

            return null;
        }

        $amount = Money::of(max($shortfall, (int) config('gigly.top_up.min')), $milestone->currency);
        $url = $this->topUps->requestTopUp($clientId, $amount, "saga:{$saga->id}:{$amount->amount}", $saga->id);
        $saga->update(['state' => 'waiting', 'step' => 'collect', 'context' => ['shortfall' => $amount->amount], 'error' => null]);

        return $url;
    }

    /** Called once money is in the wallet. Safe to call repeatedly. */
    public function advance(Saga $saga): void
    {
        if ($saga->state === 'completed') {
            return;
        }

        $milestone = Milestone::query()->findOrFail($saga->reference_id);
        $saga->update(['state' => 'running', 'step' => 'hold']);

        try {
            $this->hold->handle($milestone);
            $saga->update(['state' => 'completed', 'step' => 'done', 'error' => null]);
        } catch (DomainRuleException $e) {
            $saga->update(['state' => 'compensated', 'error' => $e->getMessage()]);

            throw $e;
        }
    }
}
