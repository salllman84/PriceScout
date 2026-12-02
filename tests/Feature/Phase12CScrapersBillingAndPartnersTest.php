<?php

namespace Tests\Feature;

use App\Domain\Billing\CsvPartnerStatementExporter;
use App\Domain\Billing\PartnerStatementBuilder;
use App\Domain\Billing\PrintableHtmlStatementExporter;
use App\Domain\Billing\StatementExporterFactory;
use App\Domain\Partners\PartnerLeadService;
use App\Domain\Partners\States\InvalidLeadTransitionException;
use App\Domain\Scraping\HttpClientStrategyFactory;
use App\Domain\Scraping\ProxyHttpStrategy;
use App\Domain\Scraping\StandardBrowserHttpStrategy;
use App\Models\AuditLog;
use App\Models\OutboundClickEvent;
use App\Models\PartnerLead;
use App\Models\Product;
use App\Models\ScrapeLog;
use App\Models\Store;
use App\Models\StoreListing;
use App\Models\User;
use App\Scrapers\BaseStoreScraper;
use App\Services\ScrapeOrchestrator;
use Database\Seeders\StoreSeeder;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase12CScrapersBillingAndPartnersTest extends TestCase
{
    use RefreshDatabase;

    public function test_http_client_strategy_factory_retries_and_partial_failure_scraper_resilience(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();

        // Strategy Factory selects StandardBrowser vs Proxy based on store.use_proxy + SCRAPER_PROXY_URL
        config()->set('services.scraper.proxy_url', 'http://user:pass@proxy.example.com:8080');
        $factory = app(HttpClientStrategyFactory::class);

        $standard = $factory->forStore($czone);
        $this->assertInstanceOf(StandardBrowserHttpStrategy::class, $standard);
        $this->assertSame('standard_browser', $standard->strategyKey());

        $czone->update(['use_proxy' => true]);
        $proxyStrategy = $factory->forStore($czone->fresh());
        $this->assertInstanceOf(ProxyHttpStrategy::class, $proxyStrategy);
        $this->assertSame('proxy', $proxyStrategy->strategyKey());

        // Without SCRAPER_PROXY_URL set, falls back safely to StandardBrowserHttpStrategy
        config()->set('services.scraper.proxy_url', '');
        $fallback = $factory->forStore($czone->fresh());
        $this->assertSame('standard_browser', $fallback->strategyKey());

        // Retry on 429 -> succeeds on 2nd attempt
        $retryMock = new MockHandler([
            new Response(429, [], 'Too Many Requests'),
            new Response(200, [], '<html><title>OK</title><body>Recovered</body></html>'),
        ]);
        $retryStrategy = new StandardBrowserHttpStrategy(new Client([
            'handler' => HandlerStack::create($retryMock),
        ]));
        $dto = $retryStrategy->get('https://czone.com.pk/cpus', ['retry_delay_ms' => 0]);
        $this->assertTrue($dto->isSuccessful());
        $this->assertSame(200, $dto->statusCode);
        $this->assertSame(2, $dto->attempts);

        // Partial-failure resilience: Category 1 succeeds cleanly while Category 2 fails 403
        $validHtml = <<<'HTML'
<html><head><title>Czone GPUs</title></head><body>
<div class="product-card-2">
    <a class="product-title" href="/gpu-rtx-4060">Gigabyte RTX 4060 Gaming OC 8GB</a>
    <span class="product-price">Rs. 115,000</span>
</div>
</body></html>
HTML;

        $partialMock = new MockHandler([
            new Response(200, [], $validHtml),
            new Response(200, [], '<html><body>Empty page 2</body></html>'),
            new Response(403, ['Cf-Mitigated' => 'challenge'], '<html><title>Just a moment...</title></html>'),
        ]);
        $partialClient = new Client(['handler' => HandlerStack::create($partialMock)]);

        $partialScraper = new class($partialClient) extends BaseStoreScraper
        {
            public function getStoreSlug(): string
            {
                return 'czone';
            }

            public function scrape(): array
            {
                return $this->scrapePaginatedCategories(
                    [
                        'gpus' => '/gpus',
                        'cpus' => '/cpus',
                    ],
                    fn (string $path, int $page): string => 'https://www.czone.com.pk'.$path.($page > 1 ? "?page={$page}" : ''),
                    fn (string $html, string $cat): array => $this->parseWebxProductCards($html, 'https://www.czone.com.pk', 'PKR', $cat),
                    maxPages: 2,
                );
            }
        };

        $items = $partialScraper->scrape();
        $this->assertCount(1, $items);
        $this->assertCount(1, $partialScraper->getWarnings());
        $this->assertStringContainsString('Cloudflare challenge (HTTP 403)', (string) $partialScraper->formatDiagnosticsSummary());

        // Dry-run URL tester verifies live probe cleanly without mutating store_listings
        $dryRunMock = new MockHandler([
            new Response(200, [], $validHtml),
        ]);
        $dryRunScraper = new class(new Client(['handler' => HandlerStack::create($dryRunMock)])) extends BaseStoreScraper
        {
            public function getStoreSlug(): string
            {
                return 'czone';
            }

            public function scrape(): array
            {
                return [];
            }
        };
        $this->app->instance(\App\Scrapers\CzoneScraper::class, $dryRunScraper);

        $beforeListingsCount = StoreListing::count();
        $marketer = User::create([
            'name' => 'Ops Marketer',
            'email' => 'ops-scraper@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        // Test orchestrator recording status='partial' + keeping valid item
        $partialMock2 = new MockHandler([
            new Response(200, [], $validHtml),
            new Response(200, [], '<html></html>'),
            new Response(403, ['Cf-Mitigated' => 'challenge'], '<html><title>Challenge</title></html>'),
        ]);
        $orchScraper = new class(new Client(['handler' => HandlerStack::create($partialMock2)])) extends BaseStoreScraper
        {
            public function getStoreSlug(): string
            {
                return 'czone';
            }

            public function scrape(): array
            {
                return $this->scrapePaginatedCategories(
                    ['gpus' => '/gpus', 'cpus' => '/cpus'],
                    fn (string $path, int $page): string => 'https://www.czone.com.pk'.$path.($page > 1 ? "?page={$page}" : ''),
                    fn (string $html, string $cat): array => $this->parseWebxProductCards($html, 'https://www.czone.com.pk', 'PKR', $cat),
                    maxPages: 2,
                );
            }
        };
        $this->app->instance(\App\Scrapers\CzoneScraper::class, $orchScraper);
        $log = app(ScrapeOrchestrator::class)->runStore($czone->fresh());
        $this->assertSame('partial', $log->status);
        $this->assertSame(1, $log->items_updated);
        $this->assertStringContainsString('Cloudflare challenge', (string) $log->error_details);
        $this->assertSame($beforeListingsCount + 1, StoreListing::count());

        // Test Dry-Run endpoint & Cloud Dispatch setup notice
        $this->app->instance(\App\Scrapers\CzoneScraper::class, $dryRunScraper);
        $testRes = $this->actingAs($marketer)->post('/admin/stores/'.$czone->id.'/test-url', [
            'test_url' => 'https://www.czone.com.pk/gpus',
        ]);
        $testRes->assertRedirect('/admin/stores');

        config()->set('services.github.token', '');
        $triggerRes = $this->actingAs($marketer)->post('/admin/stores/trigger-scrape');
        $triggerRes->assertRedirect('/admin/stores');
        $triggerRes->assertSessionHas('admin_status');
    }

    public function test_b2b_commercial_rate_card_trust_chips_statement_exporters_and_revenue_widget(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();

        $marketer = User::create([
            'name' => 'Billing Marketer',
            'email' => 'billing-marketer@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        // Update Store commercial configuration via Admin endpoint
        $this->actingAs($marketer)
            ->post('/admin/stores/'.$czone->id.'/commercial', [
                'cpc_rate_pkr' => '18.50',
                'is_verified_partner' => '1',
                'use_proxy' => '1',
                'shipping_summary' => 'Nationwide COD • 2-4 days',
                'warranty_summary' => 'Official Brand Warranty',
                'partner_contact_email' => 'finance@czone.com.pk',
            ])
            ->assertRedirect('/admin/stores');

        $czone->refresh();
        $this->assertSame('18.50', number_format((float) $czone->cpc_rate_pkr, 2, '.', ''));
        $this->assertTrue((bool) $czone->is_verified_partner);
        $this->assertTrue((bool) $czone->use_proxy);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'store.commercial_updated',
            'user_id' => $marketer->id,
        ]);

        // Create product & active listing and verify storefront Trust Chips on /product/{slug}
        $product = Product::create([
            'slug' => 'corsair-rm850e-gold',
            'normalized_title' => 'corsair rm850e gold psu',
            'brand' => 'Corsair',
            'model_number' => 'RM850e',
            'category' => 'psus',
            'department' => 'pc-components',
            'current_min_price_pkr' => 42000,
        ]);

        $listing = StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'Corsair RM850e 850W Gold Modular PSU',
            'category' => 'psus',
            'department' => 'pc-components',
            'original_price' => 42000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 42000,
            'product_url' => 'https://www.czone.com.pk/rm850e',
            'is_active' => true,
        ]);

        $productPage = $this->get('/product/'.$product->slug);
        $productPage->assertStatus(200);
        $productPage->assertSee('Verified Partner');
        $productPage->assertSee('Nationwide COD');
        $productPage->assertSee('Official Brand Warranty');

        // Seed 3 billable + 2 filtered bot/duplicate click events
        for ($i = 0; $i < 3; $i++) {
            OutboundClickEvent::create([
                'store_listing_id' => $listing->id,
                'store_id' => $czone->id,
                'product_id' => $product->id,
                'channel' => 'utm_referral',
                'is_valid_billable' => true,
                'filter_reason' => null,
                'ip_hash' => hash('sha256', '10.0.0.'.$i),
                'clicked_at' => now()->subDays(2),
            ]);
        }

        for ($i = 0; $i < 2; $i++) {
            OutboundClickEvent::create([
                'store_listing_id' => $listing->id,
                'store_id' => $czone->id,
                'product_id' => $product->id,
                'channel' => 'utm_referral',
                'is_valid_billable' => false,
                'filter_reason' => 'bot_user_agent',
                'ip_hash' => hash('sha256', 'bot-'.$i),
                'clicked_at' => now()->subDays(1),
            ]);
        }

        // Verify polymorphic StatementExporterFactory (3 * 18.50 = 55.50)
        $factory = app(StatementExporterFactory::class);
        $this->assertInstanceOf(CsvPartnerStatementExporter::class, $factory->make('csv'));
        $this->assertInstanceOf(PrintableHtmlStatementExporter::class, $factory->make('html'));

        $statement = app(PartnerStatementBuilder::class)->build($czone, '30d');
        $this->assertSame(3, $statement->validBillableClicks);
        $this->assertSame(2, $statement->filteredClicks);
        $this->assertEquals(55.50, $statement->estimatedTotalPkr);

        $htmlRes = $this->actingAs($marketer)->get('/admin/analytics/statement/'.$czone->id.'?range=30d&format=html');
        $htmlRes->assertStatus(200);
        $htmlRes->assertSee('B2B Merchant Referral');
        $htmlRes->assertSee('55.50');
        $htmlRes->assertSee('finance@czone.com.pk');

        $csvRes = $this->actingAs($marketer)->get('/admin/analytics/statement/'.$czone->id.'?range=30d&format=csv');
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('"Valid Billable Clicks",3', $csvContent);
        $this->assertStringContainsString('55.50', $csvContent);

        // RevenueEstimateWidget renders polymorphically on /admin
        $this->actingAs($marketer)
            ->get('/admin')
            ->assertStatus(200)
            ->assertSee('Estimated 30d B2B CPC Revenue')
            ->assertSee('Rs. 56');
    }

    public function test_public_partner_lead_capture_state_machine_and_admin_rbac(): void
    {
        $marketer = User::create([
            'name' => 'Partner Marketer',
            'email' => 'partner-marketer@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        $editor = User::create([
            'name' => 'Partner Editor',
            'email' => 'partner-editor@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);

        // Public pitch page renders login-free & captures partnership lead
        $this->get('/partner-with-us')
            ->assertStatus(200)
            ->assertSee('Reach High-Intent Pakistani Tech Buyers');

        $this->post('/partner-with-us', [
            'store_name' => 'Lahore Silicon Traders',
            'website_url' => 'https://lahoresilicon.pk',
            'contact_name' => 'Bilal Ahmad',
            'contact_email' => 'bilal@lahoresilicon.pk',
            'contact_phone' => '+92 300 1234567',
            'monthly_catalog_size' => 450,
            'interest_type' => 'cpc_partnership',
            'notes' => 'Full GPU and motherboard stock in Lahore.',
        ])->assertRedirect('/partner-with-us');

        $lead = PartnerLead::where('store_name', 'Lahore Silicon Traders')->firstOrFail();
        $this->assertSame('new', $lead->status);

        // Editor must get 403 on Admin Partner Pipeline and Revenue widget hidden
        $this->actingAs($editor)->get('/admin/partners')->assertStatus(403);
        $this->actingAs($editor)->post('/admin/partners/'.$lead->id.'/transition', [
            'target_status' => 'contacted',
        ])->assertStatus(403);
        $this->actingAs($editor)->get('/admin')->assertDontSee('Estimated 30d B2B CPC Revenue');

        // Direct State Machine check: new -> active MUST throw InvalidLeadTransitionException
        $leadService = app(PartnerLeadService::class);
        $this->expectException(InvalidLeadTransitionException::class);
        try {
            $leadService->transition($lead, 'active', $marketer);
        } finally {
            // Reset expectation after checking service exception, or also check HTTP 422 cleanly:
        }
    }

    public function test_partner_lead_http_transitions_422_rejection_and_full_happy_path(): void
    {
        $marketer = User::create([
            'name' => 'Pipeline Lead',
            'email' => 'pipeline-marketer@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        $lead = PartnerLead::create([
            'store_name' => 'Karachi Rig Store',
            'website_url' => 'https://karachirigs.pk',
            'contact_name' => 'Zainab Tariq',
            'contact_email' => 'zainab@karachirigs.pk',
            'interest_type' => 'store_listing',
            'status' => 'new',
        ]);

        // Jumping directly from 'new' -> 'active' rejects with 422
        $this->actingAs($marketer)
            ->post('/admin/partners/'.$lead->id.'/transition', [
                'target_status' => 'active',
            ])
            ->assertStatus(422);

        $this->assertSame('new', $lead->fresh()->status);

        // Legal state progression: new -> contacted -> onboarding -> active
        $this->actingAs($marketer)
            ->post('/admin/partners/'.$lead->id.'/transition', [
                'target_status' => 'contacted',
                'internal_notes' => 'Sent CPC rate card PDF.',
            ])
            ->assertRedirect();
        $this->assertSame('contacted', $lead->fresh()->status);

        // Jumping contacted -> active is also forbidden (422)
        $this->actingAs($marketer)
            ->post('/admin/partners/'.$lead->id.'/transition', [
                'target_status' => 'active',
            ])
            ->assertStatus(422);

        $this->actingAs($marketer)
            ->post('/admin/partners/'.$lead->id.'/transition', [
                'target_status' => 'onboarding',
            ])
            ->assertRedirect();
        $this->assertSame('onboarding', $lead->fresh()->status);

        $this->actingAs($marketer)
            ->post('/admin/partners/'.$lead->id.'/transition', [
                'target_status' => 'active',
                'internal_notes' => 'Live scraper verified.',
            ])
            ->assertRedirect();

        $lead->refresh();
        $this->assertSame('active', $lead->status);
        $this->assertSame(3, AuditLog::where('action', 'partner_lead.transition')->count());

        $this->actingAs($marketer)
            ->get('/admin/partners')
            ->assertStatus(200)
            ->assertSee('Karachi Rig Store')
            ->assertSee('Active Partner');
    }
}
