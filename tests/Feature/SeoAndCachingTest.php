<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\StoreListing;
use App\Services\CatalogNavigationService;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeoAndCachingTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_badges_render_local_logos_and_monogram_fallback(): void
    {
        $this->seed(StoreSeeder::class);

        $czone = Store::where('slug', 'czone')->firstOrFail();
        $customNoLogo = Store::create([
            'name' => 'Test Vendor',
            'slug' => 'test-vendor',
            'base_url' => 'https://example.org',
            'currency' => 'PKR',
            'logo_path' => null,
            'is_active' => true,
        ]);

        $product = Product::create([
            'slug' => 'logitech-g502-hero-mouse',
            'normalized_title' => 'logitech g502 hero gaming mouse',
            'brand' => 'Logitech',
            'model_number' => 'G502 HERO',
            'category' => 'mice',
            'department' => 'accessories',
            'image_url' => 'https://example.com/g502.jpg',
        ]);

        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'Logitech G502 HERO Gaming Mouse',
            'department' => 'accessories',
            'category' => 'mice',
            'original_price' => 14500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 14500,
            'product_url' => 'https://www.czone.com.pk/g502',
            'is_active' => true,
        ]);

        StoreListing::create([
            'store_id' => $customNoLogo->id,
            'product_id' => $product->id,
            'raw_title' => 'Logitech G502 HERO Mouse',
            'department' => 'accessories',
            'category' => 'mice',
            'original_price' => 15500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 15500,
            'product_url' => 'https://example.org/g502',
            'is_active' => true,
        ]);

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('images/stores/czone.avif', false);
        $home->assertSee('images/stores/priceoye.png', false);
        $home->assertSee('Test Vendor');
        $home->assertSeeText('TV');

        $productPage = $this->get('/product/logitech-g502-hero-mouse');
        $productPage->assertStatus(200);
        $productPage->assertSee('images/stores/czone.avif', false);
        $productPage->assertSee('Test Vendor');
        $productPage->assertSeeText('TV');
        $productPage->assertSee('<link rel="canonical" href="'.route('product.show', 'logitech-g502-hero-mouse').'">', false);
        $productPage->assertSee('<meta property="og:type" content="product">', false);
        $productPage->assertSee('<meta property="og:image" content="https://example.com/g502.jpg">', false);
        $productPage->assertSee('<meta name="robots" content="index, follow">', false);

        $searchPage = $this->get('/search?q=G502');
        $searchPage->assertStatus(200);
        $searchPage->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_xml_sitemaps_and_robots_txt_render_valid_urls(): void
    {
        $this->seed(StoreSeeder::class);
        $priceoye = Store::where('slug', 'priceoye')->firstOrFail();

        $activeProduct = Product::create([
            'slug' => 'apple-iphone-16-256gb-pta-approved',
            'normalized_title' => 'apple iphone 16 256gb pta approved',
            'brand' => 'Apple',
            'model_number' => 'IPHONE 16',
            'variant_key' => '256GB',
            'pta_status' => 'pta_approved',
            'category' => 'mobiles',
            'department' => 'mobiles',
        ]);

        StoreListing::create([
            'store_id' => $priceoye->id,
            'product_id' => $activeProduct->id,
            'raw_title' => 'Apple iPhone 16 256GB PTA Approved',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'original_price' => 339999,
            'currency' => 'PKR',
            'normalized_price_pkr' => 339999,
            'product_url' => 'https://priceoye.pk/iphone-16',
            'is_active' => true,
        ]);

        $inactiveOnly = Product::create([
            'slug' => 'discontinued-phone',
            'normalized_title' => 'discontinued phone',
            'brand' => 'Apple',
            'model_number' => 'OLD1',
            'category' => 'mobiles',
            'department' => 'mobiles',
        ]);

        StoreListing::create([
            'store_id' => $priceoye->id,
            'product_id' => $inactiveOnly->id,
            'raw_title' => 'Discontinued Phone',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'original_price' => 10000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 10000,
            'product_url' => 'https://priceoye.pk/old',
            'is_active' => false,
        ]);

        $indexResp = $this->get('/sitemap.xml');
        $indexResp->assertStatus(200);
        $indexResp->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $indexResp->assertSee('<sitemapindex', false);
        $indexResp->assertSee(route('sitemaps.pages'), false);
        $indexResp->assertSee(route('sitemaps.products', ['page' => 1]), false);

        $pagesResp = $this->get('/sitemaps/pages.xml');
        $pagesResp->assertStatus(200);
        $pagesResp->assertSee(route('department.show', ['department' => 'pc-components']), false);
        $pagesResp->assertSee(htmlspecialchars(route('department.show', ['department' => 'pc-components', 'category' => 'gpus']), ENT_XML1), false);

        $productsResp = $this->get('/sitemaps/products-1.xml');
        $productsResp->assertStatus(200);
        $productsResp->assertSee(route('product.show', 'apple-iphone-16-256gb-pta-approved'), false);
        $productsResp->assertDontSee('discontinued-phone');

        $this->get('/sitemaps/products-2.xml')->assertStatus(404);

        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertIsString($robots);
        $this->assertStringContainsString('Disallow: /out/', $robots);
        $this->assertStringContainsString('Disallow: /api/', $robots);
        $this->assertStringContainsString('Sitemap: /sitemap.xml', $robots);
    }

    public function test_navigation_and_home_cache_clears_on_match_command(): void
    {
        $this->seed(StoreSeeder::class);

        $this->assertFalse(Cache::has(CatalogNavigationService::CACHE_KEY_MENU));
        $this->assertFalse(Cache::has(CatalogNavigationService::CACHE_KEY_HOME));

        $this->get('/')->assertStatus(200);

        $this->assertTrue(Cache::has(CatalogNavigationService::CACHE_KEY_MENU));
        $this->assertTrue(Cache::has(CatalogNavigationService::CACHE_KEY_HOME));

        // Cached payloads must contain pure arrays/scalars (safe under allowed_classes=false).
        $cachedHome = Cache::get(CatalogNavigationService::CACHE_KEY_HOME);
        $this->assertIsArray($cachedHome);
        array_walk_recursive($cachedHome, function (mixed $val): void {
            $this->assertFalse(is_object($val), 'Cached homepage payload must not contain PHP objects.');
        });

        // Second request hits cache cleanly.
        $this->get('/')->assertStatus(200);

        $this->artisan('pricescout:match')->assertExitCode(0);

        $this->assertFalse(Cache::has(CatalogNavigationService::CACHE_KEY_MENU));
        $this->assertFalse(Cache::has(CatalogNavigationService::CACHE_KEY_HOME));
    }

    public function test_outbound_redirect_preserves_existing_query_parameters_and_stats_command_runs(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();

        $product = Product::create([
            'slug' => 'logitech-h111-headset',
            'normalized_title' => 'logitech h111 headset',
            'brand' => 'Logitech',
            'model_number' => 'H111',
            'category' => 'headsets',
            'department' => 'accessories',
        ]);

        $listing = StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'Logitech H111 Stereo Headset',
            'department' => 'accessories',
            'category' => 'headsets',
            'original_price' => 2100,
            'currency' => 'PKR',
            'normalized_price_pkr' => 2100,
            'product_url' => 'https://www.czone.com.pk/h111?variant=black&ref=main#top',
            'is_active' => true,
        ]);

        $redirect = $this->get('/out/'.$listing->id);
        $redirect->assertStatus(302);
        $redirect->assertRedirect('https://www.czone.com.pk/h111?variant=black&ref=main&utm_source=pricescout&utm_medium=referral#top');

        $this->artisan('pricescout:stats')
            ->expectsOutputToContain('PriceScout Catalog & Referral Stats')
            ->expectsOutputToContain('Total outbound clicks    : 1')
            ->expectsOutputToContain('Czone')
            ->assertExitCode(0);
    }

    public function test_trusted_proxies_generate_https_canonical_and_asset_urls_behind_tls_proxy(): void
    {
        $this->seed(StoreSeeder::class);

        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'pricescout.onrender.com',
            'X-Forwarded-Port' => '443',
        ])->get('/');

        $response->assertStatus(200);
        $response->assertSee('<link rel="canonical" href="https://pricescout.onrender.com">', false);
    }
}
