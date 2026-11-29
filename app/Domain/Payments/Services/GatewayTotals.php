<?php

declare(strict_types=1);

namespace App\Domain\Payments\Services;

use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Wallet\Contracts\ExternalTotals;
use App\Domain\Wallet\Contracts\PayoutSender;
use App\Domain\Wallet\Models\PayoutRequest;
use Illuminate\Support\Facades\DB;

/** The Payments side of reconciliation and payouts. */
class GatewayTotals implements ExternalTotals, PayoutSender
{
    public function __construct(private PaymentGateway $gateway) {}

    public function netHeld(): array
    {
        $totals = [];
        $add = function (iterable $rows, int $sign) use (&$totals) {
            foreach ($rows as $currency => $total) {
                $totals[$currency] = ($totals[$currency] ?? 0) + $sign * (int) $total;
            }
        };
        $sum = fn (string $table, array $statuses) => DB::table($table)->whereIn('status', $statuses)
            ->groupBy('currency')->selectRaw('currency, SUM(amount_minor) AS total')->pluck('total', 'currency');

        $add($sum('payments', ['succeeded']), 1);
        $add($sum('refunds', ['pending', 'succeeded']), -1);
        $add($sum('payout_requests', ['paid']), -1);

        return $totals;
    }

    public function send(PayoutRequest $payout): string
    {
        return $this->gateway->payout($payout);
    }
}
