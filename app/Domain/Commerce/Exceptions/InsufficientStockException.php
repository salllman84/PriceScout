<?php

namespace App\Domain\Commerce\Exceptions;

use DomainException;

/**
 * Thrown inside a database transaction when locked warehouse inventory cannot cover order quantity.
 */
class InsufficientStockException extends DomainException {}
