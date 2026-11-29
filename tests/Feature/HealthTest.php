<?php

declare(strict_types=1);

it('reports healthy dependencies and a request id', function () {
    $this->get('/health')
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertHeader('X-Request-Id')
        ->assertHeader('X-Frame-Options', 'DENY');
});
