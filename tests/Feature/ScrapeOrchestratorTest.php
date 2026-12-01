<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ScrapeLog;
use App\Models\Store;
use App\Models\StoreListing;
use App\Scrapers\CzoneScraper;
use App\Scrapers\ZahComputersScraper;
use App\Services\CurrencyNormalizer;
use App\Services\ScrapeOrchestrator;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ScrapeOrchestratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_currency_normalizer_converts_pkr_and_gbp(): void
    {
        $normalizer = new CurrencyNormalizer();

        $this->assertSame(1500.0, $normalizer->normalize(1500.0, 'PKR'));
        $this->assertSame(35000.0, $normalizer->normalize(100.0, 'gbp'));
    }

    public function test_orchestrator_isolates_scraper_failures_and_continues(): void
    {
        $this->seed(StoreSeeder::class);

        $failingScraper = $this->createMock(CzoneScraper::class);
        $failingScraper->method('scrape')->willThrowException(new RuntimeException('Simulated network timeout'));

        $workingScraper = $this->createMock(ZahComputersScraper::class);
        $workingScraper->method('scrape')->willReturn([
            [
                'raw_title' => 'Test Mechanical Keyboard',
                'original_price' => 12500.0,
                'currency' => 'PKR',
                'product_url' => 'https://zahcomputers.pk/product/test-keyboard-fault-isolation',
                'image_url' => null,
            ],
            [
                'raw_title' => 'Invalid Zero Price Item',
                'original_price' => 0.0,
                'currency' => 'PKR',
                'product_url' => 'https://zahcomputers.pk/product/invalid-zero',
                'image_url' => null,
            ],
        ]);

        $this->app->instance(CzoneScraper::class, $failingScraper);
        $this->app->instance(ZahComputersScraper::class, $workingScraper);

        $orchestrator = app(ScrapeOrchestrator::class);

        $czoneLog = $orchestrator->runStore(Store::where('slug', 'czone')->firstOrFail());
        $zahLog = $orchestrator->runStore(Store::where('slug', 'zah-computers')->firstOrFail());

        $this->assertInstanceOf(ScrapeLog::class, $czoneLog);
        $this->assertSame('failed', $czoneLog->status);
        $this->assertStringContainsString('Simulated network timeout', (string) $czoneLog->error_details);

        $this->assertSame('success', $zahLog->status);
        $this->assertSame(2, $zahLog->items_found);
        $this->assertSame(1, $zahLog->items_updated);
        $this->assertSame(1, $zahLog->items_failed);
    }

    public function test_batched_rescrape_updates_without_duplicates_and_preserves_links_and_clicks(): void
    {
        $this->seed(StoreSeeder::class);

        $store = Store::where('slug', 'czone')->firstOrFail();

        $product = Product::create([
            'normalized_title' => 'Logitech G502 HERO Gaming Mouse',
            'slug' => 'logitech-g502-hero-gaming-mouse',
            'brand' => 'Logitech',
            'model_number' => 'G502HERO',
            'department' => 'accessories',
            'category' => 'mice',
        ]);

        $existingListing = StoreListing::create([
            'store_id' => $store->id,
            'product_id' => $product->id,
            'raw_title' => 'Logitech G502 HERO',
            'original_price' => 14000.0,
            'currency' => 'PKR',
            'normalized_price_pkr' => 14000.0,
            'product_url' => 'https://www.czone.com.pk/mouse-logitech-g502-hero.aspx',
            'department' => 'accessories',
            'category' => 'mice',
            'is_active' => true,
            'outbound_clicks' => 17,
        ]);

        $staleListing = StoreListing::create([
            'store_id' => $store->id,
            'product_id' => null,
            'raw_title' => 'Discontinued Mouse',
            'original_price' => 2500.0,
            'currency' => 'PKR',
            'normalized_price_pkr' => 2500.0,
            'product_url' => 'https://www.czone.com.pk/discontinued-mouse.aspx',
            'department' => 'accessories',
            'category' => 'mice',
            'is_active' => true,
            'outbound_clicks' => 3,
        ]);

        $scraper = $this->createMock(CzoneScraper::class);
        $scraper->method('scrape')->willReturn([
            [
                'raw_title' => 'Logitech G502 HERO',
                'original_price' => 13800.0,
                'currency' => 'PKR',
                'product_url' => 'https://www.czone.com.pk/mouse-logitech-g502-hero.aspx',
                'image_url' => 'https://www.czone.com.pk/img/g502-old.jpg',
                'department' => 'accessories',
                'category' => 'mice',
            ],
            // Duplicate URL in same feed should deduplicate cleanly in memory.
            [
                'raw_title' => 'Logitech G502 HERO Gaming Mouse',
                'original_price' => 13200.0,
                'currency' => 'PKR',
                'product_url' => 'https://www.czone.com.pk/mouse-logitech-g502-hero.aspx',
                'image_url' => 'https://www.czone.com.pk/img/g502.jpg',
                'department' => 'accessories',
                'category' => 'mice',
            ],
            [
                'raw_title' => 'Redragon K552 Kumara Mechanical Keyboard',
                'original_price' => 8500.0,
                'currency' => 'PKR',
                'product_url' => 'https://www.czone.com.pk/keyboard-k552.aspx',
                'image_url' => null,
                'department' => 'accessories',
                'category' => 'keyboards',
            ],
        ]);

        $this->app->instance(CzoneScraper::class, $scraper);

        $started = [];
        $finished = [];

        $logs = app(ScrapeOrchestrator::class)->run(
            'czone',
            function (Store $s) use (&$started): void {
                $started[] = $s->slug;
            },
            function (Store $s, ScrapeLog $log) use (&$finished): void {
                $finished[] = [$s->slug, $log->status, $log->items_updated];
            }
        );

        $this->assertCount(1, $logs);
        $this->assertSame(['czone'], $started);
        $this->assertSame([['czone', 'success', 2]], $finished);
        $this->assertSame(3, StoreListing::where('store_id', $store->id)->count());

        $existingListing->refresh();
        $this->assertSame($product->id, $existingListing->product_id);
        $this->assertSame(17, $existingListing->outbound_clicks);
        $this->assertSame('Logitech G502 HERO Gaming Mouse', $existingListing->raw_title);
        $this->assertEquals(13200.0, (float) $existingListing->normalized_price_pkr);
        $this->assertTrue((bool) $existingListing->is_active);

        $newListing = StoreListing::where('store_id', $store->id)
            ->where('product_url', 'https://www.czone.com.pk/keyboard-k552.aspx')
            ->first();
        $this->assertNotNull($newListing);
        $this->assertNull($newListing->product_id);
        $this->assertSame(0, $newListing->outbound_clicks);
        $this->assertTrue((bool) $newListing->is_active);

        $staleListing->refresh();
        $this->assertFalse((bool) $staleListing->is_active);
    }
}
