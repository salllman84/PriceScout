<?php

namespace App\Domain\Commerce\Pricing;

use App\Models\DirectOrder;
use App\Models\DirectPriceTier;
use App\Models\DirectProduct;

/**
 * Shared pricing helper methods eliminating duplication across wholesale, retail, and hybrid strategies.
 */
abstract class AbstractPricingStrategy implements PricingStrategyInterface
{
    public function supports(DirectProduct $product): bool
    {
        return $product->selling_mode === $this->key();
    }

    protected function quoteSamplePack(DirectProduct $product): PriceQuoteDto
    {
        if (! $product->allow_sample_pack) {
            throw new InvalidOrderQuantityException('Sample pack evaluation is not enabled for this SKU.');
        }

        $qty = (int) $product->sample_pack_qty;
        $total = (int) ($product->sample_pack_price_pkr ?? 0);

        if ($qty <= 0 || $total <= 0) {
            throw new InvalidOrderQuantityException('Sample pack pricing has not been configured for this SKU.');
        }

        $unitPrice = (int) round($total / $qty);

        return new PriceQuoteDto(
            quantity: $qty,
            unitPricePkr: $unitPrice,
            lineTotalPkr: $total,
            orderType: DirectOrder::TYPE_SAMPLE_PACK,
            appliedTierLabel: "Sample Pack ({$qty} pcs)",
            strategyKey: $this->key(),
            isSamplePack: true,
        );
    }

    protected function resolveHighestMatchingTier(DirectProduct $product, int $quantity): ?DirectPriceTier
    {
        $tiers = $product->relationLoaded('orderedTiers')
            ? $product->orderedTiers
            : $product->orderedTiers()->get();

        /** @var DirectPriceTier|null $matched */
        $matched = $tiers
            ->filter(fn (DirectPriceTier $t): bool => $t->min_qty <= $quantity)
            ->sortByDesc('min_qty')
            ->first();

        return $matched;
    }

    protected function quoteWholesaleTier(DirectProduct $product, int $quantity): PriceQuoteDto
    {
        $moq = max(1, (int) $product->min_order_qty);
        if ($quantity < $moq) {
            throw new InvalidOrderQuantityException("Minimum wholesale order quantity is {$moq} pieces.");
        }

        $tier = $this->resolveHighestMatchingTier($product, $quantity);
        if ($tier === null || $tier->unit_price_pkr <= 0) {
            throw new InvalidOrderQuantityException("No wholesale pricing tier matches quantity {$quantity}.");
        }

        $unitPrice = (int) $tier->unit_price_pkr;
        $label = $tier->pack_label ?: "Bulk {$tier->min_qty}+ pcs";

        return new PriceQuoteDto(
            quantity: $quantity,
            unitPricePkr: $unitPrice,
            lineTotalPkr: $unitPrice * $quantity,
            orderType: DirectOrder::TYPE_WHOLESALE,
            appliedTierLabel: $label,
            strategyKey: $this->key(),
            isSamplePack: false,
        );
    }

    protected function quoteSingleUnitRetail(DirectProduct $product, int $quantity): PriceQuoteDto
    {
        if ($quantity < 1) {
            throw new InvalidOrderQuantityException('Quantity must be at least 1 piece.');
        }

        $retailPrice = (int) ($product->retail_price_pkr ?? 0);
        if ($retailPrice <= 0) {
            throw new InvalidOrderQuantityException('Single-unit retail pricing is not configured for this SKU.');
        }

        return new PriceQuoteDto(
            quantity: $quantity,
            unitPricePkr: $retailPrice,
            lineTotalPkr: $retailPrice * $quantity,
            orderType: DirectOrder::TYPE_RETAIL,
            appliedTierLabel: 'Single-Unit Retail Price',
            strategyKey: $this->key(),
            isSamplePack: false,
        );
    }
}
