<?php

namespace App\Domain\Commerce\Pricing;

use App\Models\DirectProduct;
use InvalidArgumentException;

/**
 * Resolves the active PricingStrategyInterface based on a DirectProduct's selling_mode.
 */
class PricingStrategyFactory
{
    /**
     * @var list<PricingStrategyInterface>
     */
    private array $strategies;

    public function __construct()
    {
        $this->strategies = [
            new WholesaleTierPricingStrategy(),
            new SingleUnitRetailPricingStrategy(),
            new HybridPricingStrategy(),
        ];
    }

    public function forProduct(DirectProduct $product): PricingStrategyInterface
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($product)) {
                return $strategy;
            }
        }

        throw new InvalidArgumentException("Unsupported direct product selling mode: {$product->selling_mode}");
    }
}
