<?php

declare(strict_types=1);

namespace App\Domain\Payments\Jobs;

use App\Domain\Contracts\Models\Saga;
use App\Domain\Contracts\Sagas\MilestoneFundingSaga;
use App\Domain\Shared\Exceptions\DomainRuleException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AdvanceFundingSaga implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $uniqueFor = 300;

    public function __construct(public int $sagaId)
    {
        $this->onQueue('critical');
    }

    public function uniqueId(): string
    {
        return (string) $this->sagaId;
    }

    public function handle(MilestoneFundingSaga $funding): void
    {
        $saga = Saga::find($this->sagaId);

        if (! $saga) {
            return;
        }

        try {
            $funding->advance($saga);
        } catch (DomainRuleException) {
            // Compensated: the money stays in the client's wallet and the saga records why.
        }
    }
}
