<?php

declare(strict_types=1);

return [
    // Defaults; fee and auto-release values can be overridden in the admin panel (settings table).
    'platform_fee_bps' => (int) env('PLATFORM_FEE_BPS', 1000),
    'auto_release_days' => (int) env('AUTO_RELEASE_DAYS', 7),
    'currencies' => ['USD', 'EUR', 'GBP', 'INR'],
    'default_currency' => 'USD',
    'connects' => ['monthly_grant' => 60, 'per_bid' => 2],
    'top_up' => ['min' => 500, 'max' => 10_000_000],
    'payout_min' => 1000,
    'review_window_days' => 30,
    'stale_job_days' => 60,
    'uploads' => [
        'max_kb' => 10240,
        'mimes' => ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'txt', 'md', 'csv', 'zip', 'doc', 'docx', 'xls', 'xlsx'],
    ],
    'payments' => [
        'gateway' => env('PAYMENT_GATEWAY', 'fake'),
        'fake_secret' => env('FAKE_GATEWAY_SECRET'), // falls back to the app key
    ],
    'reverb_public' => [
        'key' => env('REVERB_APP_KEY'),
        'host' => env('REVERB_PUBLIC_HOST', env('REVERB_HOST', '127.0.0.1')),
        'port' => (int) env('REVERB_PUBLIC_PORT', env('REVERB_PORT', 8081)),
        'scheme' => env('REVERB_PUBLIC_SCHEME', 'http'),
    ],
    'api_rate_limits' => ['free' => 60, 'pro' => 600],
];
