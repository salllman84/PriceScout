<?php

namespace Tests\Unit;

use App\Domain\Commerce\Pricing\HybridPricingStrategy;
use App\Domain\Commerce\Pricing\InvalidOrderQuantityException;
use App\Domain\Commerce\Pricing\PricingStrategyFactory;
use App\Domain\Commerce\Pricing\SingleUnitRetailPricingStrategy;
use App\Domain\Commerce\Pricing\WholesaleTierPricingStrategy;
use App\Models\DirectOrder;
use App\Models\DirectProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommercePricingStrategyTest extends TestCase
{
    use RefreshDatabase;

    private function createCable(string $mode, ?int $retailPrice = 450, bool $allowSample = true): DirectProduct
    {
        $product = DirectProduct::create([
            'sku' => 'TEST-'.strtoupper($mode),
            'title' => "Test {$mode} Cable",
            'slug' => "test-{$mode}-cable",
            'connector_from' => 'Type-C',
            'connector_to' => 'Type-C',
            'power_wattage' => 65,
            'selling_mode' => $mode,
            'min_order_qty' => 100,
            'retail_price_pkr' => $retailPrice,
            'cost_price_pkr' => 150,
            'stock_qty' => 1000,
            'allow_sample_pack' => $allowSample,
            'sample_pack_qty' => 5,
            'sample_pack_price_pkr' => 1500,
            'is_active' => true,
        ]);

        $product->orderedTiers()->createMany([
            ['min_qty' => 100, 'max_qty' => 199, 'unit_price_pkr' => 300, 'pack_label' => 'Box (100 pcs)'],
            ['min_qty' => 200, 'max_qty' => 499, 'unit_price_pkr' => 270, 'pack_label' => 'Pack (200 pcs)'],
            ['min_qty' => 500, 'max_qty' => null, 'unit_price_pkr' => 240, 'pack_label' => 'Master Carton (500 pcs)'],
        ]);

        return $product->load('orderedTiers');
    }

    public function test_wholesale_strategy_enforces_moq_resolves_tiers_and_supports_sample_pack(): void
    {
        $product = $this->createCable(DirectProduct::MODE_WHOLESALE_ONLY, null, true);
        $factory = new PricingStrategyFactory();
        $strategy = $factory->forProduct($product);

        $this->assertInstanceOf(WholesaleTierPricingStrategy::class, $strategy);
        $this->assertSame(100, $strategy->minimumQuantity($product));

        // 100 / 250 / 500 bulk tiers
        $q100 = $strategy->quote($product, 100);
        $this->assertSame(300, $q100->unitPricePkr);
        $this->assertSame(30000, $q100->lineTotalPkr);
        $this->assertSame(DirectOrder::TYPE_WHOLESALE, $q100->orderType);
        $this->assertSame('Box (100 pcs)', $q100->appliedTierLabel);

        $q250 = $strategy->quote($product, 250);
        $this->assertSame(270, $q250->unitPricePkr);
        $this->assertSame(67500, $q250->lineTotalPkr);
        $this->assertSame('Pack (200 pcs)', $q250->appliedTierLabel);

        $q600 = $strategy->quote($product, 600);
        $this->assertSame(240, $q600->unitPricePkr);
        $this->assertSame(144000, $q600->lineTotalPkr);

        // Sample pack overrides quantity to sample_pack_qty and uses sample_pack_price_pkr
        $sample = $strategy->quote($product, 1, true);
        $this->assertSame(5, $sample->quantity);
        $this->assertSame(1500, $sample->lineTotalPkr);
        $this->assertSame(DirectOrder::TYPE_SAMPLE_PACK, $sample->orderType);

        // Below MOQ without sample pack throws InvalidOrderQuantityException
        $this->expectException(InvalidOrderQuantityException::class);
        $strategy->quote($product, 50, false);
    }

    public function test_retail_only_strategy_prices_single_unit_cleanly(): void
    {
        $product = $this->createCable(DirectProduct::MODE_RETAIL_ONLY, 599, false);
        $strategy = (new PricingStrategyFactory())->forProduct($product);

        $this->assertInstanceOf(SingleUnitRetailPricingStrategy::class, $strategy);
        $this->assertSame(1, $strategy->minimumQuantity($product));

        $quote = $strategy->quote($product, 3);
        $this->assertSame(599, $quote->unitPricePkr);
        $this->assertSame(1797, $quote->lineTotalPkr);
        $this->assertSame(DirectOrder::TYPE_RETAIL, $quote->orderType);
    }

    public function test_hybrid_strategy_auto_switches_from_retail_to_wholesale_at_moq(): void
    {
        $product = $this->createCable(DirectProduct::MODE_HYBRID, 450, true);
        $strategy = (new PricingStrategyFactory())->forProduct($product);

        $this->assertInstanceOf(HybridPricingStrategy::class, $strategy);
        $this->assertSame(1, $strategy->minimumQuantity($product));

        // 1-99 units -> Retail price
        $q1 = $strategy->quote($product, 1);
        $this->assertSame(450, $q1->unitPricePkr);
        $this->assertSame(450, $q1->lineTotalPkr);
        $this->assertSame(DirectOrder::TYPE_RETAIL, $q1->orderType);

        $q99 = $strategy->quote($product, 99);
        $this->assertSame(450, $q99->unitPricePkr);
        $this->assertSame(DirectOrder::TYPE_RETAIL, $q99->orderType);

        // 100+ units -> Automatically switches to wholesale tiers
        $q100 = $strategy->quote($product, 100);
        $this->assertSame(300, $q100->unitPricePkr);
        $this->assertSame(30000, $q100->lineTotalPkr);
        $this->assertSame(DirectOrder::TYPE_WHOLESALE, $q100->orderType);
    }
}
