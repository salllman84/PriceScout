<?php

namespace App\Domain\Commerce\Pricing;

/**
 * Immutable pricing quote returned polymorphically by PricingStrategyInterface implementations.
 */
final readonly class PriceQuoteDto
{
    public function __construct(
        public int $quantity,
        public int $unitPricePkr,
        public int $lineTotalPkr,
        public string $orderType,
        public string $appliedTierLabel,
        public string $strategyKey,
        public bool $isSamplePack = false,
    ) {}
}
