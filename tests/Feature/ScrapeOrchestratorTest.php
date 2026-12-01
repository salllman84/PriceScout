<?php

namespace Tests\Feature;

use App\Models\ScrapeLog;
use App\Models\Store;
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
}
