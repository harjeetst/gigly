<?php

declare(strict_types=1);

namespace App\Domain\Identity\Services;

use App\Domain\Identity\Contracts\KycProvider;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Str;

/** Local provider: every submission waits for a manual decision in the admin panel. */
class FakeKycProvider implements KycProvider
{
    public function name(): string
    {
        return 'fake';
    }

    public function submit(User $user, string $documentType, string $documentNumber): string
    {
        return 'fake_'.Str::lower(Str::random(20));
    }
}
