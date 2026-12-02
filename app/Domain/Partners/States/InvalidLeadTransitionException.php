<?php

namespace App\Domain\Partners\States;

use DomainException;

/**
 * Thrown whenever a merchant lead attempts an invalid state-machine transition.
 */
class InvalidLeadTransitionException extends DomainException
{
    public function __construct(
        public readonly string $fromState,
        public readonly string $toState,
        string $message = '',
    ) {
        parent::__construct(
            $message !== ''
                ? $message
                : "Cannot transition partner lead directly from '{$fromState}' to '{$toState}'."
        );
    }
}
