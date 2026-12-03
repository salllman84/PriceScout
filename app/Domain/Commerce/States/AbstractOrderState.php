<?php

namespace App\Domain\Commerce\States;

abstract class AbstractOrderState implements OrderStateInterface
{
    public function canTransitionTo(string $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
