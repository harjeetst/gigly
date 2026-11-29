<?php

declare(strict_types=1);

namespace App\Domain\Shared\Concerns;

use App\Domain\Shared\Contracts\HasStateMachine;
use App\Domain\Shared\Exceptions\DomainRuleException;
use Illuminate\Database\Eloquent\Model;

/**
 * Guards status changes of a model whose `status` column is a state machine enum.
 *
 * @mixin Model
 */
trait TransitionsState
{
    /** @param  array<string, mixed>  $attributes  extra columns saved with the new state */
    public function transitionTo(HasStateMachine $to, array $attributes = [], string $column = 'status'): void
    {
        /** @var HasStateMachine $from */
        $from = $this->getAttribute($column);

        if (! in_array($to, $from->allowedTransitions(), true)) {
            throw new DomainRuleException(__('domain.invalid_transition', [
                'subject' => class_basename($this),
                'from' => $from->value,
                'to' => $to->value,
            ]));
        }

        $this->forceFill([$column => $to] + $attributes)->save();
    }
}
