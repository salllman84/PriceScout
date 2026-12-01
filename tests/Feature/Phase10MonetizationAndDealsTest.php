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

    public function test_ops_dashboard_requires_basic_auth_and_manages_stores_affiliates_and_cache(): void
    {
        $this->seed(StoreSeeder::class);

        $czone = Store::where('slug', 'czone')->firstOrFail();
        $product = Product::create([
            'slug' => 'msi-rtx-4060-8gb-ops',
            'normalized_title' => 'msi rtx 4060 8gb',
            'brand' => 'MSI',
            'model_number' => 'RTX 4060',
            'variant_key' => '8GB',
            'department' => 'pc-components',
            'category' => 'gpus',
        ]);

        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'MSI GeForce RTX 4060 8GB',
            'department' => 'pc-components',
            'category' => 'gpus',
            'original_price' => 99000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 99000,
            'product_url' => 'https://www.czone.com.pk/msi-rtx-4060',
            'is_active' => true,
            'outbound_clicks' => 42,
        ]);

        ScrapeLog::create([
            'store_id' => $czone->id,
            'status' => 'success',
            'items_found' => 250,
            'items_updated' => 250,
            'items_failed' => 0,
            'started_at' => now()->subMinutes(10),
            'finished_at' => now()->subMinutes(9),
        ]);

        // Unconfigured OPS credentials keep /ops returning 404.
        config(['services.ops.username' => null, 'services.ops.password' => null]);
        $this->get('/ops')->assertStatus(404);

        // Configured credentials enforce HTTP Basic Auth (401 without or with invalid creds).
        config(['services.ops.username' => 'founder', 'services.ops.password' => 'top-secret-pass']);

        $unauthorized = $this->get('/ops');
        $unauthorized->assertStatus(401);
        $unauthorized->assertHeader('WWW-Authenticate', 'Basic realm="PriceScout Ops"');
        $unauthorized->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $wrongCreds = $this->withHeaders([
            'Authorization' => 'Basic '.base64_encode('founder:wrong'),
        ])->get('/ops');
        $wrongCreds->assertStatus(401);

        $authHeader = ['Authorization' => 'Basic '.base64_encode('founder:top-secret-pass')];

        $opsPage = $this->withHeaders($authHeader)->get('/ops');
        $opsPage->assertStatus(200);
        $opsPage->assertSee('Founder Ops Dashboard');
        $opsPage->assertSee('Total Outbound Clicks');
        $opsPage->assertSee('MSI RTX 4060 8GB');
        $opsPage->assertSee('42');

        // Affiliate template update persists across StoreSeeder reruns.
        $this->withHeaders($authHeader)->post(route('ops.stores.affiliate', $czone), [
            'affiliate_url_template' => 'https://aff.example/go?u={encoded_url}',
        ])->assertRedirect(route('ops.index'));

        // Store active toggle persists across StoreSeeder reruns.
        $this->withHeaders($authHeader)->post(route('ops.stores.toggle', $czone))
            ->assertRedirect(route('ops.index'));

        $this->seed(StoreSeeder::class);
        $czone->refresh();
        $this->assertFalse($czone->is_active);
        $this->assertSame('https://aff.example/go?u={encoded_url}', $czone->affiliate_url_template);

        // One-click cache clear forgets home & nav cache keys.
        Cache::put(CatalogNavigationService::CACHE_KEY_MENU, ['cached'], now()->addMinutes(5));
        Cache::put(CatalogNavigationService::CACHE_KEY_HOME, ['cached'], now()->addMinutes(5));

        $this->withHeaders($authHeader)->post(route('ops.cache.clear'))
            ->assertRedirect(route('ops.index'));

        $this->assertFalse(Cache::has(CatalogNavigationService::CACHE_KEY_MENU));
        $this->assertFalse(Cache::has(CatalogNavigationService::CACHE_KEY_HOME));

        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertIsString($robots);
        $this->assertStringContainsString('Disallow: /ops', $robots);
    }
}
