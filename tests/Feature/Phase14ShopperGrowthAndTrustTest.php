<?php

namespace Tests\Feature;

use App\Domain\Alerts\PriceAlertEvaluatorService;
use App\Domain\Alerts\PriceDropAlertMail;
use App\Domain\Content\GuideContentRenderer;
use App\Domain\Reports\PriceReportService;
use App\Domain\Reports\States\DismissedReportState;
use App\Domain\Reports\States\InReviewReportState;
use App\Domain\Reports\States\InvalidReportTransitionException;
use App\Domain\Reports\States\OpenReportState;
use App\Domain\Reports\States\ReportStateFactory;
use App\Domain\Reports\States\ResolvedReportState;
use App\Domain\Trust\StoreReliabilityScorer;
use App\Models\AuditLog;
use App\Models\BuyingGuide;
use App\Models\ComparisonLog;
use App\Models\PriceAlert;
use App\Models\PriceReport;
use App\Models\Product;
use App\Models\ScrapeLog;
use App\Models\Store;
use App\Models\StoreListing;
use App\Models\User;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class Phase14ShopperGrowthAndTrustTest extends TestCase
{
    use RefreshDatabase;

    private function createProductWithOffer(
        Store $store,
        string $slug,
        string $title,
        int $pricePkr,
        string $brand = 'NVIDIA',
        string $model = 'RTX-4060',
        string $category = 'gpus',
        string $department = 'pc-components',
    ): array {
        $product = Product::create([
            'slug' => $slug,
            'normalized_title' => strtolower($title),
            'brand' => $brand,
            'model_number' => $model,
            'category' => $category,
            'department' => $department,
            'current_min_price_pkr' => $pricePkr,
        ]);

        $listing = StoreListing::create([
            'store_id' => $store->id,
            'product_id' => $product->id,
            'raw_title' => $title,
            'category' => $category,
            'department' => $department,
            'original_price' => $pricePkr,
            'currency' => 'PKR',
            'normalized_price_pkr' => $pricePkr,
            'product_url' => "https://{$store->slug}.test/{$slug}",
            'is_active' => true,
            'last_scraped_at' => now(),
        ]);

        return [$product, $listing];
    }

    public function test_compare_versus_seo_multi_product_and_bot_filtered_telemetry(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();
        $paklap = Store::where('slug', 'paklap')->firstOrFail();

        [$gpuA] = $this->createProductWithOffer($czone, 'rtx-4060-ti', 'NVIDIA GeForce RTX 4060 Ti 8GB', 142000, 'NVIDIA', 'RTX 4060 Ti');
        [$gpuB] = $this->createProductWithOffer($paklap, 'rx-7700-xt', 'AMD Radeon RX 7700 XT 12GB', 155000, 'AMD', 'RX 7700 XT');
        [$gpuC] = $this->createProductWithOffer($czone, 'rtx-4070-super', 'NVIDIA GeForce RTX 4070 Super', 198000, 'NVIDIA', 'RTX 4070 Super');

        // Product page shows + Compare button & tray scaffold cleanly (zero login)
        $this->get('/product/'.$gpuA->slug)
            ->assertOk()
            ->assertSee('data-compare-toggle', false)
            ->assertSee('data-compare-slug="'.$gpuA->slug.'"', false)
            ->assertSee('data-compare-tray', false);

        // Canonical head-to-head SEO matchup route
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/120.0'])
            ->get('/compare/rtx-4060-ti-vs-rx-7700-xt')
            ->assertOk()
            ->assertSee($gpuA->displayTitle())
            ->assertSee($gpuB->displayTitle())
            ->assertSee('Lowest Price Option')
            ->assertSee('Rs. 142,000')
            ->assertSee('Rs. 155,000');

        // Lexical canonical pair saved in comparison_logs
        $this->assertDatabaseHas('comparison_logs', [
            'slug_a' => 'rtx-4060-ti',
            'slug_b' => 'rx-7700-xt',
        ]);
        $this->assertSame(1, ComparisonLog::count());

        // Crawler UA must not pollute comparison telemetry
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)'])
            ->get('/compare/rtx-4060-ti-vs-rx-7700-xt')
            ->assertOk();
        $this->assertSame(1, ComparisonLog::count());

        // Multi-product query compare handles 3 products & records canonical pairs
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Firefox/122.0'])
            ->get('/compare?products=rtx-4070-super,rtx-4060-ti,rx-7700-xt')
            ->assertOk()
            ->assertSee($gpuC->displayTitle())
            ->assertSee($gpuA->displayTitle())
            ->assertSee($gpuB->displayTitle());

        $this->assertSame(4, ComparisonLog::count());

        // Marketer sees Top Compared Product Pairs inside /admin/search-intelligence
        $marketer = User::create([
            'name' => 'Marketer Growth',
            'email' => 'marketer-p14@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        $this->actingAs($marketer)
            ->get('/admin/search-intelligence')
            ->assertOk()
            ->assertSee('Top Compared Product Pairs')
            ->assertSee('rtx-4060-ti vs rx-7700-xt');
    }

    public function test_zero_account_price_drop_alerts_batch_evaluation_and_unsubscribe(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();

        [$product, $listing] = $this->createProductWithOffer(
            $czone,
            'lenovo-loq-15-rtx-4050',
            'Lenovo LOQ 15 RTX 4050 Gaming Laptop',
            265000,
            'Lenovo',
            'LOQ-15',
            'laptops',
            'laptops'
        );

        // Public product page exposes Notify Me form with zero authentication
        $this->get('/product/'.$product->slug)
            ->assertOk()
            ->assertSee('Notify Me on Price Drop')
            ->assertSee('No account needed');

        // Public POST creates normalized alert row
        $this->post('/product/'.$product->slug.'/alert', [
            'email' => 'Sallman.Buyer@Example.com',
            'target_price_pkr' => 245000,
        ])->assertRedirect();

        $alert = PriceAlert::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame('sallman.buyer@example.com', $alert->email);
        $this->assertSame(245000, $alert->target_price_pkr);
        $this->assertSame(PriceAlert::STATUS_ACTIVE, $alert->status);
        $this->assertSame(64, strlen($alert->unsubscribe_token));

        // Price has NOT dropped yet -> command triggers nothing
        Mail::fake();
        $this->artisan('pricescout:evaluate-alerts')->assertExitCode(0);
        Mail::assertNothingSent();

        // Price drops below target -> evaluator triggers and batches status update
        $listing->update(['original_price' => 239000, 'normalized_price_pkr' => 239000]);
        $product->update([
            'previous_min_price_pkr' => 265000,
            'current_min_price_pkr' => 239000,
            'price_dropped_at' => now(),
        ]);

        $summary = app(PriceAlertEvaluatorService::class)->evaluate();
        $this->assertSame(['checked' => 1, 'triggered' => 1, 'errors' => 0], $summary);

        Mail::assertSent(PriceDropAlertMail::class, function (PriceDropAlertMail $mail) use ($alert): bool {
            return $mail->hasTo('sallman.buyer@example.com')
                && str_contains($mail->render(), 'Rs. 239,000')
                && str_contains($mail->render(), $alert->unsubscribe_token);
        });

        $alert->refresh();
        $this->assertSame(PriceAlert::STATUS_TRIGGERED, $alert->status);
        $this->assertSame(239000, $alert->triggered_price_pkr);
        $this->assertNotNull($alert->triggered_at);

        // Re-running does not send duplicate mail
        Mail::fake();
        $this->artisan('pricescout:evaluate-alerts')->assertExitCode(0);
        Mail::assertNothingSent();

        // Unsubscribe token deactivates a new active alert cleanly without login
        $second = PriceAlert::create([
            'product_id' => $product->id,
            'email' => 'second.shopper@example.com',
            'target_price_pkr' => 220000,
            'unsubscribe_token' => str_repeat('b', 64),
            'status' => PriceAlert::STATUS_ACTIVE,
        ]);

        $this->get('/alerts/unsubscribe/'.$second->unsubscribe_token)
            ->assertOk()
            ->assertSee('Unsubscribed');

        $this->assertSame(PriceAlert::STATUS_UNSUBSCRIBED, $second->fresh()->status);

        // Admin reports telemetry shows masked email (sa***@example.com), never raw email
        $editor = User::create([
            'name' => 'Editor Alerts',
            'email' => 'editor-p14-alerts@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);

        $this->actingAs($editor)
            ->get('/admin/reports')
            ->assertOk()
            ->assertSee('sa***@example.com')
            ->assertDontSee('sallman.buyer@example.com');
    }

    public function test_algorithmic_store_reliability_scorer_batched_queries_and_surfacing(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();
        $paklap = Store::where('slug', 'paklap')->firstOrFail();

        $czone->update(['is_verified_partner' => true]);
        $paklap->update(['is_verified_partner' => false]);

        [$product, $paklapListing] = $this->createProductWithOffer(
            $paklap,
            'samsung-990-pro-1tb',
            'Samsung 990 Pro 1TB NVMe SSD',
            32000,
            'Samsung',
            '990-PRO-1TB',
            'ssds',
            'pc-components'
        );

        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'Samsung 990 Pro 1TB NVMe M.2',
            'category' => 'ssds',
            'department' => 'pc-components',
            'original_price' => 33500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 33500,
            'product_url' => 'https://czone.test/990-pro',
            'is_active' => true,
            'last_scraped_at' => now(),
        ]);

        // Healthy verified Czone vs failing + disputed Paklap
        ScrapeLog::create([
            'store_id' => $czone->id,
            'status' => 'success',
            'started_at' => now()->subHours(2),
            'finished_at' => now()->subHours(1),
        ]);
        ScrapeLog::create([
            'store_id' => $paklap->id,
            'status' => 'failed',
            'started_at' => now()->subHours(5),
            'finished_at' => now()->subHours(4),
        ]);
        PriceReport::create([
            'product_id' => $product->id,
            'store_listing_id' => $paklapListing->id,
            'issue_type' => 'wrong_price',
            'status' => PriceReport::STATUS_OPEN,
        ]);

        StoreReliabilityScorer::clearCache();
        $scorer = app(StoreReliabilityScorer::class);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $scores = $scorer->getAllScores();
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Must compute all 12 stores in 4 batched queries (zero N+1)
        $this->assertLessThanOrEqual(5, $queryCount);
        $this->assertCount(Store::count(), $scores);
        $this->assertGreaterThan($scores[$paklap->id]['score'], $scores[$czone->id]['score']);
        $this->assertLessThanOrEqual(5.0, $scores[$czone->id]['score']);
        $this->assertGreaterThanOrEqual(0.0, $scores[$paklap->id]['score']);

        // Surfaced on public product page
        $this->get('/product/'.$product->slug)
            ->assertOk()
            ->assertSee('★ '.$scores[$czone->id]['label']);

        // Surfaced on /admin/stores
        $marketer = User::create([
            'name' => 'Marketer Trust',
            'email' => 'marketer-trust@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        $this->actingAs($marketer)
            ->get('/admin/stores')
            ->assertOk()
            ->assertSee('★ '.$scores[$czone->id]['label'].'/5.0');

        // Surfaced on /partner portal overview
        $merchant = User::create([
            'name' => 'Czone Merchant Trust',
            'email' => 'merchant-trust@czone.pk',
            'password' => 'password123',
            'role' => User::ROLE_MERCHANT,
            'store_id' => $czone->id,
            'is_active' => true,
        ]);

        $this->actingAs($merchant)
            ->get('/partner')
            ->assertOk()
            ->assertSee('Algorithmic Store Reliability Score')
            ->assertSee('★ '.$scores[$czone->id]['label'])
            ->assertSee('Scraper Uptime (35%)');
    }

    public function test_editorial_buying_guides_cms_xss_safety_batch_shortcodes_and_rbac(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();
        $paklap = Store::where('slug', 'paklap')->firstOrFail();

        [$gpu1] = $this->createProductWithOffer($czone, 'best-gpu-1', 'NVIDIA RTX 4060 Gaming OC', 112000);
        [$gpu2] = $this->createProductWithOffer($paklap, 'best-gpu-2', 'AMD Radeon RX 7600 XT', 105000, 'AMD', 'RX-7600-XT');

        $merchant = User::create([
            'name' => 'Merchant Blocked',
            'email' => 'merchant-guide-block@czone.pk',
            'password' => 'password123',
            'role' => User::ROLE_MERCHANT,
            'store_id' => $czone->id,
            'is_active' => true,
        ]);

        $editor = User::create([
            'name' => 'Chief Editor',
            'email' => 'editor-guide@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);

        // Merchant cannot access or mutate Buying Guides CMS (403)
        $this->actingAs($merchant)->get('/admin/guides')->assertStatus(403);
        $this->actingAs($merchant)->post('/admin/guides', [
            'title' => 'Blocked',
            'excerpt' => 'Blocked',
            'body_markdown' => 'Blocked',
            'status' => BuyingGuide::STATUS_PUBLISHED,
        ])->assertStatus(403);

        // Editor publishes a guide containing Markdown, XSS attempts & 2 [product:slug] shortcodes
        $markdown = "## Top Budget GPUs in Pakistan\n\n"
            ."<script>alert('xss')</script> Check out [Trusted Review](https://example.com) and [Bad Link](javascript:alert(1)).\n\n"
            ."- Best NVIDIA value\n"
            ."- Best AMD VRAM deal\n\n"
            ."[product:best-gpu-1]\n\n"
            .'[product:best-gpu-2]';

        $this->actingAs($editor)
            ->post('/admin/guides', [
                'title' => 'Best Gaming GPUs Under 150k PKR',
                'slug' => 'best-gaming-gpus-under-150k',
                'department_slug' => 'pc-components',
                'excerpt' => 'Expert guide comparing mid-range GPUs across Pakistani stores.',
                'body_markdown' => $markdown,
                'meta_title' => 'Best GPUs in Pakistan 2026 | PriceScout',
                'status' => BuyingGuide::STATUS_PUBLISHED,
            ])
            ->assertRedirect('/admin/guides');

        $guide = BuyingGuide::where('slug', 'best-gaming-gpus-under-150k')->firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $editor->id,
            'action' => 'buying_guide.created',
            'auditable_id' => $guide->id,
        ]);

        // Verify batched query hydration count on GuideContentRenderer::render()
        DB::flushQueryLog();
        DB::enableQueryLog();
        $renderedHtml = app(GuideContentRenderer::class)->render($guide->body_markdown);
        $renderQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(3, $renderQueries);
        $this->assertStringNotContainsString("<script>alert('xss')</script>", $renderedHtml);
        $this->assertStringNotContainsString('javascript:alert(1)', $renderedHtml);
        $this->assertStringContainsString('href="https://example.com"', $renderedHtml);
        $this->assertStringContainsString('Rs. 112,000', $renderedHtml);
        $this->assertStringContainsString('Rs. 105,000', $renderedHtml);

        // Public index & show pages render cleanly with Article JSON-LD and zero login
        $this->get('/guides')
            ->assertOk()
            ->assertSee('Best Gaming GPUs Under 150k PKR');

        $this->get('/guides/best-gaming-gpus-under-150k')
            ->assertOk()
            ->assertSee($gpu1->displayTitle())
            ->assertSee($gpu2->displayTitle())
            ->assertSee('"@type":"Article"', false)
            ->assertDontSee("<script>alert('xss')</script>", false);

        // Published guide & /guides hub appear inside sitemap
        $this->get('/sitemaps/pages.xml')
            ->assertOk()
            ->assertSee('/guides')
            ->assertSee('/guides/best-gaming-gpus-under-150k');

        // Unpublishing reverts public page to 404
        $this->actingAs($editor)
            ->post('/admin/guides/'.$guide->id.'/toggle')
            ->assertRedirect();

        $this->assertSame(BuyingGuide::STATUS_DRAFT, $guide->fresh()->status);
        $this->get('/guides/best-gaming-gpus-under-150k')->assertNotFound();
    }

    public function test_price_report_ticket_state_machine_and_audit_trail(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();

        [$product, $listing] = $this->createProductWithOffer($czone, 'test-state-ssd', 'WD Black SN850X 1TB', 29000);

        $report = PriceReport::create([
            'product_id' => $product->id,
            'store_listing_id' => $listing->id,
            'issue_type' => 'wrong_price',
            'details' => 'Store shows Rs. 31,500 on checkout',
            'status' => PriceReport::STATUS_OPEN,
        ]);

        // Factory verifies all 4 state implementations polymorphically
        $this->assertInstanceOf(OpenReportState::class, ReportStateFactory::make('open'));
        $this->assertInstanceOf(InReviewReportState::class, ReportStateFactory::make('in_review'));
        $this->assertInstanceOf(ResolvedReportState::class, ReportStateFactory::make('resolved'));
        $this->assertInstanceOf(DismissedReportState::class, ReportStateFactory::make('dismissed'));

        $editor = User::create([
            'name' => 'Report Moderator',
            'email' => 'moderator-p14@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);

        // Admin reports UI displays State Machine status tabs and allowed next transitions
        $this->actingAs($editor)
            ->get('/admin/reports')
            ->assertOk()
            ->assertSee('In Review')
            ->assertSee('Move to In Review')
            ->assertSee('Move to Resolved');

        // Legal transition: open -> in_review
        $this->actingAs($editor)
            ->post("/admin/reports/{$report->id}/status", [
                'status' => PriceReport::STATUS_IN_REVIEW,
                'resolution_notes' => 'Escalated to Czone feed audit team.',
            ])
            ->assertRedirect();

        $report->refresh();
        $this->assertSame(PriceReport::STATUS_IN_REVIEW, $report->status);
        $this->assertSame($editor->id, $report->resolved_by);
        $this->assertSame('Escalated to Czone feed audit team.', $report->resolution_notes);
        $this->assertNull($report->resolved_at);

        // Legal transition: in_review -> resolved
        $this->actingAs($editor)
            ->post("/admin/reports/{$report->id}/status", [
                'status' => PriceReport::STATUS_RESOLVED,
                'resolution_notes' => 'Confirmed price update after manual scrape.',
            ])
            ->assertRedirect();

        $report->refresh();
        $this->assertSame(PriceReport::STATUS_RESOLVED, $report->status);
        $this->assertNotNull($report->resolved_at);

        // Illegal direct transition: resolved -> dismissed throws HTTP 422 and preserves DB state
        $this->actingAs($editor)
            ->post("/admin/reports/{$report->id}/status", [
                'status' => PriceReport::STATUS_DISMISSED,
            ])
            ->assertStatus(422)
            ->assertSee("Cannot transition price report directly from 'resolved' to 'dismissed'.");

        $this->actingAs($editor)
            ->postJson("/admin/reports/{$report->id}/status", [
                'status' => PriceReport::STATUS_DISMISSED,
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);

        $this->assertSame(PriceReport::STATUS_RESOLVED, $report->fresh()->status);

        // Domain service throws typed exception on illegal transition from resolved -> in_review
        $threw = false;
        try {
            app(PriceReportService::class)->transition($report->fresh(), PriceReport::STATUS_IN_REVIEW, $editor);
        } catch (InvalidReportTransitionException $e) {
            $threw = true;
            $this->assertStringContainsString("from 'resolved' to 'in_review'", $e->getMessage());
        }
        $this->assertTrue($threw);

        // Legal reopen transition: resolved -> open resets resolver/resolved_at and logs audit trail
        $this->actingAs($editor)
            ->post("/admin/reports/{$report->id}/status", [
                'status' => PriceReport::STATUS_OPEN,
                'resolution_notes' => 'Reopened after second user signal.',
            ])
            ->assertRedirect();

        $report->refresh();
        $this->assertSame(PriceReport::STATUS_OPEN, $report->status);
        $this->assertNull($report->resolved_by);
        $this->assertNull($report->resolved_at);
        $this->assertSame(3, AuditLog::where('action', 'report.status_updated')->count());
    }
}
