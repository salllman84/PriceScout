<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\StoreListing;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentAndProductPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_department_page_renders_subcategories_brands_pta_filter_and_404_on_invalid_slug(): void
    {
        $this->seed(StoreSeeder::class);

        $priceoye = Store::where('slug', 'priceoye')->firstOrFail();
        $shophive = Store::where('slug', 'shophive')->firstOrFail();
        $czone = Store::where('slug', 'czone')->firstOrFail();

        $ptaPhone = Product::create([
            'slug' => 'apple-iphone-17-pro-256gb-pta-approved',
            'normalized_title' => 'apple iphone 17 pro 256gb pta approved',
            'brand' => 'Apple',
            'model_number' => 'IPHONE 17 PRO',
            'variant_key' => '256GB',
            'pta_status' => 'pta_approved',
            'category' => 'mobiles',
            'department' => 'mobiles',
        ]);

        StoreListing::create([
            'store_id' => $shophive->id,
            'product_id' => $ptaPhone->id,
            'raw_title' => 'Apple iPhone 17 Pro 256GB PTA Approved',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'original_price' => 449999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 449999,
            'product_url' => 'https://www.shophive.com/ip17p-pta',
            'is_active' => true,
            'last_scraped_at' => now()->subMinutes(15),
        ]);

        $nonPtaPhone = Product::create([
            'slug' => 'apple-iphone-17-pro-256gb-non-pta',
            'normalized_title' => 'apple iphone 17 pro 256gb non pta',
            'brand' => 'Apple',
            'model_number' => 'IPHONE 17 PRO',
            'variant_key' => '256GB',
            'pta_status' => 'non_pta',
            'category' => 'mobiles',
            'department' => 'mobiles',
        ]);

        StoreListing::create([
            'store_id' => $priceoye->id,
            'product_id' => $nonPtaPhone->id,
            'raw_title' => 'Apple iPhone 17 Pro 256GB Non PTA',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'original_price' => 334999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 334999,
            'product_url' => 'https://priceoye.pk/ip17p-nonpta',
            'is_active' => true,
            'last_scraped_at' => now()->subMinutes(30),
        ]);

        $gpu = Product::create([
            'slug' => 'msi-rtx-4060-8gb',
            'normalized_title' => 'msi geforce rtx 4060 8gb',
            'brand' => 'MSI',
            'model_number' => 'RTX 4060',
            'variant_key' => '8GB',
            'category' => 'gpus',
            'department' => 'pc-components',
        ]);

        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $gpu->id,
            'raw_title' => 'MSI GeForce RTX 4060 Ventus 2X 8GB',
            'department' => 'pc-components',
            'category' => 'gpus',
            'original_price' => 98000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 98000,
            'product_url' => 'https://www.czone.com.pk/rtx4060',
            'is_active' => true,
        ]);

        // Mobiles department with PTA filter separates PTA Approved vs Non-PTA cleanly.
        $ptaResponse = $this->get('/department/mobiles?pta_status=pta_approved');
        $ptaResponse->assertStatus(200);
        $ptaResponse->assertSee('Mobile Phones');
        $ptaResponse->assertSee('All PTA Tiers');
        $ptaResponse->assertSee('PTA: PTA Approved');
        $ptaResponse->assertSee('Rs. 449,999');
        $ptaResponse->assertDontSee('Rs. 334,999');

        // PC Components department displays subcategory navigation and hides PTA filter.
        $pcResponse = $this->get('/department/pc-components?category=gpus&max_price=100000');
        $pcResponse->assertStatus(200);
        $pcResponse->assertSee('Graphics Cards');
        $pcResponse->assertSee('MSI GeForce RTX 4060 8GB');
        $pcResponse->assertDontSee('All PTA Tiers');

        // Invalid department returns 404.
        $this->get('/department/nonexistent-dept')->assertStatus(404);

        // /search supports ?department= and ?pta_status= filters with removable chips.
        $searchFiltered = $this->get('/search?department=mobiles&pta_status=non_pta');
        $searchFiltered->assertStatus(200);
        $searchFiltered->assertSee('Department: Mobile Phones');
        $searchFiltered->assertSee('PTA: Non-PTA');
        $searchFiltered->assertSee('Rs. 334,999');
        $searchFiltered->assertDontSee('Rs. 449,999');
    }

    public function test_product_page_renders_json_ld_offers_savings_related_and_outbound_tracking(): void
    {
        $this->seed(StoreSeeder::class);

        $priceoye = Store::where('slug', 'priceoye')->firstOrFail();
        $shophive = Store::where('slug', 'shophive')->firstOrFail();

        $product = Product::create([
            'slug' => 'apple-iphone-17-pro-max-256gb-pta-approved',
            'normalized_title' => 'apple iphone 17 pro max 256gb pta approved',
            'brand' => 'Apple',
            'model_number' => 'IPHONE 17 PRO MAX',
            'variant_key' => '256GB',
            'pta_status' => 'pta_approved',
            'category' => 'mobiles',
            'department' => 'mobiles',
            'image_url' => 'https://example.com/iphone17pm.jpg',
        ]);

        $cheapListing = StoreListing::create([
            'store_id' => $priceoye->id,
            'product_id' => $product->id,
            'raw_title' => 'Apple iPhone 17 Pro Max 256GB Official PTA Approved',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'original_price' => 549999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 549999,
            'product_url' => 'https://priceoye.pk/apple-iphone-17-pro-max-256gb',
            'is_active' => true,
            'last_scraped_at' => now()->subHours(2),
        ]);

        $expensiveListing = StoreListing::create([
            'store_id' => $shophive->id,
            'product_id' => $product->id,
            'raw_title' => 'Apple iPhone 17 Pro Max 256GB PTA Approved',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'original_price' => 579999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 579999,
            'product_url' => 'https://www.shophive.com/apple-iphone-17-pro-max-256gb',
            'is_active' => true,
            'last_scraped_at' => now()->subHours(2),
        ]);

        $related = Product::create([
            'slug' => 'samsung-galaxy-s25-ultra-256gb-pta-approved',
            'normalized_title' => 'samsung galaxy s25 ultra 256gb pta approved',
            'brand' => 'Samsung',
            'model_number' => 'GALAXY S25 ULTRA',
            'variant_key' => '256GB',
            'pta_status' => 'pta_approved',
            'category' => 'mobiles',
            'department' => 'mobiles',
        ]);

        StoreListing::create([
            'store_id' => $priceoye->id,
            'product_id' => $related->id,
            'raw_title' => 'Samsung Galaxy S25 Ultra 256GB PTA Approved',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'original_price' => 389999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 389999,
            'product_url' => 'https://priceoye.pk/s25-ultra',
            'is_active' => true,
        ]);

        StoreListing::create([
            'store_id' => $shophive->id,
            'product_id' => $related->id,
            'raw_title' => 'Samsung Galaxy S25 Ultra 256GB PTA Approved',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'original_price' => 399999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 399999,
            'product_url' => 'https://www.shophive.com/s25-ultra',
            'is_active' => true,
        ]);

        $response = $this->get('/product/apple-iphone-17-pro-max-256gb-pta-approved');
        $response->assertStatus(200);
        $response->assertSee('Apple iPhone 17 Pro Max 256GB PTA Approved');
        $response->assertSee('256GB');
        $response->assertSee('PTA Approved');
        $response->assertSee('Save Rs. 30,000');
        $response->assertSee('Lowest Price');
        $response->assertSee('Updated 2 hours ago');
        $response->assertSee('Related Mobile Phones');
        $response->assertSee('Samsung Galaxy S25 Ultra 256GB PTA Approved');
        $response->assertSee('"@type": "AggregateOffer"', false);
        $response->assertSee('"lowPrice": 549999', false);
        $response->assertSee(route('out', $cheapListing), false);

        // Outbound click increments counter and returns 302 redirect with UTM referral params.
        $this->assertSame(0, $cheapListing->outbound_clicks);
        $outResponse = $this->get('/out/'.$cheapListing->id);
        $outResponse->assertStatus(302);
        $outResponse->assertRedirect('https://priceoye.pk/apple-iphone-17-pro-max-256gb?utm_source=pricescout&utm_medium=referral');

        $cheapListing->refresh();
        $expensiveListing->refresh();
        $this->assertSame(1, $cheapListing->outbound_clicks);
        $this->assertSame(0, $expensiveListing->outbound_clicks);

        // Nonexistent slug returns 404.
        $this->get('/product/does-not-exist-slug')->assertStatus(404);
    }

    public function test_api_suggest_returns_matching_products_and_handles_short_queries(): void
    {
        $this->seed(StoreSeeder::class);
        $priceoye = Store::where('slug', 'priceoye')->firstOrFail();

        $phone = Product::create([
            'slug' => 'apple-iphone-16-128gb-pta-approved',
            'normalized_title' => 'apple iphone 16 128gb pta approved',
            'brand' => 'Apple',
            'model_number' => 'IPHONE 16',
            'variant_key' => '128GB',
            'pta_status' => 'pta_approved',
            'category' => 'mobiles',
            'department' => 'mobiles',
            'image_url' => 'https://example.com/ip16.jpg',
        ]);

        StoreListing::create([
            'store_id' => $priceoye->id,
            'product_id' => $phone->id,
            'raw_title' => 'Apple iPhone 16 128GB PTA Approved',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'original_price' => 299999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 299999,
            'product_url' => 'https://priceoye.pk/iphone-16',
            'is_active' => true,
        ]);

        $this->getJson('/api/suggest?q=a')->assertStatus(200)->assertExactJson([]);

        $suggest = $this->getJson('/api/suggest?q=iphone');
        $suggest->assertStatus(200);
        $suggest->assertJsonCount(1);
        $suggest->assertJsonFragment([
            'slug' => 'apple-iphone-16-128gb-pta-approved',
            'department' => 'mobiles',
            'department_label' => 'Mobile Phones',
            'variant_key' => '128GB',
            'pta_label' => 'PTA Approved',
            'formatted_price' => 'Rs. 299,999',
            'store_count' => 1,
        ]);
    }
}
