<?php

namespace Tests\Feature;

use App\Domain\Pricing\PriceHistoryRecorder;
use App\Domain\Pricing\PriceIntelligenceService;
use App\Models\AuditLog;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductRedirect;
use App\Models\SearchLog;
use App\Models\SearchSynonym;
use App\Models\Store;
use App\Models\StoreListing;
use App\Models\User;
use App\Scrapers\CzoneScraper;
use App\Services\ProductMatcherService;
use App\Services\ScrapeOrchestrator;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase12BIntelligenceAndMdmTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_history_recorder_dedupes_and_tracks_changes_and_stock_transitions(): void
    {
        $this->seed(StoreSeeder::class);
        $store = Store::where('slug', 'czone')->firstOrFail();

        $product = Product::create([
            'slug' => 'logitech-g102-black',
            'normalized_title' => 'logitech g102 gaming mouse',
            'brand' => 'Logitech',
            'model_number' => 'G102',
            'category' => 'mice',
            'department' => 'accessories',
            'current_min_price_pkr' => 6500,
        ]);

        $listing = StoreListing::create([
            'store_id' => $store->id,
            'product_id' => $product->id,
            'raw_title' => 'Logitech G102 Lightsync Gaming Mouse',
            'category' => 'mice',
            'department' => 'accessories',
            'original_price' => 6500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 6500,
            'product_url' => 'https://czone.com.pk/g102-test',
            'is_active' => true,
        ]);

        $recorder = app(PriceHistoryRecorder::class);
        $t0 = now()->subDays(5);

        // 1. Initial baseline point -> 1 insert
        $inserted1 = $recorder->recordBatch([[
            'store_listing_id' => $listing->id,
            'product_id' => $product->id,
            'price_pkr' => 6500,
            'in_stock' => true,
        ]], $t0);
        $this->assertSame(1, $inserted1);

        // 2. Same price & stock within 24h -> skipped (0 inserts)
        $inserted2 = $recorder->recordBatch([[
            'store_listing_id' => $listing->id,
            'product_id' => $product->id,
            'price_pkr' => 6500,
            'in_stock' => true,
        ]], $t0->copy()->addHours(6));
        $this->assertSame(0, $inserted2);

        // 3. Price change -> 1 insert
        $inserted3 = $recorder->recordBatch([[
            'store_listing_id' => $listing->id,
            'product_id' => $product->id,
            'price_pkr' => 5900,
            'in_stock' => true,
        ]], $t0->copy()->addHours(12));
        $this->assertSame(1, $inserted3);

        // 4. Stock state flip (out of stock) -> 1 insert
        $inserted4 = $recorder->recordBatch([[
            'store_listing_id' => $listing->id,
            'product_id' => $product->id,
            'price_pkr' => 5900,
            'in_stock' => false,
        ]], $t0->copy()->addHours(18));
        $this->assertSame(1, $inserted4);

        // 5. Same price & stock after >24h -> heartbeat insert
        $inserted5 = $recorder->recordBatch([[
            'store_listing_id' => $listing->id,
            'product_id' => $product->id,
            'price_pkr' => 5900,
            'in_stock' => false,
        ]], $t0->copy()->addHours(45));
        $this->assertSame(1, $inserted5);

        $this->assertSame(4, PriceHistory::where('store_listing_id', $listing->id)->count());
    }

    public function test_price_intelligence_atl_inflated_discount_and_product_deals_rendering(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();
        $techarc = Store::where('slug', 'techarc')->firstOrFail();

        // Product 1: Authentic All-Time Low drop
        $atlProduct = Product::create([
            'slug' => 'hyperx-cloud-stinger-atl',
            'normalized_title' => 'hyperx cloud stinger headset',
            'brand' => 'HyperX',
            'model_number' => 'STINGER-ATL',
            'category' => 'headsets',
            'department' => 'accessories',
            'current_min_price_pkr' => 8500,
            'previous_min_price_pkr' => 11500,
            'price_dropped_at' => now()->subHour(),
        ]);

        $atlListing1 = StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $atlProduct->id,
            'raw_title' => 'HyperX Cloud Stinger Headset',
            'category' => 'headsets',
            'department' => 'accessories',
            'original_price' => 8500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 8500,
            'product_url' => 'https://czone.com.pk/stinger-atl',
            'is_active' => true,
        ]);

        StoreListing::create([
            'store_id' => $techarc->id,
            'product_id' => $atlProduct->id,
            'raw_title' => 'HyperX Cloud Stinger Gaming Headset',
            'category' => 'headsets',
            'department' => 'accessories',
            'original_price' => 11500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 11500,
            'product_url' => 'https://techarc.pk/stinger-atl',
            'is_active' => true,
        ]);

        PriceHistory::create([
            'store_listing_id' => $atlListing1->id,
            'product_id' => $atlProduct->id,
            'price_pkr' => 11500,
            'in_stock' => true,
            'recorded_at' => now()->subDays(20),
        ]);
        PriceHistory::create([
            'store_listing_id' => $atlListing1->id,
            'product_id' => $atlProduct->id,
            'price_pkr' => 10900,
            'in_stock' => true,
            'recorded_at' => now()->subDays(10),
        ]);
        PriceHistory::create([
            'store_listing_id' => $atlListing1->id,
            'product_id' => $atlProduct->id,
            'price_pkr' => 8500,
            'in_stock' => true,
            'recorded_at' => now()->subHour(),
        ]);

        $intel = app(PriceIntelligenceService::class)->analyze($atlProduct, 8500, 11500);
        $this->assertTrue($intel['is_all_time_low']);
        $this->assertFalse($intel['is_inflated_discount']);
        $this->assertGreaterThanOrEqual(70, $intel['deal_quality_score']);
        $this->assertCount(3, $intel['series_30d']);

        $productResponse = $this->get('/product/'.$atlProduct->slug);
        $productResponse->assertStatus(200);
        $productResponse->assertSee('All-Time Low');
        $productResponse->assertSee('Price History');
        $productResponse->assertSee('Deal Score:');

        // Product 2: Fake inflated discount (usual median 10,000, spiked to 15,000, "dropped" to 10,500)
        $inflatedProduct = Product::create([
            'slug' => 'fake-discount-keyboard',
            'normalized_title' => 'redragon k552 inflated test',
            'brand' => 'Redragon',
            'model_number' => 'K552-INF',
            'category' => 'keyboards',
            'department' => 'accessories',
            'current_min_price_pkr' => 10500,
            'previous_min_price_pkr' => 15000,
            'price_dropped_at' => now(),
        ]);

        $infListing = StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $inflatedProduct->id,
            'raw_title' => 'Redragon K552 Mechanical Keyboard',
            'category' => 'keyboards',
            'department' => 'accessories',
            'original_price' => 10500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 10500,
            'product_url' => 'https://czone.com.pk/k552-inf',
            'is_active' => true,
        ]);

        foreach ([10000, 10000, 10000, 15000, 10500] as $idx => $p) {
            PriceHistory::create([
                'store_listing_id' => $infListing->id,
                'product_id' => $inflatedProduct->id,
                'price_pkr' => $p,
                'in_stock' => true,
                'recorded_at' => now()->subDays(15 - ($idx * 3)),
            ]);
        }

        $infIntel = app(PriceIntelligenceService::class)->analyze($inflatedProduct, 10500, 10500);
        $this->assertTrue($infIntel['is_inflated_discount']);

        $this->get('/product/'.$inflatedProduct->slug)
            ->assertStatus(200)
            ->assertSee('Recent Price Spike Detected');

        $dealsResponse = $this->get('/deals');
        $dealsResponse->assertStatus(200);
        $dealsResponse->assertSee('Deal Score');
    }

    public function test_catalog_mdm_merge_redirect_split_unlock_and_match_lock_protection(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();
        $paklap = Store::where('slug', 'paklap')->firstOrFail();

        $editor = User::create([
            'name' => 'Catalog Editor',
            'email' => 'mdm-editor@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);

        $target = Product::create([
            'slug' => 'msi-rtx-4060-ventus-2x',
            'normalized_title' => 'msi rtx 4060 ventus 2x',
            'brand' => 'MSI',
            'model_number' => 'RTX 4060',
            'category' => 'gpus',
            'department' => 'pc-components',
            'current_min_price_pkr' => 112000,
        ]);

        $targetListing = StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $target->id,
            'raw_title' => 'MSI GeForce RTX 4060 Ventus 2X Black 8GB',
            'category' => 'gpus',
            'department' => 'pc-components',
            'original_price' => 112000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 112000,
            'product_url' => 'https://czone.com.pk/rtx4060-1',
            'is_active' => true,
        ]);

        // Duplicate product with a subtly different title/model that admin wants merged
        $duplicate = Product::create([
            'slug' => 'msi-ventus-4060-oc-edition',
            'normalized_title' => 'msi ventus 4060 oc edition',
            'brand' => 'MSI',
            'model_number' => 'VENTUS-4060',
            'category' => 'gpus',
            'department' => 'pc-components',
            'current_min_price_pkr' => 108000,
        ]);

        $duplicateListing = StoreListing::create([
            'store_id' => $paklap->id,
            'product_id' => $duplicate->id,
            'raw_title' => 'MSI GeForce RTX 4060 OC Dual Fan GPU',
            'category' => 'gpus',
            'department' => 'pc-components',
            'original_price' => 108000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 108000,
            'product_url' => 'https://www.paklap.pk/rtx4060-dup',
            'is_active' => true,
        ]);

        $dupHistory = PriceHistory::create([
            'store_listing_id' => $duplicateListing->id,
            'product_id' => $duplicate->id,
            'price_pkr' => 108000,
            'in_stock' => true,
            'recorded_at' => now()->subDay(),
        ]);

        // Merge duplicate -> target as Editor (has catalog.moderate)
        $this->actingAs($editor)
            ->post('/admin/products/'.$duplicate->id.'/merge', [
                'target_identifier' => $target->slug,
            ])
            ->assertRedirect();

        $this->assertNull(Product::find($duplicate->id));
        $duplicateListing->refresh();
        $dupHistory->refresh();
        $target->refresh();

        $this->assertSame($target->id, $duplicateListing->product_id);
        $this->assertTrue((bool) $duplicateListing->match_locked);
        $this->assertSame($target->id, $dupHistory->product_id);
        $this->assertEquals(108000.0, (float) $target->current_min_price_pkr);

        // Old duplicate slug 301-redirects to canonical target slug
        $this->assertDatabaseHas('product_redirects', [
            'old_slug' => 'msi-ventus-4060-oc-edition',
            'target_product_id' => $target->id,
        ]);
        $this->get('/product/msi-ventus-4060-oc-edition')
            ->assertStatus(301)
            ->assertRedirect('/product/msi-rtx-4060-ventus-2x');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'catalog.merge',
            'user_id' => $editor->id,
        ]);

        // Run ProductMatcherService::matchAll() — locked listing must stay pinned to $target->id
        app(ProductMatcherService::class)->matchAll();
        $duplicateListing->refresh();
        $this->assertSame($target->id, $duplicateListing->product_id);
        $this->assertTrue((bool) $duplicateListing->match_locked);

        // Split $duplicateListing out into its own standalone locked product
        $this->actingAs($editor)
            ->post('/admin/listings/'.$duplicateListing->id.'/split', [
                'custom_title' => 'MSI Custom Split RTX 4060',
            ])
            ->assertRedirect();

        $duplicateListing->refresh();
        $dupHistory->refresh();
        $this->assertNotSame($target->id, $duplicateListing->product_id);
        $this->assertTrue((bool) $duplicateListing->match_locked);
        $this->assertSame($duplicateListing->product_id, $dupHistory->product_id);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'catalog.split',
            'user_id' => $editor->id,
        ]);

        // Running matcher again keeps the split product isolated because match_locked = true
        $splitProductId = $duplicateListing->product_id;
        app(ProductMatcherService::class)->matchAll();
        $duplicateListing->refresh();
        $this->assertSame($splitProductId, $duplicateListing->product_id);

        // Unlock match -> verify flag cleared & audited
        $this->actingAs($editor)
            ->post('/admin/listings/'.$duplicateListing->id.'/unlock')
            ->assertRedirect();

        $duplicateListing->refresh();
        $this->assertFalse((bool) $duplicateListing->match_locked);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'catalog.unlock',
            'user_id' => $editor->id,
        ]);
    }

    public function test_search_synonyms_zero_result_logging_widget_and_admin_rbac(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();

        $product = Product::create([
            'slug' => 'sony-wh-ch520-earphones',
            'normalized_title' => 'sony wh ch520 wireless earphones',
            'brand' => 'Sony',
            'model_number' => 'WH-CH520',
            'category' => 'headsets',
            'department' => 'accessories',
            'current_min_price_pkr' => 14500,
        ]);

        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'Sony WH-CH520 Wireless Earphones Black',
            'category' => 'headsets',
            'department' => 'accessories',
            'original_price' => 14500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 14500,
            'product_url' => 'https://czone.com.pk/sony-ch520',
            'is_active' => true,
        ]);

        $marketer = User::create([
            'name' => 'Maya Marketer',
            'email' => 'search-marketer@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        $editor = User::create([
            'name' => 'Eli Editor',
            'email' => 'search-editor@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);

        // Editor must get 403 on Search Intelligence & Admin Widget hidden on /admin
        $this->actingAs($editor)->get('/admin/search-intelligence')->assertStatus(403);
        $this->actingAs($editor)->post('/admin/search-intelligence/synonyms', [
            'term' => 'tws buds',
            'replacement' => 'earphones',
        ])->assertStatus(403);

        $editorDash = $this->actingAs($editor)->get('/admin');
        $editorDash->assertStatus(200);
        $editorDash->assertDontSee('Zero-Result Shopper Demand');

        // Default synonym "handsfree" -> "earphones" works on /search and /api/suggest
        $searchRes = $this->get('/search?q=handsfree');
        $searchRes->assertStatus(200);
        $searchRes->assertSee('Sony WH-CH520');

        $suggestRes = $this->getJson('/api/suggest?q=handsfree');
        $suggestRes->assertStatus(200);
        $suggestRes->assertJsonFragment(['slug' => 'sony-wh-ch520-earphones']);

        // Shopper search with 0 results on page 1 logs to search_logs
        $this->get('/search?q=Quantum%20Warp%20Drive')->assertStatus(200);
        // Page 2 & Bot User-Agents must NOT write duplicate search_logs
        $this->get('/search?q=Quantum%20Warp%20Drive&page=2')->assertStatus(200);
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)'])
            ->get('/search?q=Googlebot%20Exclusive%20Query')
            ->assertStatus(200);

        $this->assertSame(1, SearchLog::where('normalized_query', 'quantum warp drive')->count());
        $this->assertDatabaseHas('search_logs', [
            'normalized_query' => 'quantum warp drive',
            'results_count' => 0,
        ]);
        $this->assertSame(0, SearchLog::where('normalized_query', 'googlebot exclusive query')->count());

        // Marketer creates a custom synonym mapping "quantum warp drive" -> "earphones"
        $this->actingAs($marketer)
            ->post('/admin/search-intelligence/synonyms', [
                'term' => 'quantum warp drive',
                'replacement' => 'earphones',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('search_synonyms', [
            'term' => 'quantum warp drive',
            'replacement' => 'earphones',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'search.synonym_created',
            'user_id' => $marketer->id,
        ]);

        // Immediate effect on /search via invalidated cache!
        $expandedSearch = $this->get('/search?q=quantum%20warp%20drive');
        $expandedSearch->assertStatus(200);
        $expandedSearch->assertSee('Sony WH-CH520');

        // Marketer views both /admin/search-intelligence and Open/Closed Zero-Result widget on /admin
        $this->actingAs($marketer)
            ->get('/admin/search-intelligence')
            ->assertStatus(200)
            ->assertSee('quantum warp drive');

        $this->actingAs($marketer)
            ->get('/admin')
            ->assertStatus(200)
            ->assertSee('Zero-Result Shopper Demand (14d)');

        // Toggle & Delete synonym cleanly
        $synonym = SearchSynonym::where('term', 'quantum warp drive')->firstOrFail();
        $this->actingAs($marketer)
            ->post('/admin/search-intelligence/synonyms/'.$synonym->id.'/toggle')
            ->assertRedirect();
        $this->assertFalse((bool) $synonym->fresh()->is_active);

        $this->actingAs($marketer)
            ->delete('/admin/search-intelligence/synonyms/'.$synonym->id)
            ->assertRedirect();
        $this->assertNull(SearchSynonym::find($synonym->id));
        $this->assertGreaterThan(0, AuditLog::where('action', 'search.synonym_deleted')->count());
    }

    public function test_scrape_orchestrator_records_price_history_and_matcher_syncs_product_ids(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();

        $mock1 = $this->createMock(CzoneScraper::class);
        $mock1->method('scrape')->willReturn([
            [
                'raw_title' => 'AMD Ryzen 5 7600 Processor',
                'original_price' => 62000.0,
                'currency' => 'PKR',
                'product_url' => 'https://czone.com.pk/ryzen-7600',
                'image_url' => null,
                'category' => 'cpus',
            ],
            [
                'raw_title' => 'Logitech K120 Keyboard',
                'original_price' => 3500.0,
                'currency' => 'PKR',
                'product_url' => 'https://czone.com.pk/k120',
                'image_url' => null,
                'category' => 'keyboards',
            ],
        ]);

        $this->app->instance(CzoneScraper::class, $mock1);
        app(ScrapeOrchestrator::class)->runStore($czone);

        $ryzenListing = StoreListing::where('product_url', 'https://czone.com.pk/ryzen-7600')->firstOrFail();
        $k120Listing = StoreListing::where('product_url', 'https://czone.com.pk/k120')->firstOrFail();

        $this->assertSame(1, PriceHistory::where('store_listing_id', $ryzenListing->id)->count());
        $this->assertSame(1, PriceHistory::where('store_listing_id', $k120Listing->id)->count());

        // Matching assigns product_id on both listings and backfills price_histories.product_id in batch
        app(ProductMatcherService::class)->matchAll();
        $ryzenListing->refresh();
        $this->assertNotNull($ryzenListing->product_id);
        $this->assertDatabaseHas('price_histories', [
            'store_listing_id' => $ryzenListing->id,
            'product_id' => $ryzenListing->product_id,
            'price_pkr' => 62000,
            'in_stock' => true,
        ]);

        // Second scrape: Ryzen unchanged (deduped), K120 omitted (marked out of stock -> in_stock = false),
        // third scrape changes Ryzen price -> records new price point
        $mock2 = $this->createMock(CzoneScraper::class);
        $mock2->method('scrape')->willReturn([
            [
                'raw_title' => 'AMD Ryzen 5 7600 Processor',
                'original_price' => 58500.0,
                'currency' => 'PKR',
                'product_url' => 'https://czone.com.pk/ryzen-7600',
                'image_url' => null,
                'category' => 'cpus',
            ],
        ]);
        $this->app->instance(CzoneScraper::class, $mock2);
        app(ScrapeOrchestrator::class)->runStore($czone);

        $this->assertSame(2, PriceHistory::where('store_listing_id', $ryzenListing->id)->count());
        $this->assertDatabaseHas('price_histories', [
            'store_listing_id' => $ryzenListing->id,
            'product_id' => $ryzenListing->product_id,
            'price_pkr' => 58500,
            'in_stock' => true,
        ]);

        $this->assertSame(2, PriceHistory::where('store_listing_id', $k120Listing->id)->count());
        $this->assertDatabaseHas('price_histories', [
            'store_listing_id' => $k120Listing->id,
            'in_stock' => false,
        ]);
    }
}
