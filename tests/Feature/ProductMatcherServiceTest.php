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
}
