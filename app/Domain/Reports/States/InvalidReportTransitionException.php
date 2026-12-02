<?php

namespace App\Domain\Reports\States;

use DomainException;

/**
 * Thrown whenever a PriceReport attempts an illegal state-machine transition.
 */
class InvalidReportTransitionException extends DomainException
{
    public function __construct(
        public readonly string $fromState,
        public readonly string $toState,
        string $message = '',
    ) {
        parent::__construct(
            $message !== ''
                ? $message
                : "Cannot transition price report directly from '{$fromState}' to '{$toState}'."
        );
    }
}
