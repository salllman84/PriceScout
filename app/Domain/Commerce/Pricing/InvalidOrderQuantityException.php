<?php

namespace App\Domain\Commerce\Pricing;

use DomainException;

/**
 * Thrown when an order quantity violates SKU MOQ, tier configuration, or sample-pack eligibility.
 */
class InvalidOrderQuantityException extends DomainException {}
