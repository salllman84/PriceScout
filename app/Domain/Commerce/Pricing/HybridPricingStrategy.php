<?php

namespace App\Domain\Commerce\Pricing;

use App\Models\DirectProduct;

/**
 * Automatically switches between single-unit retail pricing (1 to MOQ - 1)
 * and wholesale bulk carton pricing (>= min_order_qty), while supporting sample packs.
 */
class HybridPricingStrategy extends AbstractPricingStrategy
{
    public function key(): string
    {
        return DirectProduct::MODE_HYBRID;
    }

    public function minimumQuantity(DirectProduct $product): int
    {
        return 1;
    }

    public function quote(DirectProduct $product, int $quantity, bool $isSamplePack = false): PriceQuoteDto
    {
        if ($isSamplePack) {
            return $this->quoteSamplePack($product);
        }

        if ($quantity < 1) {
            throw new InvalidOrderQuantityException('Quantity must be at least 1 piece.');
        }

        $moq = max(1, (int) $product->min_order_qty);
        if ($quantity >= $moq && $this->resolveHighestMatchingTier($product, $quantity) !== null) {
            return $this->quoteWholesaleTier($product, $quantity);
        }

        return $this->quoteSingleUnitRetail($product, $quantity);
    }
}
