<?php

namespace App\Domain\Commerce\States;

use DomainException;

/**
 * Thrown whenever a DirectOrder attempts an illegal lifecycle state-machine jump.
 */
class InvalidOrderTransitionException extends DomainException
{
    public function __construct(
        public readonly string $fromState,
        public readonly string $toState,
        string $message = '',
    ) {
        parent::__construct(
            $message !== ''
                ? $message
                : "Cannot transition order directly from '{$fromState}' to '{$toState}'."
        );
    }
}
