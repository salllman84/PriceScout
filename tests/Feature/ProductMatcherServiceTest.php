<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\StoreListing;
use App\Services\ProductMatcherService;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductMatcherServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_product_with_different_store_titles_groups_into_one_product(): void
    {
        $this->seed(StoreSeeder::class);

        $czone = Store::where('slug', 'czone')->firstOrFail();
        $junaid = Store::where('slug', 'junaidtech')->firstOrFail();
        $rbtech = Store::where('slug', 'rb-tech-games')->firstOrFail();
        $ocuk = Store::where('slug', 'overclockers-uk')->firstOrFail();

        $l1 = StoreListing::create([
            'store_id' => $czone->id,
            'raw_title' => 'Logitech H111 Stereo 3.5mm Multi-Device Headset - 981-000588',
            'original_price' => 2100.00,
            'currency' => 'PKR',
            'normalized_price_pkr' => 2100.00,
            'product_url' => 'https://www.czone.com.pk/h111',
            'image_url' => 'https://example.com/h111.jpg',
            'is_active' => true,
        ]);

        $l2 = StoreListing::create([
            'store_id' => $junaid->id,
            'raw_title' => 'Logitech H111 Wired Headset, Stereo Headphones - Black',
            'original_price' => 2299.00,
            'currency' => 'PKR',
            'normalized_price_pkr' => 2299.00,
            'product_url' => 'https://junaidtech.pk/h111',
            'is_active' => true,
        ]);

        $l3 = StoreListing::create([
            'store_id' => $rbtech->id,
            'raw_title' => 'Razer DeathAdder Essential Gaming Mouse – Mercury White',
            'original_price' => 5999.00,
            'currency' => 'PKR',
            'normalized_price_pkr' => 5999.00,
            'product_url' => 'https://rbtechngames.com/deathadder-essential',
            'is_active' => true,
        ]);

        $l4 = StoreListing::create([
            'store_id' => $ocuk->id,
            'raw_title' => 'Razer Deathadder Essential Ergonomic USB Optical Wired Gaming Mouse - Black (RZ01-03850100-R3M1)',
            'original_price' => 14.99,
            'currency' => 'GBP',
            'normalized_price_pkr' => 5246.50,
            'product_url' => 'https://www.overclockers.co.uk/deathadder-essential',
            'is_active' => true,
        ]);

        $summary = app(ProductMatcherService::class)->matchAll();

        $this->assertSame(4, $summary['processed']);
        $this->assertSame(4, $summary['matched_by_model']);
        $this->assertSame(2, $summary['total_products']);
        $this->assertSame(2, $summary['multi_store_products']);

        $l1->refresh();
        $l2->refresh();
        $l3->refresh();
        $l4->refresh();

        $this->assertSame($l1->product_id, $l2->product_id);
        $this->assertSame('Logitech', $l1->product->brand);
        $this->assertSame('H111', $l1->product->model_number);
        $this->assertSame('https://example.com/h111.jpg', $l1->product->image_url);

        $this->assertSame($l3->product_id, $l4->product_id);
        $this->assertSame('Razer', $l3->product->brand);
        $this->assertSame('DEATHADDER ESSENTIAL', $l3->product->model_number);
    }

    public function test_different_models_from_same_brand_stay_separate(): void
    {
        $this->seed(StoreSeeder::class);
        $zah = Store::where('slug', 'zah-computers')->firstOrFail();

        $f87 = StoreListing::create([
            'store_id' => $zah->id,
            'raw_title' => 'AULA F87 Tri-Mode Wireless Mechanical Gaming Keyboard',
            'original_price' => 13500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 13500,
            'product_url' => 'https://zahcomputers.pk/f87',
            'is_active' => true,
        ]);

        $f87Pro = StoreListing::create([
            'store_id' => $zah->id,
            'raw_title' => 'AULA F87 Pro TKL Mechanical Wireless RGB Gaming Keyboard',
            'original_price' => 13999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 13999,
            'product_url' => 'https://zahcomputers.pk/f87-pro',
            'is_active' => true,
        ]);

        $f87ProV2 = StoreListing::create([
            'store_id' => $zah->id,
            'raw_title' => 'AULA F87 Pro V2 Wireless Mechanical Gaming Keyboard',
            'original_price' => 14500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 14500,
            'product_url' => 'https://zahcomputers.pk/f87-pro-v2',
            'is_active' => true,
        ]);

        app(ProductMatcherService::class)->matchAll();

        $f87->refresh();
        $f87Pro->refresh();
        $f87ProV2->refresh();

        $this->assertCount(3, array_unique([$f87->product_id, $f87Pro->product_id, $f87ProV2->product_id]));
        $this->assertSame('F87', $f87->product->model_number);
        $this->assertSame('F87 PRO', $f87Pro->product->model_number);
        $this->assertSame('F87 PRO V2', $f87ProV2->product->model_number);
    }

    public function test_unmatchable_titles_and_spec_tokens_fall_back_to_standalone_products(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();

        $matcher = app(ProductMatcherService::class);
        $this->assertNull($matcher->extractModelNumber('Generic 2.4G Wireless 1000DPI RGB USB Optical Mouse 50mm', null));

        $unmatched = StoreListing::create([
            'store_id' => $czone->id,
            'raw_title' => 'Xiaomi Type-C Earphones, 2.4G Ready, 1000DPI Promo, Black, USB',
            'original_price' => 1900.00,
            'currency' => 'PKR',
            'normalized_price_pkr' => 1900.00,
            'product_url' => 'https://www.czone.com.pk/xiaomi-earphones',
            'is_active' => true,
        ]);

        $summary = $matcher->matchAll();
        $unmatched->refresh();

        $this->assertSame(1, $summary['standalone']);
        $this->assertNotNull($unmatched->product_id);
        $this->assertSame('Xiaomi', $unmatched->product->brand);
        $this->assertNull($unmatched->product->model_number);
    }

    public function test_matching_is_idempotent_across_reruns(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();
        $junaid = Store::where('slug', 'junaidtech')->firstOrFail();

        StoreListing::create([
            'store_id' => $czone->id,
            'raw_title' => 'A4Tech OP-750S V-Track Mouse, 1200 DPI Optical Sensor',
            'original_price' => 1000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 1000,
            'product_url' => 'https://www.czone.com.pk/op750s',
            'is_active' => true,
        ]);

        StoreListing::create([
            'store_id' => $junaid->id,
            'raw_title' => 'A4Tech OP-750S Wired Silent Click Mouse - Black',
            'original_price' => 1299,
            'currency' => 'PKR',
            'normalized_price_pkr' => 1299,
            'product_url' => 'https://junaidtech.pk/op750s',
            'is_active' => true,
        ]);

        StoreListing::create([
            'store_id' => $czone->id,
            'raw_title' => 'Generic Unbranded Wrist Rest Black',
            'original_price' => 500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 500,
            'product_url' => 'https://www.czone.com.pk/wrist-rest',
            'is_active' => true,
        ]);

        $matcher = app(ProductMatcherService::class);
        $firstRun = $matcher->matchAll();
        $firstIds = StoreListing::orderBy('id')->pluck('product_id')->all();

        $secondRun = $matcher->matchAll();
        $secondIds = StoreListing::orderBy('id')->pluck('product_id')->all();

        $this->assertSame(2, $firstRun['total_products']);
        $this->assertSame(2, $secondRun['total_products']);
        $this->assertSame($firstIds, $secondIds);
    }

    public function test_mobile_storage_variants_and_pta_statuses_never_merge(): void
    {
        $this->seed(StoreSeeder::class);

        $priceoye = Store::where('slug', 'priceoye')->firstOrFail();
        $megapk = Store::where('slug', 'mega-pk')->firstOrFail();
        $shophive = Store::where('slug', 'shophive')->firstOrFail();

        $pta256A = StoreListing::create([
            'store_id' => $shophive->id,
            'department' => 'mobiles',
            'category' => 'mobiles',
            'raw_title' => 'Apple iPhone 17 Pro Max 256GB PTA Approved',
            'original_price' => 549999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 549999,
            'product_url' => 'https://www.shophive.com/ip17pm-256-pta',
            'is_active' => true,
        ]);

        $pta256B = StoreListing::create([
            'store_id' => $priceoye->id,
            'department' => 'mobiles',
            'category' => 'mobiles',
            'raw_title' => 'Apple iPhone 17 Pro Max 256GB Official PTA Approved',
            'original_price' => 539999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 539999,
            'product_url' => 'https://priceoye.pk/ip17pm-256-pta',
            'is_active' => true,
        ]);

        $nonPta256 = StoreListing::create([
            'store_id' => $megapk->id,
            'department' => 'mobiles',
            'category' => 'mobiles',
            'raw_title' => 'Apple iPhone 17 Pro Max 256GB Storage NON PTA',
            'original_price' => 369999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 369999,
            'product_url' => 'https://www.mega.pk/ip17pm-256-nonpta',
            'is_active' => true,
        ]);

        $jv256 = StoreListing::create([
            'store_id' => $megapk->id,
            'department' => 'mobiles',
            'category' => 'mobiles',
            'raw_title' => 'Apple iPhone 17 Pro Max 256GB JV Sim Locked',
            'original_price' => 329999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 329999,
            'product_url' => 'https://www.mega.pk/ip17pm-256-jv',
            'is_active' => true,
        ]);

        $pta512 = StoreListing::create([
            'store_id' => $shophive->id,
            'department' => 'mobiles',
            'category' => 'mobiles',
            'raw_title' => 'Apple iPhone 17 Pro Max 512GB PTA Approved',
            'original_price' => 599999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 599999,
            'product_url' => 'https://www.shophive.com/ip17pm-512-pta',
            'is_active' => true,
        ]);

        $summary = app(ProductMatcherService::class)->matchAll();

        $this->assertSame(4, $summary['total_products']);

        $pta256A->refresh();
        $pta256B->refresh();
        $nonPta256->refresh();
        $jv256->refresh();
        $pta512->refresh();

        $this->assertSame($pta256A->product_id, $pta256B->product_id);
        $this->assertSame('256GB', $pta256A->product->variant_key);
        $this->assertSame('pta_approved', $pta256A->product->pta_status);
        $this->assertSame('mobiles', $pta256A->product->department);

        $this->assertCount(4, array_unique([
            $pta256A->product_id,
            $nonPta256->product_id,
            $jv256->product_id,
            $pta512->product_id,
        ]));

        $this->assertSame('non_pta', $nonPta256->product->pta_status);
        $this->assertSame('jv', $jv256->product->pta_status);
        $this->assertSame('512GB', $pta512->product->variant_key);
        $this->assertCount(4, Product::distinct('slug')->pluck('slug'));
    }

    public function test_gpu_vram_psu_wattage_ssd_and_laptop_configs_stay_separated(): void
    {
        $this->seed(StoreSeeder::class);

        $czone = Store::where('slug', 'czone')->firstOrFail();
        $paklap = Store::where('slug', 'paklap')->firstOrFail();
        $priceoye = Store::where('slug', 'priceoye')->firstOrFail();
        $shophive = Store::where('slug', 'shophive')->firstOrFail();

        $rx8A = StoreListing::create([
            'store_id' => $paklap->id,
            'department' => 'pc-components',
            'category' => 'gpus',
            'raw_title' => 'Gigabyte Radeon RX 9060 XT 8GB GDDR6 Graphics Card',
            'original_price' => 161000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 161000,
            'product_url' => 'https://www.paklap.pk/rx9060xt-8g',
            'is_active' => true,
        ]);

        $rx8B = StoreListing::create([
            'store_id' => $czone->id,
            'department' => 'pc-components',
            'category' => 'gpus',
            'raw_title' => 'Gigabyte Radeon RX 9060 XT GAMING OC 8G Graphics Card',
            'original_price' => 159800,
            'currency' => 'PKR',
            'normalized_price_pkr' => 159800,
            'product_url' => 'https://www.czone.com.pk/rx9060xt-8g',
            'is_active' => true,
        ]);

        $rx16 = StoreListing::create([
            'store_id' => $paklap->id,
            'department' => 'pc-components',
            'category' => 'gpus',
            'raw_title' => 'Gigabyte Radeon RX 9060 XT 16GB GDDR6 Graphics Card',
            'original_price' => 231000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 231000,
            'product_url' => 'https://www.paklap.pk/rx9060xt-16g',
            'is_active' => true,
        ]);

        $psu650 = StoreListing::create([
            'store_id' => $czone->id,
            'department' => 'pc-components',
            'category' => 'psus',
            'raw_title' => 'Super Flower Zillion 650W 80 Plus Bronze Power Supply',
            'original_price' => 14500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 14500,
            'product_url' => 'https://www.czone.com.pk/zillion-650w',
            'is_active' => true,
        ]);

        $psu750 = StoreListing::create([
            'store_id' => $czone->id,
            'department' => 'pc-components',
            'category' => 'psus',
            'raw_title' => 'Super Flower Zillion 750W 80 Plus Bronze Power Supply',
            'original_price' => 17500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 17500,
            'product_url' => 'https://www.czone.com.pk/zillion-750w',
            'is_active' => true,
        ]);

        $lap8A = StoreListing::create([
            'store_id' => $shophive->id,
            'department' => 'laptops',
            'category' => 'laptops',
            'raw_title' => 'HP ProBook 460 G11 Intel Core Ultra 7 155U 8GB RAM 512GB SSD',
            'original_price' => 299000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 299000,
            'product_url' => 'https://www.shophive.com/probook-460-g11-8-512',
            'is_active' => true,
        ]);

        $lap8B = StoreListing::create([
            'store_id' => $priceoye->id,
            'department' => 'laptops',
            'category' => 'laptops',
            'raw_title' => 'HP ProBook 460 G11 Notebook PC Intel Core Ultra 7 Processor 155U (8GB-512GB)',
            'original_price' => 289000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 289000,
            'product_url' => 'https://priceoye.pk/probook-460-g11-8-512',
            'is_active' => true,
        ]);

        $lap16 = StoreListing::create([
            'store_id' => $shophive->id,
            'department' => 'laptops',
            'category' => 'laptops',
            'raw_title' => 'HP ProBook 460 G11 Intel Core Ultra 7 155U 16GB RAM 512GB SSD',
            'original_price' => 329000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 329000,
            'product_url' => 'https://www.shophive.com/probook-460-g11-16-512',
            'is_active' => true,
        ]);

        app(ProductMatcherService::class)->matchAll();

        $rx8A->refresh();
        $rx8B->refresh();
        $rx16->refresh();
        $psu650->refresh();
        $psu750->refresh();
        $lap8A->refresh();
        $lap8B->refresh();
        $lap16->refresh();

        $this->assertSame($rx8A->product_id, $rx8B->product_id);
        $this->assertNotSame($rx8A->product_id, $rx16->product_id);
        $this->assertSame('8GB', $rx8A->product->variant_key);
        $this->assertSame('16GB', $rx16->product->variant_key);

        $this->assertNotSame($psu650->product_id, $psu750->product_id);
        $this->assertSame('650W', $psu650->product->variant_key);
        $this->assertSame('750W', $psu750->product->variant_key);

        $this->assertSame($lap8A->product_id, $lap8B->product_id);
        $this->assertNotSame($lap8A->product_id, $lap16->product_id);
        $this->assertSame('8GB-512GB', $lap8A->product->variant_key);
        $this->assertSame('16GB-512GB', $lap16->product->variant_key);
    }

    public function test_unique_slugs_are_generated_for_colliding_standalone_products(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();

        $first = StoreListing::create([
            'store_id' => $czone->id,
            'department' => 'accessories',
            'category' => 'cables-hubs',
            'raw_title' => 'Generic Braided USB-C Cable Black',
            'original_price' => 800,
            'currency' => 'PKR',
            'normalized_price_pkr' => 800,
            'product_url' => 'https://www.czone.com.pk/cable-1',
            'is_active' => true,
        ]);

        $second = StoreListing::create([
            'store_id' => $czone->id,
            'department' => 'accessories',
            'category' => 'cables-hubs',
            'raw_title' => 'Generic Braided USB-C Cable White',
            'original_price' => 850,
            'currency' => 'PKR',
            'normalized_price_pkr' => 850,
            'product_url' => 'https://www.czone.com.pk/cable-2',
            'is_active' => true,
        ]);

        app(ProductMatcherService::class)->matchAll();

        $first->refresh();
        $second->refresh();

        $this->assertNotNull($first->product->slug);
        $this->assertNotNull($second->product->slug);
        $this->assertNotSame($first->product->slug, $second->product->slug);
    }
}
