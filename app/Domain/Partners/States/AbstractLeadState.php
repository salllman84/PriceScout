<?php

namespace App\Domain\Partners\States;

/**
 * Encapsulates shared transition validation across concrete partner lead states.
 */
abstract class AbstractLeadState implements LeadStateInterface
{
    public function canTransitionTo(string $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
