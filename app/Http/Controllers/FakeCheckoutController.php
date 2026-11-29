<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Payments\Actions\IngestWebhook;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Gateways\FakeGateway;
use App\Domain\Payments\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** The fake gateway's hosted page. Disabled unless the fake gateway is active. */
class FakeCheckoutController extends Controller
{
    public function show(Request $request, Payment $payment): View
    {
        $this->guard($request, $payment);

        return view('payments.fake-checkout', ['payment' => $payment]);
    }

    public function complete(Request $request, Payment $payment, FakeGateway $gateway, IngestWebhook $ingest): RedirectResponse
    {
        $this->guard($request, $payment);
        abort_unless($payment->status === PaymentStatus::Pending, 409);
        $paid = $request->input('outcome') === 'success';

        $payload = (string) json_encode([
            'id' => 'fake_evt_'.Str::lower(Str::random(24)),
            'type' => $paid ? 'payment.succeeded' : 'payment.failed',
            'reference' => $payment->gateway_reference,
            'amount' => $payment->amount_minor,
            'currency' => $payment->currency,
        ]);
        $ingest->handle($payload, $gateway->sign($payload));

        return redirect()->route('wallet.index')->with($paid ? 'status' : 'error', $paid ? __('Payment received.') : __('Payment failed.'));
    }

    private function guard(Request $request, Payment $payment): void
    {
        abort_unless(config('gigly.payments.gateway') === 'fake', 404);
        abort_unless($payment->user_id === $request->user()?->id, 403);
    }
}
