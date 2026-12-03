<?php

namespace Database\Seeders;

use App\Models\DirectProduct;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds PriceScout's 4 starter manufactured mobile charging & data cable SKUs.
 */
class DirectProductSeeder extends Seeder
{
    public function run(): void
    {
        if (DirectProduct::query()->exists()) {
            return;
        }

        $catalog = [
            [
                'product' => [
                    'sku' => 'PS-AB-18W',
                    'title' => 'USB-A to Micro-USB (Type-B) 18W Fast Cable (1m)',
                    'slug' => 'usb-a-to-type-b-18w-fast-cable-1m',
                    'connector_from' => 'USB-A',
                    'connector_to' => 'Type-B',
                    'power_wattage' => 18,
                    'length_cm' => 100,
                    'material' => 'Heavy-Duty Braided Nylon',
                    'supported_protocols' => 'QC 3.0 / 3A Fast Charge / 480Mbps Data',
                    'image_url' => '/images/cables/usb-a-to-type-b.svg',
                    'description' => 'Factory-direct copper-core Micro-USB cable engineered for daily shopkeeper stock turnover across feature & budget smartphones.',
                    'selling_mode' => DirectProduct::MODE_WHOLESALE_ONLY,
                    'min_order_qty' => 100,
                    'retail_price_pkr' => null,
                    'cost_price_pkr' => 105,
                    'stock_qty' => 2400,
                    'low_stock_threshold' => 150,
                    'warranty_months' => 6,
                    'allow_sample_pack' => true,
                    'sample_pack_qty' => 5,
                    'sample_pack_price_pkr' => 950,
                    'is_active' => true,
                ],
                'tiers' => [
                    ['min_qty' => 100, 'max_qty' => 199, 'unit_price_pkr' => 165, 'pack_label' => 'Box (100 pcs)'],
                    ['min_qty' => 200, 'max_qty' => 499, 'unit_price_pkr' => 148, 'pack_label' => 'Pack (200 pcs)'],
                    ['min_qty' => 500, 'max_qty' => null, 'unit_price_pkr' => 132, 'pack_label' => 'Master Carton (500 pcs)'],
                ],
            ],
            [
                'product' => [
                    'sku' => 'PS-AC-33W',
                    'title' => 'USB-A to Type-C 33W Turbo Charge Cable (1m)',
                    'slug' => 'usb-a-to-type-c-33w-turbo-charge-cable-1m',
                    'connector_from' => 'USB-A',
                    'connector_to' => 'Type-C',
                    'power_wattage' => 33,
                    'length_cm' => 100,
                    'material' => 'Double-Braided TPE + Aluminum Shell',
                    'supported_protocols' => 'QC 4.0 / Xiaomi Turbo / VOOC Compatible',
                    'image_url' => '/images/cables/usb-a-to-type-c.svg',
                    'description' => 'High-demand 33W USB-A to Type-C data and fast-charging cable supporting Pakistani midrange & flagship Android chargers.',
                    'selling_mode' => DirectProduct::MODE_HYBRID,
                    'min_order_qty' => 100,
                    'retail_price_pkr' => 420,
                    'cost_price_pkr' => 135,
                    'stock_qty' => 3000,
                    'low_stock_threshold' => 200,
                    'warranty_months' => 6,
                    'allow_sample_pack' => true,
                    'sample_pack_qty' => 5,
                    'sample_pack_price_pkr' => 1250,
                    'is_active' => true,
                ],
                'tiers' => [
                    ['min_qty' => 100, 'max_qty' => 199, 'unit_price_pkr' => 225, 'pack_label' => 'Box (100 pcs)'],
                    ['min_qty' => 200, 'max_qty' => 499, 'unit_price_pkr' => 198, 'pack_label' => 'Pack (200 pcs)'],
                    ['min_qty' => 500, 'max_qty' => null, 'unit_price_pkr' => 175, 'pack_label' => 'Master Carton (500 pcs)'],
                ],
            ],
            [
                'product' => [
                    'sku' => 'PS-CC-65W',
                    'title' => 'Type-C to Type-C 65W PD Laptop & Mobile Cable (1.2m)',
                    'slug' => 'type-c-to-type-c-65w-pd-laptop-mobile-cable',
                    'connector_from' => 'Type-C',
                    'connector_to' => 'Type-C',
                    'power_wattage' => 65,
                    'length_cm' => 120,
                    'material' => 'Aramid-Reinforced Braided Nylon',
                    'supported_protocols' => 'USB PD 3.0 / PPS 65W / MacBook & Samsung Super Fast',
                    'image_url' => '/images/cables/type-c-to-type-c.svg',
                    'description' => 'Built for 65W laptops, tablets, Samsung Super Fast Charging, and modern USB-C smartphones with reinforced SR strain relief.',
                    'selling_mode' => DirectProduct::MODE_HYBRID,
                    'min_order_qty' => 100,
                    'retail_price_pkr' => 690,
                    'cost_price_pkr' => 235,
                    'stock_qty' => 1800,
                    'low_stock_threshold' => 150,
                    'warranty_months' => 12,
                    'allow_sample_pack' => true,
                    'sample_pack_qty' => 5,
                    'sample_pack_price_pkr' => 2100,
                    'is_active' => true,
                ],
                'tiers' => [
                    ['min_qty' => 100, 'max_qty' => 199, 'unit_price_pkr' => 385, 'pack_label' => 'Box (100 pcs)'],
                    ['min_qty' => 200, 'max_qty' => 499, 'unit_price_pkr' => 345, 'pack_label' => 'Pack (200 pcs)'],
                    ['min_qty' => 500, 'max_qty' => null, 'unit_price_pkr' => 310, 'pack_label' => 'Master Carton (500 pcs)'],
                ],
            ],
            [
                'product' => [
                    'sku' => 'PS-CL-27W',
                    'title' => 'Type-C to iPhone Lightning 27W PD Premium Cable (1m)',
                    'slug' => 'type-c-to-iphone-lightning-27w-pd-cable-1m',
                    'connector_from' => 'Type-C',
                    'connector_to' => 'Lightning',
                    'power_wattage' => 27,
                    'length_cm' => 100,
                    'material' => 'Soft-Touch Kevlar Weave + Zinc Alloy',
                    'supported_protocols' => 'PD 27W Fast Charge / iOS Stable Data Sync',
                    'image_url' => '/images/cables/type-c-to-lightning.svg',
                    'description' => 'High-margin wholesale iPhone PD fast charging cable engineered with C94-grade terminal stability for mobile retail counters.',
                    'selling_mode' => DirectProduct::MODE_WHOLESALE_ONLY,
                    'min_order_qty' => 100,
                    'retail_price_pkr' => null,
                    'cost_price_pkr' => 195,
                    'stock_qty' => 1500,
                    'low_stock_threshold' => 120,
                    'warranty_months' => 6,
                    'allow_sample_pack' => true,
                    'sample_pack_qty' => 5,
                    'sample_pack_price_pkr' => 1850,
                    'is_active' => true,
                ],
                'tiers' => [
                    ['min_qty' => 100, 'max_qty' => 199, 'unit_price_pkr' => 330, 'pack_label' => 'Box (100 pcs)'],
                    ['min_qty' => 200, 'max_qty' => 499, 'unit_price_pkr' => 295, 'pack_label' => 'Pack (200 pcs)'],
                    ['min_qty' => 500, 'max_qty' => null, 'unit_price_pkr' => 265, 'pack_label' => 'Master Carton (500 pcs)'],
                ],
            ],
        ];

        foreach ($catalog as $entry) {
            $product = DirectProduct::query()->create($entry['product']);
            foreach ($entry['tiers'] as $tier) {
                $product->orderedTiers()->create($tier);
            }
        }
    }
}
