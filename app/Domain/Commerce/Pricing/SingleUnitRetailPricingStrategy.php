<?php

namespace App\Domain\Commerce\Pricing;

use App\Models\DirectProduct;

/**
 * Direct-to-consumer retail strategy selling starting at 1 unit using retail_price_pkr.
 */
class SingleUnitRetailPricingStrategy extends AbstractPricingStrategy
{
    public function key(): string
    {
        return DirectProduct::MODE_RETAIL_ONLY;
    }

    public function minimumQuantity(DirectProduct $product): int
    {
        return 1;
    }

    public function quote(DirectProduct $product, int $quantity, bool $isSamplePack = false): PriceQuoteDto
    {
        if ($isSamplePack) {
            throw new InvalidOrderQuantityException('Sample pack mode is not needed when single-unit retail ordering is enabled.');
        }

        return $this->quoteSingleUnitRetail($product, $quantity);
    }
}
