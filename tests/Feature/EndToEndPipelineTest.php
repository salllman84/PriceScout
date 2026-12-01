<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ScrapeLog;
use App\Scrapers\CzoneScraper;
use App\Scrapers\EezePcScraper;
use App\Scrapers\JunaidTechScraper;
use App\Scrapers\MegaPkScraper;
use App\Scrapers\OverclockersUkScraper;
use App\Scrapers\PaklapScraper;
use App\Scrapers\PriceOyeScraper;
use App\Scrapers\RbTechScraper;
use App\Scrapers\ShophiveScraper;
use App\Scrapers\TechArcScraper;
use App\Scrapers\XcessoriesHubScraper;
use App\Scrapers\ZahComputersScraper;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class EndToEndPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_scrape_match_and_search_pipeline_works_end_to_end(): void
    {
        $this->seed(StoreSeeder::class);

        $czone = $this->createMock(CzoneScraper::class);
        $czone->method('scrape')->willReturn([
            [
                'raw_title' => 'Logitech H111 Stereo Headset - 981-000588',
                'category' => 'headsets',
                'original_price' => 2100.0,
                'currency' => 'PKR',
                'product_url' => 'https://www.czone.com.pk/h111',
                'image_url' => null,
            ],
        ]);

        // Simulate one store failing to confirm fault isolation does not block the pipeline.
        $zah = $this->createMock(ZahComputersScraper::class);
        $zah->method('scrape')->willThrowException(new RuntimeException('Upstream 503'));

        $junaid = $this->createMock(JunaidTechScraper::class);
        $junaid->method('scrape')->willReturn([
            [
                'raw_title' => 'Logitech H111 Wired Stereo Headset Black',
                'category' => 'headsets',
                'original_price' => 2299.0,
                'currency' => 'PKR',
                'product_url' => 'https://junaidtech.pk/h111',
                'image_url' => null,
            ],
        ]);

        $rbtech = $this->createMock(RbTechScraper::class);
        $rbtech->method('scrape')->willReturn([
            [
                'raw_title' => 'Razer DeathAdder Essential Gaming Mouse – White',
                'category' => 'mice',
                'original_price' => 5999.0,
                'currency' => 'PKR',
                'product_url' => 'https://rbtechngames.com/deathadder',
                'image_url' => null,
            ],
        ]);

        $ocuk = $this->createMock(OverclockersUkScraper::class);
        $ocuk->method('scrape')->willReturn([
            [
                'raw_title' => 'Razer Deathadder Essential Gaming Mouse (RZ01-03850100-R3M1)',
                'category' => 'mice',
                'original_price' => 14.99,
                'currency' => 'GBP',
                'product_url' => 'https://www.overclockers.co.uk/deathadder',
                'image_url' => null,
            ],
        ]);

        $techarc = $this->createMock(TechArcScraper::class);
        $techarc->method('scrape')->willReturn([
            [
                'raw_title' => 'Logitech H111 Wired Stereo Headset',
                'category' => 'headsets',
                'original_price' => 2150.0,
                'currency' => 'PKR',
                'product_url' => 'https://techarc.pk/h111',
                'image_url' => null,
            ],
        ]);

        $eezepc = $this->createMock(EezePcScraper::class);
        $eezepc->method('scrape')->willReturn([]);

        $xcessorieshub = $this->createMock(XcessoriesHubScraper::class);
        $xcessorieshub->method('scrape')->willReturn([]);

        $priceoye = $this->createMock(PriceOyeScraper::class);
        $priceoye->method('scrape')->willReturn([
            [
                'raw_title' => 'Apple iPhone 17 Pro 256GB PTA Approved',
                'category' => 'mobiles',
                'original_price' => 439999.0,
                'currency' => 'PKR',
                'product_url' => 'https://priceoye.pk/iphone-17-pro-256-pta',
                'image_url' => null,
            ],
        ]);

        $megapk = $this->createMock(MegaPkScraper::class);
        $megapk->method('scrape')->willReturn([]);

        $paklap = $this->createMock(PaklapScraper::class);
        $paklap->method('scrape')->willReturn([]);

        $shophive = $this->createMock(ShophiveScraper::class);
        $shophive->method('scrape')->willReturn([
            [
                'raw_title' => 'Apple iPhone 17 Pro 256GB PTA Approved Official Warranty',
                'category' => 'mobiles',
                'original_price' => 449999.0,
                'currency' => 'PKR',
                'product_url' => 'https://www.shophive.com/iphone-17-pro-256-pta',
                'image_url' => null,
            ],
        ]);

        $this->app->instance(CzoneScraper::class, $czone);
        $this->app->instance(ZahComputersScraper::class, $zah);
        $this->app->instance(JunaidTechScraper::class, $junaid);
        $this->app->instance(RbTechScraper::class, $rbtech);
        $this->app->instance(OverclockersUkScraper::class, $ocuk);
        $this->app->instance(TechArcScraper::class, $techarc);
        $this->app->instance(EezePcScraper::class, $eezepc);
        $this->app->instance(XcessoriesHubScraper::class, $xcessorieshub);
        $this->app->instance(PriceOyeScraper::class, $priceoye);
        $this->app->instance(MegaPkScraper::class, $megapk);
        $this->app->instance(PaklapScraper::class, $paklap);
        $this->app->instance(ShophiveScraper::class, $shophive);

        // Expect exit code 1 because ZAH failed, while other 11 stores + matching succeed.
        $this->artisan('pricescout:scrape')->assertExitCode(1);

        $this->assertSame(12, ScrapeLog::count());
        $this->assertSame(1, ScrapeLog::where('status', 'failed')->count());
        $this->assertSame(3, Product::count());

        $h111Response = $this->get('/search?q=Logitech+H111');
        $h111Response->assertStatus(200);
        $h111Response->assertSee('Czone');
        $h111Response->assertSee('TechArc');
        $h111Response->assertSee('JunaidTech');
        $h111Response->assertSee('Rs. 2,100');
        $h111Response->assertSee('Lowest Price');

        $razerResponse = $this->get('/search?q=Razer+DeathAdder');
        $razerResponse->assertStatus(200);
        $razerResponse->assertSee('Overclockers UK');
        $razerResponse->assertSee('£14.99 GBP');
        $razerResponse->assertSee('Rs. 5,247');
        $razerResponse->assertSee('Rs. 5,999');
    }
}
