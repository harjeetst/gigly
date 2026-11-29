<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Payments\Actions\IngestWebhook;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Exceptions\InvalidSignature;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, IngestWebhook $ingest, PaymentGateway $active): Response
    {
        abort_unless($gateway === $active->name(), 404);

        try {
            $ingest->handle($request->getContent(), (string) $request->header($gateway === 'stripe' ? 'Stripe-Signature' : 'X-Fake-Signature'));
        } catch (InvalidSignature) {
            return response('Invalid signature', 400);
        }

        return response('OK');
    }
}
