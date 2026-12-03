<?php

namespace App\Domain\Commerce\Pricing;

use App\Models\DirectProduct;

/**
 * Strictly enforces wholesale minimum order quantity while allowing B2B sample packs when enabled.
 */
class WholesaleTierPricingStrategy extends AbstractPricingStrategy
{
    public function key(): string
    {
        return DirectProduct::MODE_WHOLESALE_ONLY;
    }

    public function minimumQuantity(DirectProduct $product): int
    {
        return max(1, (int) $product->min_order_qty);
    }

    public function quote(DirectProduct $product, int $quantity, bool $isSamplePack = false): PriceQuoteDto
    {
        if ($isSamplePack) {
            return $this->quoteSamplePack($product);
        }

        return $this->quoteWholesaleTier($product, $quantity);
    }
}
