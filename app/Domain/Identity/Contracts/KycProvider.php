<?php

declare(strict_types=1);

namespace App\Domain\Identity\Contracts;

use App\Domain\Identity\Models\User;

interface KycProvider
{
    public function name(): string;

    /** Submits the applicant and returns the provider reference. The decision arrives later. */
    public function submit(User $user, string $documentType, string $documentNumber): string;
}
