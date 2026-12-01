<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ScrapeLog;
use App\Models\Store;
use App\Models\StoreListing;
use App\Services\CatalogNavigationService;
use App\Services\ProductMatcherService;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class Phase10MonetizationAndDealsTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_drop_detection_during_rematch_updates_badges_and_deals_page(): void
    {
        $this->seed(StoreSeeder::class);

        $czone = Store::where('slug', 'czone')->firstOrFail();
        $zah = Store::where('slug', 'zah-computers')->firstOrFail();

        $listingA = StoreListing::create([
            'store_id' => $czone->id,
            'raw_title' => 'Logitech G502 HERO Gaming Mouse',
            'department' => 'accessories',
            'category' => 'mice',
            'original_price' => 15000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 15000,
            'product_url' => 'https://www.czone.com.pk/g502-drop-test',
            'is_active' => true,
        ]);

        $listingB = StoreListing::create([
            'store_id' => $zah->id,
            'raw_title' => 'Logitech G502 HERO Wired Mouse',
            'department' => 'accessories',
            'category' => 'mice',
            'original_price' => 17000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 17000,
            'product_url' => 'https://zahcomputers.pk/g502-drop-test',
            'is_active' => true,
        ]);

        $matcher = app(ProductMatcherService::class);
        $matcher->matchAll();

        $product = Product::firstOrFail();
        $this->assertEquals(15000.0, $product->current_min_price_pkr);
        $this->assertNull($product->previous_min_price_pkr);
        $this->assertNull($product->price_dropped_at);

        // Before any drop exists, /deals gracefully falls back to top multi-store savings.
        $fallbackDeals = $this->get('/deals');
        $fallbackDeals->assertStatus(200);
        $fallbackDeals->assertSee('Top Multi-Store Deals');
        $fallbackDeals->assertSee('Save Rs. 2,000');

        // Simulate lower price found on re-scrape.
        $listingA->update(['original_price' => 12000, 'normalized_price_pkr' => 12000]);
        $matcher->matchAll();

        $product->refresh();
        $this->assertEquals(12000.0, $product->current_min_price_pkr);
        $this->assertEquals(15000.0, $product->previous_min_price_pkr);
        $this->assertNotNull($product->price_dropped_at);
        $this->assertTrue($product->hasPriceDrop());
        $this->assertEquals(3000.0, $product->priceDropAmount());

        $recordedDropTimestamp = $product->price_dropped_at->toIso8601String();

        // Re-running matcher with unchanged prices must preserve the drop badge.
        $matcher->matchAll();
        $product->refresh();
        $this->assertEquals(15000.0, $product->previous_min_price_pkr);
        $this->assertSame($recordedDropTimestamp, $product->price_dropped_at?->toIso8601String());

        // Badge appears on /deals, /product/{slug}, /search, and / showcase cards.
        $dealsPage = $this->get('/deals');
        $dealsPage->assertStatus(200);
        $dealsPage->assertSee('Recent Price Drops');
        $dealsPage->assertSee('↓ Dropped Rs. 3,000');

        $productPage = $this->get('/product/'.$product->slug);
        $productPage->assertStatus(200);
        $productPage->assertSee('↓ Dropped Rs. 3,000');
        $productPage->assertSee('was Rs. 15,000');

        $searchPage = $this->get('/search?q=G502');
        $searchPage->assertStatus(200);
        $searchPage->assertSee('↓ Dropped Rs. 3,000');

        $homePage = $this->get('/');
        $homePage->assertStatus(200);
        $homePage->assertSee('↓ Dropped Rs. 3,000');

        // Price increase resets previous drop state cleanly.
        $listingA->update(['original_price' => 16500, 'normalized_price_pkr' => 16500]);
        $listingB->update(['original_price' => 17500, 'normalized_price_pkr' => 17500]);
        $matcher->matchAll();

        $product->refresh();
        $this->assertEquals(16500.0, $product->current_min_price_pkr);
        $this->assertNull($product->previous_min_price_pkr);
        $this->assertNull($product->price_dropped_at);
        $this->assertFalse($product->hasPriceDrop());
    }

    public function test_programmatic_budget_landing_pages_render_seo_meta_and_sitemap_links(): void
    {
        $this->seed(StoreSeeder::class);

        $priceoye = Store::where('slug', 'priceoye')->firstOrFail();
        $czone = Store::where('slug', 'czone')->firstOrFail();

        $budgetPhone = Product::create([
            'slug' => 'samsung-galaxy-a06-128gb',
            'normalized_title' => 'samsung galaxy a06 128gb',
            'brand' => 'Samsung',
            'model_number' => 'GALAXY A06',
            'variant_key' => '128GB',
            'category' => 'mobiles',
            'department' => 'mobiles',
        ]);

        StoreListing::create([
            'store_id' => $priceoye->id,
            'product_id' => $budgetPhone->id,
            'raw_title' => 'Samsung Galaxy A06 128GB',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'original_price' => 31999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 31999,
            'product_url' => 'https://priceoye.pk/a06',
            'is_active' => true,
        ]);

        $flagshipPhone = Product::create([
            'slug' => 'apple-iphone-16-256gb',
            'normalized_title' => 'apple iphone 16 256gb',
            'brand' => 'Apple',
            'model_number' => 'IPHONE 16',
            'variant_key' => '256GB',
            'category' => 'mobiles',
            'department' => 'mobiles',
        ]);

        StoreListing::create([
            'store_id' => $priceoye->id,
            'product_id' => $flagshipPhone->id,
            'raw_title' => 'Apple iPhone 16 256GB',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'original_price' => 329999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 329999,
            'product_url' => 'https://priceoye.pk/iphone16',
            'is_active' => true,
        ]);

        $gpu = Product::create([
            'slug' => 'zotac-rtx-4060-8gb',
            'normalized_title' => 'zotac gaming rtx 4060 8gb',
            'brand' => 'ZOTAC',
            'model_number' => 'RTX 4060',
            'variant_key' => '8GB',
            'category' => 'gpus',
            'department' => 'pc-components',
        ]);

        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $gpu->id,
            'raw_title' => 'ZOTAC Gaming GeForce RTX 4060 8GB',
            'department' => 'pc-components',
            'category' => 'gpus',
            'original_price' => 96500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 96500,
            'product_url' => 'https://www.czone.com.pk/rtx-4060-zotac',
            'is_active' => true,
        ]);

        $mobilesBudget = $this->get('/mobiles/under-50000?sort=price_desc');
        $mobilesBudget->assertStatus(200);
        $mobilesBudget->assertSee('<title>Best Mobile Phones Under Rs. 50,000 in Pakistan | PriceScout</title>', false);
        $mobilesBudget->assertSee('<link rel="canonical" href="'.route('budget.department', ['department' => 'mobiles', 'budget' => 50000]).'">', false);
        $mobilesBudget->assertSee('Best Mobile Phones Under Rs. 50,000 in Pakistan');
        $mobilesBudget->assertSee('Samsung Galaxy A06 128GB');
        $mobilesBudget->assertDontSee('Apple iPhone 16 256GB');

        $gpuBudget = $this->get('/pc-components/gpus/under-100000');
        $gpuBudget->assertStatus(200);
        $gpuBudget->assertSee('<title>Best Graphics Cards Under Rs. 100,000 in Pakistan | PriceScout</title>', false);
        $gpuBudget->assertSee('<link rel="canonical" href="'.route('budget.category', ['department' => 'pc-components', 'category' => 'gpus', 'budget' => 100000]).'">', false);
        $gpuBudget->assertSee('ZOTAC Gaming GeForce RTX 4060 8GB');

        // Invalid combinations cleanly 404.
        $this->get('/mobiles/gpus/under-50000')->assertStatus(404);
        $this->get('/mobiles/mobiles/under-50000')->assertStatus(404);
        $this->get('/mobiles/under-50')->assertStatus(404);

        // Sitemaps include /deals and curated programmatic budget pages.
        $pagesXml = $this->get('/sitemaps/pages.xml');
        $pagesXml->assertStatus(200);
        $pagesXml->assertSee(route('deals'), false);
        $pagesXml->assertSee(route('budget.department', ['department' => 'mobiles', 'budget' => 50000]), false);
        $pagesXml->assertSee(route('budget.category', ['department' => 'pc-components', 'category' => 'gpus', 'budget' => 100000]), false);
    }

    public function test_affiliate_url_template_redirect_and_adsense_toggle(): void
    {
        $this->seed(StoreSeeder::class);

        $czone = Store::where('slug', 'czone')->firstOrFail();
        $czone->update([
            'affiliate_url_template' => 'https://partner.example/track?url={encoded_url}',
        ]);

        $listing = StoreListing::create([
            'store_id' => $czone->id,
            'raw_title' => 'Test SSD 1TB',
            'department' => 'pc-components',
            'category' => 'ssds',
            'original_price' => 22000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 22000,
            'product_url' => 'https://www.czone.com.pk/ssd-test?ref=item1',
            'is_active' => true,
        ]);

        $redirect = $this->get('/out/'.$listing->id);
        $redirect->assertStatus(302);
        $redirect->assertRedirect('https://partner.example/track?url='.rawurlencode('https://www.czone.com.pk/ssd-test?ref=item1'));
        $this->assertSame(1, $listing->fresh()->outbound_clicks);

        // Toggleable AdSense slots: completely hidden while disabled, present when enabled.
        config(['services.adsense.enabled' => false]);
        CatalogNavigationService::clearCache();
        $disabledHome = $this->get('/');
        $disabledHome->assertStatus(200);
        $disabledHome->assertDontSee('data-ad-slot=', false);

        config(['services.adsense.enabled' => true, 'services.adsense.client_id' => 'ca-pub-test123']);
        CatalogNavigationService::clearCache();
        $enabledHome = $this->get('/');
        $enabledHome->assertStatus(200);
        $enabledHome->assertSee('data-ad-slot="home-mid"', false);
        $enabledHome->assertSee('ca-pub-test123', false);
    }

    public function test_legacy_ops_route_redirects_to_admin(): void
    {
        $this->get('/ops')->assertRedirect('/admin');
        $this->get('/ops/stores')->assertRedirect('/admin');
    }
}
