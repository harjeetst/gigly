<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\BidController;
use App\Http\Controllers\Api\V1\ContractController;
use App\Http\Controllers\Api\V1\JobController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\TokenController;
use App\Http\Controllers\Api\V1\WalletController;
use App\Http\Controllers\Api\V1\WebhookEndpointController;
use App\Http\Middleware\Idempotent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('tokens', [TokenController::class, 'store'])->middleware('throttle:auth');

Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {
    Route::delete('tokens/current', [TokenController::class, 'destroy']);
    Route::get('me', fn (Request $request) => ['data' => [
        'type' => 'users', 'id' => (string) $request->user()?->id,
        'attributes' => ['name' => $request->user()?->name, 'email' => $request->user()?->email, 'plan' => $request->user()?->api_plan],
    ]]);

    Route::get('jobs', [JobController::class, 'index'])->middleware('ability:jobs:read');
    Route::get('jobs/{job}', [JobController::class, 'show'])->middleware('ability:jobs:read')->whereNumber('job');
    Route::get('bids', [BidController::class, 'index'])->middleware('ability:bids:read');
    Route::get('jobs/{job}/bids', [BidController::class, 'forJob'])->middleware('ability:bids:read');
    Route::get('contracts', [ContractController::class, 'index'])->middleware('ability:contracts:read');
    Route::get('contracts/{contract}', [ContractController::class, 'show'])->middleware('ability:contracts:read');
    Route::get('wallet', [WalletController::class, 'show'])->middleware('ability:wallet:read');
    Route::get('wallet/transactions', [WalletController::class, 'transactions'])->middleware('ability:wallet:read');
    Route::get('conversations/{conversation}/messages', [MessageController::class, 'index'])->middleware('ability:messages:read');

    // Writes need a verified email and an Idempotency-Key on POST.
    Route::middleware(['verified', Idempotent::class])->group(function () {
        Route::post('jobs', [JobController::class, 'store'])->middleware('ability:jobs:write');
        Route::patch('jobs/{job}', [JobController::class, 'update'])->middleware('ability:jobs:write');
        Route::post('jobs/{job}/publish', [JobController::class, 'publish'])->middleware('ability:jobs:write');
        Route::post('jobs/{job}/bids', [BidController::class, 'store'])->middleware('ability:bids:write');
        Route::delete('bids/{bid}', [BidController::class, 'destroy'])->middleware('ability:bids:write');
        Route::post('bids/{bid}/accept', [BidController::class, 'accept'])->middleware('ability:bids:write');
        Route::post('milestones/{milestone}/fund', [ContractController::class, 'fund'])->middleware('ability:contracts:write');
        Route::post('milestones/{milestone}/submit', [ContractController::class, 'submit'])->middleware('ability:contracts:write');
        Route::post('milestones/{milestone}/approve', [ContractController::class, 'approve'])->middleware('ability:contracts:write');
        Route::post('wallet/top-ups', [WalletController::class, 'topUp'])->middleware('ability:wallet:write');
        Route::post('wallet/payouts', [WalletController::class, 'payout'])->middleware('ability:wallet:write');
        Route::post('conversations/{conversation}/messages', [MessageController::class, 'store'])->middleware('ability:messages:write');
        Route::post('webhook-endpoints', [WebhookEndpointController::class, 'store'])->middleware('ability:webhooks:manage');
        Route::delete('webhook-endpoints/{endpoint}', [WebhookEndpointController::class, 'destroy'])->middleware('ability:webhooks:manage');
    });

    Route::get('webhook-endpoints', [WebhookEndpointController::class, 'index'])->middleware('ability:webhooks:manage');
    Route::get('webhook-endpoints/{endpoint}/deliveries', [WebhookEndpointController::class, 'deliveries'])->middleware('ability:webhooks:manage');
});
