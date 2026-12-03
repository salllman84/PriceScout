<?php

namespace App\Domain\Commerce\Exceptions;

use DomainException;

/**
 * Thrown when a shopper phone exceeds allowed active unpaid direct orders in a 24h window.
 */
class OrderRateLimitException extends DomainException {}
