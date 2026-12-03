<?php

namespace App\Domain\Commerce\Pricing;

use App\Models\DirectProduct;

/**
 * Strategy contract encapsulating wholesale MOQ, retail single-unit, and hybrid pricing logic.
 */
interface PricingStrategyInterface
{
    public function key(): string;

    public function supports(DirectProduct $product): bool;

    public function minimumQuantity(DirectProduct $product): int;

    /**
     * Calculate exact PKR quote for the requested quantity (or sample pack).
     *
     * @throws InvalidOrderQuantityException
     */
    public function quote(DirectProduct $product, int $quantity, bool $isSamplePack = false): PriceQuoteDto;
}
