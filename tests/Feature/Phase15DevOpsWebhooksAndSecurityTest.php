<?php

namespace Tests\Feature;

use App\Domain\Alerts\PriceAlertEvaluatorService;
use App\Domain\Catalog\CatalogGuardrailService;
use App\Domain\Currency\CurrencyRateService;
use App\Domain\Webhooks\WebhookDispatcherService;
use App\Domain\Webhooks\WebhookFormatterFactory;
use App\Models\AuditLog;
use App\Models\ComparisonLog;
use App\Models\CurrencyRate;
use App\Models\OutboundClickEvent;
use App\Models\PriceAlert;
use App\Models\PriceReport;
use App\Models\Product;
use App\Models\ScrapeLog;
use App\Models\SearchLog;
use App\Models\Store;
use App\Models\StoreListing;
use App\Models\User;
use App\Models\WebhookEndpoint;
use App\Scrapers\CzoneScraper;
use App\Scrapers\PriceOyeScraper;
use App\Services\CurrencyNormalizer;
use App\Services\ProductMatcherService;
use App\Services\ScrapeOrchestrator;
use App\Services\SiteSettingsService;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class Phase15DevOpsWebhooksAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_devops_control_plane_rbac_granular_cache_flush_pruning_and_widget(): void
    {
        $this->seed(StoreSeeder::class);

        $superAdmin = User::create([
            'name' => 'Root DevOps',
            'email' => 'devops-super@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $marketer = User::create([
            'name' => 'Marketer Blocked',
            'email' => 'marketer-p15@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        $editor = User::create([
            'name' => 'Editor Blocked',
            'email' => 'editor-p15@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);

        $store = Store::firstOrFail();
        $merchant = User::create([
            'name' => 'Merchant Blocked',
            'email' => 'merchant-p15@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MERCHANT,
            'store_id' => $store->id,
            'is_active' => true,
        ]);

        // Only Super Admin accesses /admin/system & SystemHealthWidget
        $this->actingAs($marketer)->get('/admin/system')->assertStatus(403);
        $this->actingAs($editor)->get('/admin/system')->assertStatus(403);
        $this->actingAs($merchant)->get('/admin/system')->assertStatus(403);

        $this->actingAs($marketer)
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('System Health &amp; Webhooks', false);

        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('System Health &amp; Webhooks', false)
            ->assertSee('DevOps console');

        $this->actingAs($superAdmin)
            ->get('/admin/system')
            ->assertOk()
            ->assertSee('Granular Cache Scopes')
            ->assertSee('Telemetry Data Retention');

        // Selective granular cache flush clears targeted scope & leaves unrelated warm caches
        Cache::put(SiteSettingsService::CACHE_KEY, ['announcement_text' => 'hi'], 600);
        Cache::put(CurrencyRateService::CACHE_KEY, ['PKR' => 1.0, 'GBP' => 350.0], 600);

        $this->actingAs($superAdmin)
            ->post('/admin/system/cache', ['scope' => 'settings'])
            ->assertRedirect();

        $this->assertFalse(Cache::has(SiteSettingsService::CACHE_KEY));
        $this->assertTrue(Cache::has(CurrencyRateService::CACHE_KEY));
        $this->assertDatabaseHas('audit_logs', ['action' => 'system.cache_flushed']);

        // Telemetry pruning removes old raw telemetry while strictly preserving audit_logs & billable clicks
        $old = now()->subDays(120);
        $recent = now()->subDays(5);

        $product = Product::create([
            'slug' => 'prune-test-phone',
            'normalized_title' => 'prune test phone',
            'brand' => 'Samsung',
            'model_number' => 'PRUNE-1',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'current_min_price_pkr' => 60000,
        ]);
        $listing = StoreListing::create([
            'store_id' => $store->id,
            'product_id' => $product->id,
            'raw_title' => 'Prune Test Phone',
            'department' => 'mobiles',
            'category' => 'mobiles',
            'original_price' => 60000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 60000,
            'product_url' => 'https://example.test/prune-phone',
            'is_active' => true,
        ]);

        SearchLog::query()->insert([
            ['query' => 'old query', 'normalized_query' => 'old query', 'results_count' => 1, 'created_at' => $old],
            ['query' => 'fresh query', 'normalized_query' => 'fresh query', 'results_count' => 1, 'created_at' => $recent],
        ]);
        ComparisonLog::query()->insert([
            ['slug_a' => 'a-old', 'slug_b' => 'b-old', 'created_at' => $old],
            ['slug_a' => 'a-new', 'slug_b' => 'b-new', 'created_at' => $recent],
        ]);
        OutboundClickEvent::query()->insert([
            ['store_listing_id' => $listing->id, 'store_id' => $store->id, 'is_valid_billable' => false, 'clicked_at' => $old],
            ['store_listing_id' => $listing->id, 'store_id' => $store->id, 'is_valid_billable' => true, 'clicked_at' => $old],
        ]);
        PriceReport::query()->insert([
            ['product_id' => $product->id, 'store_listing_id' => $listing->id, 'issue_type' => 'wrong_price', 'status' => 'resolved', 'resolved_at' => $old, 'created_at' => $old, 'updated_at' => $old],
            ['product_id' => $product->id, 'store_listing_id' => $listing->id, 'issue_type' => 'wrong_price', 'status' => 'open', 'resolved_at' => null, 'created_at' => $old, 'updated_at' => $old],
        ]);

        // Old immutable audit record must never be deleted
        $oldAudit = AuditLog::create([
            'user_id' => $superAdmin->id,
            'actor_email' => $superAdmin->email,
            'actor_role' => User::ROLE_SUPER_ADMIN,
            'action' => 'legacy.audit_preserved',
            'created_at' => $old,
        ]);

        $this->actingAs($superAdmin)
            ->post('/admin/system/prune', ['days' => 90])
            ->assertRedirect()
            ->assertSessionHas('admin_status');

        $this->assertSame(1, SearchLog::count());
        $this->assertSame('fresh query', SearchLog::firstOrFail()->query);
        $this->assertSame(1, ComparisonLog::count());
        $this->assertSame(1, OutboundClickEvent::count());
        $this->assertTrue((bool) OutboundClickEvent::firstOrFail()->is_valid_billable);
        $this->assertSame(1, PriceReport::count());
        $this->assertSame('open', PriceReport::firstOrFail()->status);
        $this->assertNotNull(AuditLog::find($oldAudit->id));
        $this->assertDatabaseHas('audit_logs', ['action' => 'system.telemetry_pruned']);

        $this->artisan('pricescout:prune-telemetry --days=90')->assertExitCode(0);
    }

    public function test_webhook_formatters_hmac_signing_fault_isolation_and_hooks(): void
    {
        $this->seed(StoreSeeder::class);

        // Verify Strategy + Factory payload formatters
        $jsonBody = WebhookFormatterFactory::make(WebhookEndpoint::PROVIDER_GENERIC_JSON)->format('scraper.failed', ['store' => 'Czone']);
        $this->assertSame('scraper.failed', $jsonBody['event']);
        $this->assertArrayHasKey('data', $jsonBody);

        $discordBody = WebhookFormatterFactory::make(WebhookEndpoint::PROVIDER_DISCORD)->format('scraper.failed', ['store' => 'Czone']);
        $this->assertArrayHasKey('embeds', $discordBody);

        $slackBody = WebhookFormatterFactory::make(WebhookEndpoint::PROVIDER_SLACK)->format('report.created', ['product' => 'RTX 4060']);
        $this->assertArrayHasKey('blocks', $slackBody);

        $telegramBody = WebhookFormatterFactory::make(WebhookEndpoint::PROVIDER_TELEGRAM)->format('partner_lead.created', ['store_name' => 'PakLap']);
        $this->assertSame('HTML', $telegramBody['parse_mode']);
        $this->assertStringContainsString('PakLap', $telegramBody['text']);

        $superAdmin = User::create([
            'name' => 'Webhook Admin',
            'email' => 'webhook-admin@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        // Register healthy signed JSON webhook and intentionally failing webhook via admin UI
        $this->actingAs($superAdmin)
            ->post('/admin/system/webhooks', [
                'name' => 'Ops Signed Bus',
                'provider' => WebhookEndpoint::PROVIDER_GENERIC_JSON,
                'url' => 'https://hooks.example.test/ops',
                'secret' => 'super-hmac-secret',
                'events' => ['scraper.failed', 'report.created', 'partner_lead.created', 'price.alert_triggered'],
            ])
            ->assertRedirect();

        $this->actingAs($superAdmin)
            ->post('/admin/system/webhooks', [
                'name' => 'Broken Endpoint',
                'provider' => WebhookEndpoint::PROVIDER_SLACK,
                'url' => 'https://hooks.example.test/broken',
                'events' => ['scraper.failed'],
            ])
            ->assertRedirect();

        $healthy = WebhookEndpoint::where('name', 'Ops Signed Bus')->firstOrFail();
        $broken = WebhookEndpoint::where('name', 'Broken Endpoint')->firstOrFail();

        Http::fake([
            'https://hooks.example.test/ops' => Http::response(['ok' => true], 200),
            'https://hooks.example.test/broken' => Http::response('Server Error', 500),
        ]);

        // Test ping verifies HMAC-SHA256 signature header
        $this->actingAs($superAdmin)
            ->post("/admin/system/webhooks/{$healthy->id}/ping")
            ->assertRedirect()
            ->assertSessionHas('admin_status');

        Http::assertSent(function (HttpClientRequest $req): bool {
            if ($req->url() !== 'https://hooks.example.test/ops') {
                return false;
            }
            $expected = 'sha256='.hash_hmac('sha256', $req->body(), 'super-hmac-secret');

            return $req->header('X-PriceScout-Signature')[0] === $expected
                && $req->header('X-PriceScout-Event')[0] === 'webhook.ping';
        });

        // Fault isolation: broken endpoint returning 500 NEVER breaks ScrapeOrchestrator
        $failingScraper = $this->createMock(CzoneScraper::class);
        $failingScraper->method('scrape')->willThrowException(new RuntimeException('Upstream 503 outage'));
        $this->app->instance(CzoneScraper::class, $failingScraper);

        $log = app(ScrapeOrchestrator::class)->runStore(Store::where('slug', 'czone')->firstOrFail());
        $this->assertSame('failed', $log->status);

        $broken->refresh();
        $this->assertSame(500, $broken->last_status_code);
        $this->assertStringContainsString('HTTP 500', (string) $broken->last_error);

        // Public hooks dispatch cleanly on shopper price reports, partner leads, and triggered price alerts
        $store = Store::where('slug', 'paklap')->firstOrFail();
        $product = Product::create([
            'slug' => 'webhook-hook-gpu',
            'normalized_title' => 'webhook hook gpu',
            'brand' => 'NVIDIA',
            'model_number' => 'WH-4060',
            'department' => 'pc-components',
            'category' => 'gpus',
            'current_min_price_pkr' => 110000,
        ]);
        StoreListing::create([
            'store_id' => $store->id,
            'product_id' => $product->id,
            'raw_title' => 'RTX 4060 Hook GPU',
            'department' => 'pc-components',
            'category' => 'gpus',
            'original_price' => 110000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 110000,
            'product_url' => 'https://paklap.test/wh-4060',
            'is_active' => true,
        ]);

        $this->post('/product/'.$product->slug.'/report', [
            'issue_type' => 'wrong_price',
            'details' => 'Listed higher at checkout',
        ])->assertRedirect();

        $this->post('/partner-with-us', [
            'store_name' => 'Galaxy Tech PK',
            'website_url' => 'https://galaxytech.pk',
            'contact_name' => 'Ali Raza',
            'contact_email' => 'ali@galaxytech.pk',
            'interest_type' => 'cpc_partnership',
        ])->assertRedirect();

        PriceAlert::create([
            'product_id' => $product->id,
            'email' => 'buyer@example.pk',
            'target_price_pkr' => 120000,
            'unsubscribe_token' => str_repeat('a', 64),
            'status' => PriceAlert::STATUS_ACTIVE,
        ]);
        Mail::fake();
        app(PriceAlertEvaluatorService::class)->evaluate();

        Http::assertSent(fn (HttpClientRequest $r) => ($r->header('X-PriceScout-Event')[0] ?? '') === 'report.created');
        Http::assertSent(fn (HttpClientRequest $r) => ($r->header('X-PriceScout-Event')[0] ?? '') === 'partner_lead.created');
        Http::assertSent(fn (HttpClientRequest $r) => ($r->header('X-PriceScout-Event')[0] ?? '') === 'price.alert_triggered');

        $this->expectException(InvalidArgumentException::class);
        WebhookFormatterFactory::make('unknown_provider');
    }

    public function test_currency_rate_service_spread_normalizer_and_live_fx_api_sync(): void
    {
        $marketer = User::create([
            'name' => 'Marketer FX',
            'email' => 'marketer-fx@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        // Seeded GBP matches config baseline 350.00
        $normalizer = app(CurrencyNormalizer::class);
        $this->assertSame(35000.0, $normalizer->normalize(100.0, 'GBP'));

        // Updating base rate + 2% buffer spread applies cleanly via cache
        $this->actingAs($marketer)
            ->post('/admin/settings/currency', [
                'currency_code' => 'USD',
                'rate_to_pkr' => 280.0,
                'spread_percent' => 2.0,
            ])
            ->assertRedirect()
            ->assertSessionHas('admin_status');

        // Effective = 280 * 1.02 = 285.60 -> 100 USD = 28,560 PKR
        $this->assertSame(28560.0, $normalizer->normalize(100.0, 'USD'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'currency.updated']);

        // 1-click Live FX API Sync inverts open.er-api PKR base rates while preserving manual spreads
        Http::fake([
            CurrencyRateService::SYNC_API_URL => Http::response([
                'result' => 'success',
                'base_code' => 'PKR',
                'rates' => [
                    'GBP' => 1 / 360.0,
                    'USD' => 1 / 282.0,
                    'AED' => 1 / 76.5,
                    'EUR' => 1 / 305.0,
                ],
            ], 200),
        ]);

        $this->actingAs($marketer)
            ->post('/admin/settings/currency/sync')
            ->assertRedirect()
            ->assertSessionHas('admin_status');

        $gbp = CurrencyRate::where('currency_code', 'GBP')->firstOrFail();
        $usd = CurrencyRate::where('currency_code', 'USD')->firstOrFail();

        $this->assertEqualsWithDelta(360.0, $gbp->rate_to_pkr, 0.01);
        $this->assertSame('api', $gbp->source);
        $this->assertNotNull($gbp->fetched_at);
        // Preserved 2% spread on USD: 282 * 1.02 = 287.64
        $this->assertEqualsWithDelta(287.64, $usd->effectiveRate(), 0.02);
        $this->assertDatabaseHas('audit_logs', ['action' => 'currency.synced']);
    }

    public function test_catalog_guardrail_brand_aliases_spam_quarantine_and_admin_rbac(): void
    {
        $this->seed(StoreSeeder::class);
        $store = Store::where('slug', 'priceoye')->firstOrFail();

        $merchant = User::create([
            'name' => 'Merchant No Rules',
            'email' => 'merchant-rules@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MERCHANT,
            'store_id' => $store->id,
            'is_active' => true,
        ]);
        $editor = User::create([
            'name' => 'Catalog Editor',
            'email' => 'editor-rules@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);

        $this->actingAs($merchant)->get('/admin/catalog-rules')->assertStatus(403);
        $this->actingAs($editor)->get('/admin/catalog-rules')->assertOk();

        // Editor adds a custom brand alias & quarantine keyword
        $this->actingAs($editor)
            ->post('/admin/catalog-rules/aliases', [
                'alias' => 'customphone',
                'canonical_brand' => 'CustomBrand',
            ])
            ->assertRedirect();

        $this->actingAs($editor)
            ->post('/admin/catalog-rules/quarantine', [
                'department_slug' => 'pc-components',
                'rule_type' => 'blocked_keyword',
                'rule_value' => 'dummy placeholder',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', ['action' => 'catalog_alias.saved']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'catalog_quarantine.created']);

        // Dynamic alias resolution works in cached CatalogGuardrailService & ProductMatcherService
        $matcher = app(ProductMatcherService::class);
        $this->assertSame('Xiaomi', $matcher->extractBrand('Redmi Note 13 Pro 256GB'));
        $this->assertSame('CustomBrand', $matcher->extractBrand('CustomPhone Ultra 5G'));

        // Zero N+1 DB queries while checking guardrails during scraping
        app(CatalogGuardrailService::class)->getGuardrails();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $reason = app(CatalogGuardrailService::class)->shouldQuarantine('iPhone 15 Pro Max Back Cover Matte', 'mobiles', 500);
        $queriesDuringScrapeCheck = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(0, $queriesDuringScrapeCheck);
        $this->assertNotNull($reason);

        // Mock scraper returning 2 quarantined junk items + 1 real smartphone
        $mockScraper = $this->createMock(PriceOyeScraper::class);
        $mockScraper->method('scrape')->willReturn([
            [
                'raw_title' => 'Samsung S24 Silicone Back Cover',
                'original_price' => 500.0,
                'currency' => 'PKR',
                'category' => 'mobiles',
                'product_url' => 'https://priceoye.test/s24-back-cover',
            ],
            [
                'raw_title' => 'Kids Mini Pocket Phone',
                'original_price' => 2500.0,
                'currency' => 'PKR',
                'category' => 'mobiles',
                'product_url' => 'https://priceoye.test/mini-phone',
            ],
            [
                'raw_title' => 'Samsung Galaxy A55 5G 256GB PTA Approved',
                'original_price' => 122000.0,
                'currency' => 'PKR',
                'category' => 'mobiles',
                'product_url' => 'https://priceoye.test/galaxy-a55',
            ],
        ]);
        $this->app->instance(PriceOyeScraper::class, $mockScraper);

        $log = app(ScrapeOrchestrator::class)->runStore($store);

        $this->assertSame('success', $log->status);
        $this->assertSame(3, $log->items_found);
        $this->assertSame(1, $log->items_updated);
        $this->assertSame(2, $log->items_skipped);
        $this->assertSame(0, $log->items_failed);
        $this->assertSame(1, StoreListing::where('store_id', $store->id)->count());
    }

    public function test_login_brute_force_lockout_and_active_session_revocation(): void
    {
        config(['session.driver' => 'database']);

        $superAdmin = User::create([
            'name' => 'Sec Super',
            'email' => 'sec-super@pricescout.pk',
            'password' => 'correct-pass',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $editor = User::create([
            'name' => 'Locked Editor',
            'email' => 'locked-editor@pricescout.pk',
            'password' => 'editor-secret',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);

        RateLimiter::clear('admin-login:locked-editor@pricescout.pk|127.0.0.1');

        // 4 failures remain regular bad-credential rejections
        for ($i = 1; $i <= 4; $i++) {
            $this->post('/admin/login', [
                'email' => 'locked-editor@pricescout.pk',
                'password' => 'wrong-pass',
            ])->assertSessionHasErrors('email');
        }

        // 5th failure triggers brute-force lockout & writes auth.lockout audit record
        $this->post('/admin/login', [
            'email' => 'locked-editor@pricescout.pk',
            'password' => 'wrong-pass',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.lockout']);

        // Even with the right password, locked account stays blocked with remaining seconds notice
        $response = $this->post('/admin/login', [
            'email' => 'locked-editor@pricescout.pk',
            'password' => 'editor-secret',
        ]);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('seconds', session('errors')->first('email'));
        $this->assertGuest();

        RateLimiter::clear('admin-login:locked-editor@pricescout.pk|127.0.0.1');

        // Self-service "Sign Out Other Sessions" on /admin/profile
        $currentSessId = 'sess-current-123';
        $otherSessId = 'sess-other-456';
        DB::table('sessions')->insert([
            ['id' => $currentSessId, 'user_id' => $editor->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'Chrome/120 Linux', 'payload' => 'a:0:{}', 'last_activity' => time()],
            ['id' => $otherSessId, 'user_id' => $editor->id, 'ip_address' => '10.0.0.99', 'user_agent' => 'Firefox/122 Windows', 'payload' => 'a:0:{}', 'last_activity' => time() - 120],
        ]);

        // Set session ID manually in session store so revokeOtherSessions preserves only non-matching OR deletes other IDs cleanly
        $this->actingAs($editor)
            ->get('/admin/profile')
            ->assertOk()
            ->assertSee('Active Browser Sessions')
            ->assertSee('10.0.0.99');

        $this->actingAs($editor)
            ->post('/admin/profile/sessions/revoke-others')
            ->assertRedirect('/admin/profile');

        $this->assertDatabaseHas('audit_logs', ['action' => 'security.sessions_revoked']);
        $this->assertDatabaseMissing('sessions', ['id' => $otherSessId]);

        // Super Admin Force Logout kills all active DB sessions for target user
        DB::table('sessions')->insert([
            ['id' => 'target-sess-1', 'user_id' => $editor->id, 'ip_address' => '192.168.1.5', 'user_agent' => 'Safari/17 Mac OS X', 'payload' => 'a:0:{}', 'last_activity' => time()],
            ['id' => 'super-sess-keep', 'user_id' => $superAdmin->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'Chrome/120 Linux', 'payload' => 'a:0:{}', 'last_activity' => time()],
        ]);

        $this->actingAs($superAdmin)
            ->post("/admin/users/{$editor->id}/revoke-sessions")
            ->assertRedirect()
            ->assertSessionHas('admin_status');

        $this->assertSame(0, DB::table('sessions')->where('user_id', $editor->id)->count());
        $this->assertDatabaseHas('sessions', ['id' => 'super-sess-keep']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.user_sessions_revoked']);
    }
}
