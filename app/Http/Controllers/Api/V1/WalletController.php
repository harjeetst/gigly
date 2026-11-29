<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payments\Actions\CreateTopUp;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Actions\RequestPayout;
use App\Domain\Wallet\Models\LedgerAccount;
use App\Domain\Wallet\Queries\Statement;
use App\Http\Resources\Api\LedgerEntryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class WalletController extends ApiController
{
    /** Balances in minor units, per account and currency. */
    public function show(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $balances = LedgerAccount::query()->where('owner_key', "user:{$user->id}")->get()
            ->map(fn (LedgerAccount $a) => ['account' => $a->type->value, 'currency' => $a->currency, 'balance' => $a->balance])->values();

        return new JsonResponse(['data' => ['type' => 'wallets', 'id' => (string) $user->id, 'attributes' => ['balances' => $balances]]]);
    }

    public function transactions(Request $request, Statement $statement): AnonymousResourceCollection
    {
        $filters = array_filter((array) $request->input('filter', []), 'is_string');

        return LedgerEntryResource::collection(
            $statement->query($this->user($request)->id, $filters)->cursorPaginate($this->perPage($request))->withQueryString()
        );
    }

    public function topUp(Request $request, CreateTopUp $topUp): JsonResponse
    {
        $money = $this->money($request);
        $payment = $topUp->handle($this->user($request)->id, $money, (string) $request->header('Idempotency-Key'));

        return new JsonResponse(['data' => ['type' => 'top-ups', 'id' => (string) $payment->id, 'attributes' => [
            'status' => $payment->status->value, 'amount' => $payment->amount_minor, 'currency' => $payment->currency, 'checkout_url' => $payment->checkout_url,
        ]]], 201);
    }

    public function payout(Request $request, RequestPayout $payout): JsonResponse
    {
        $destination = $request->validate(['destination' => ['required', 'string', 'min:4', 'max:200']])['destination'];
        $result = $payout->handle($this->user($request), $this->money($request), $destination, (string) $request->header('Idempotency-Key'));

        return new JsonResponse(['data' => ['type' => 'payouts', 'id' => (string) $result->id, 'attributes' => [
            'status' => $result->status->value, 'amount' => $result->amount_minor, 'currency' => $result->currency,
        ]]], 201);
    }

    /** `amount` is an integer number of minor units. */
    private function money(Request $request): Money
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'currency' => ['required', Rule::in(config('gigly.currencies'))],
        ]);

        return Money::of((int) $data['amount'], (string) $data['currency']);
    }
}
