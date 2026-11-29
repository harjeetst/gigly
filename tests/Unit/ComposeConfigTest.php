<?php

declare(strict_types=1);

it('does not let compose take app behaviour settings from the host .env', function () {
    $compose = (string) file_get_contents(base_path('docker-compose.yml'));

    foreach (['APP_ENV', 'APP_DEBUG', 'APP_KEY', 'PAYMENT_GATEWAY', 'STRIPE_SECRET', 'STRIPE_WEBHOOK_SECRET', 'SENTRY_LARAVEL_DSN', 'TELESCOPE_ENABLED'] as $name) {
        expect($compose)->toContain("{$name}: \${DOCKER_{$name}:-");
    }
});
