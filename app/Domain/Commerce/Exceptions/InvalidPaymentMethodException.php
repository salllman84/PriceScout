<?php

namespace App\Domain\Commerce\Exceptions;

use DomainException;

/**
 * Thrown when the selected payment method is not permitted for the resolved order type.
 */
class InvalidPaymentMethodException extends DomainException {}
