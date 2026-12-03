<?php

namespace Tests\Feature;

use App\Domain\Pricing\CompetitorMatrixService;
use App\Domain\Roles\AbstractStaffRole;
use App\Domain\Roles\EditorRole;
use App\Domain\Roles\MerchantRole;
use App\Domain\Roles\StaffRoleFactory;
use App\Models\AuditLog;
use App\Models\OutboundClickEvent;
use App\Models\PriceReport;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreListing;
use App\Models\User;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase13MerchantPortalAndMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_branch_merchant_role_inheritance_and_tenant_scoping(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();
        $paklap = Store::where('slug', 'paklap')->firstOrFail();

        $merchantRole = StaffRoleFactory::make(User::ROLE_MERCHANT);
        $this->assertInstanceOf(MerchantRole::class, $merchantRole);
        $this->assertInstanceOf(AbstractStaffRole::class, $merchantRole);
        $this->assertNotInstanceOf(EditorRole::class, $merchantRole);

        $superAdmin = User::create([
            'name' => 'Root Super',
            'email' => 'root-p13@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        // Creating a merchant account requires a store_id
        $this->actingAs($superAdmin)
            ->post('/admin/users', [
                'name' => 'Missing Store Merchant',
                'email' => 'missing-store@czone.pk',
                'password' => 'password123',
                'role' => User::ROLE_MERCHANT,
            ])
            ->assertSessionHasErrors('store_id');

        $this->actingAs($superAdmin)
            ->post('/admin/users', [
                'name' => 'Czone Merchant',
                'email' => 'partner@czone.pk',
                'password' => 'password123',
                'role' => User::ROLE_MERCHANT,
                'store_id' => $czone->id,
            ])
            ->assertRedirect('/admin/users');

        $merchant = User::where('email', 'partner@czone.pk')->firstOrFail();
        $this->assertSame($czone->id, $merchant->store_id);

        // Login redirects merchant directly to /partner (not /admin)
        $this->post('/admin/login', [
            'email' => 'partner@czone.pk',
            'password' => 'password123',
        ])->assertRedirect('/partner');

        // Merchant is strictly blocked from /admin/* (403)
        $this->actingAs($merchant)->get('/admin')->assertStatus(403);
        $this->actingAs($merchant)->get('/admin/products')->assertStatus(403);
        $this->actingAs($merchant)->get('/admin/users')->assertStatus(403);

        // Merchant accesses /partner overview, analytics, profile & statements for Czone ONLY
        $czone->update(['cpc_rate_pkr' => 15.00, 'is_verified_partner' => true]);

        $product = Product::create([
            'slug' => 'logitech-mx-master-3s',
            'normalized_title' => 'logitech mx master 3s mouse',
            'brand' => 'Logitech',
            'model_number' => 'MX-MASTER-3S',
            'category' => 'mice',
            'department' => 'accessories',
            'current_min_price_pkr' => 28000,
        ]);

        $czoneListing = StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'Logitech MX Master 3S Wireless Mouse',
            'category' => 'mice',
            'department' => 'accessories',
            'original_price' => 28000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 28000,
            'product_url' => 'https://czone.com.pk/mx-master-3s',
            'is_active' => true,
        ]);

        $paklapListing = StoreListing::create([
            'store_id' => $paklap->id,
            'product_id' => $product->id,
            'raw_title' => 'Logitech MX Master 3S Mouse Paklap',
            'category' => 'mice',
            'department' => 'accessories',
            'original_price' => 31000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 31000,
            'product_url' => 'https://paklap.pk/mx-master-3s',
            'is_active' => true,
        ]);

        OutboundClickEvent::create([
            'store_listing_id' => $czoneListing->id,
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'channel' => 'utm_referral',
            'is_valid_billable' => true,
            'ip_hash' => hash('sha256', 'czone-visitor'),
            'clicked_at' => now()->subDay(),
        ]);

        OutboundClickEvent::create([
            'store_listing_id' => $paklapListing->id,
            'store_id' => $paklap->id,
            'product_id' => $product->id,
            'channel' => 'utm_referral',
            'is_valid_billable' => true,
            'ip_hash' => hash('sha256', 'paklap-visitor'),
            'clicked_at' => now()->subDay(),
        ]);

        $this->actingAs($merchant)
            ->get('/partner')
            ->assertStatus(200)
            ->assertSee('Czone')
            ->assertSee('100%')
            ->assertSee('Rs. 15.00');

        $this->actingAs($merchant)
            ->get('/partner/analytics')
            ->assertStatus(200)
            ->assertSee('Logitech')
            ->assertSee('28,000')
            ->assertDontSee('31,000');

        // Reuses StatementExporterFactory cleanly scoped ONLY to Czone
        $htmlStmt = $this->actingAs($merchant)->get('/partner/statement?range=30d&format=html');
        $htmlStmt->assertStatus(200);
        $htmlStmt->assertSee('Czone');
        $htmlStmt->assertSee('15.00');

        $csvStmt = $this->actingAs($merchant)->get('/partner/statement?range=30d&format=csv');
        $csvStmt->assertStatus(200);
        $csvBody = $csvStmt->streamedContent();
        $this->assertStringContainsString('"Store Slug",czone', $csvBody);
        $this->assertStringContainsString('"Valid Billable Clicks",1', $csvBody);

        // Self-service profile update saves shipping/warranty/email while ignoring cpc_rate_pkr & is_verified_partner
        $this->actingAs($merchant)
            ->post('/partner/profile', [
                'shipping_summary' => 'Karachi Same-Day • Nationwide COD',
                'warranty_summary' => '1 Year Official Warranty',
                'partner_contact_email' => 'accounts@czone.com.pk',
                'cpc_rate_pkr' => 0.00,
                'is_verified_partner' => 0,
                'is_active' => 0,
            ])
            ->assertRedirect('/partner/profile');

        $czone->refresh();
        $this->assertSame('Karachi Same-Day • Nationwide COD', $czone->shipping_summary);
        $this->assertSame('15.00', number_format((float) $czone->cpc_rate_pkr, 2, '.', ''));
        $this->assertTrue((bool) $czone->is_verified_partner);
        $this->assertTrue((bool) $czone->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'partner.profile_updated',
            'user_id' => $merchant->id,
        ]);

        // Cross-tenant dispute isolation: Merchant responds to own Czone report -> 302; Paklap report -> 403
        $czoneReport = PriceReport::create([
            'product_id' => $product->id,
            'store_listing_id' => $czoneListing->id,
            'issue_type' => 'wrong_price',
            'details' => 'Listed 28k, check stock.',
            'status' => PriceReport::STATUS_OPEN,
        ]);

        $paklapReport = PriceReport::create([
            'product_id' => $product->id,
            'store_listing_id' => $paklapListing->id,
            'issue_type' => 'broken_link',
            'details' => '404 on Paklap page.',
            'status' => PriceReport::STATUS_OPEN,
        ]);

        $this->actingAs($merchant)
            ->get('/partner/reports')
            ->assertStatus(200)
            ->assertSee('Listed 28k, check stock.')
            ->assertDontSee('404 on Paklap page.');

        $this->actingAs($merchant)
            ->post('/partner/reports/'.$paklapReport->id.'/respond', [
                'merchant_response' => 'Should be blocked.',
            ])
            ->assertStatus(403);

        $this->actingAs($merchant)
            ->post('/partner/reports/'.$czoneReport->id.'/respond', [
                'merchant_response' => 'Stock replenished at Rs. 28,000 today.',
            ])
            ->assertRedirect();

        $this->assertSame('Stock replenished at Rs. 28,000 today.', $czoneReport->fresh()->merchant_response);
        $this->actingAs($superAdmin)
            ->get('/admin/reports')
            ->assertStatus(200)
            ->assertSee('Stock replenished at Rs. 28,000 today.');

        // Super Admin previewing Paklap via /admin/impersonate
        $this->actingAs($superAdmin)
            ->post('/admin/impersonate', [
                'role' => User::ROLE_MERCHANT,
                'store_id' => $paklap->id,
            ])
            ->assertRedirect('/partner');

        $this->actingAs($superAdmin)
            ->get('/partner')
            ->assertStatus(200)
            ->assertSee('Super Admin Merchant Preview')
            ->assertSee('Paklap');

        $this->actingAs($superAdmin)
            ->post('/admin/impersonate/stop')
            ->assertRedirect('/admin');
    }

    public function test_competitor_matrix_win_rates_widget_and_scheduled_sponsored_deals(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();
        $techarc = Store::where('slug', 'techarc')->firstOrFail();

        $marketer = User::create([
            'name' => 'Matrix Marketer',
            'email' => 'matrix-marketer@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        // Product A (gpus): Czone wins (100k vs 110k)
        $gpu = Product::create([
            'slug' => 'asus-dual-rtx-4060',
            'normalized_title' => 'asus dual rtx 4060 8gb',
            'brand' => 'ASUS',
            'model_number' => 'RTX 4060',
            'category' => 'gpus',
            'department' => 'pc-components',
            'current_min_price_pkr' => 100000,
        ]);
        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $gpu->id,
            'raw_title' => 'ASUS Dual RTX 4060 Czone',
            'category' => 'gpus',
            'department' => 'pc-components',
            'original_price' => 100000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 100000,
            'product_url' => 'https://czone.com.pk/asus-4060',
            'is_active' => true,
        ]);
        StoreListing::create([
            'store_id' => $techarc->id,
            'product_id' => $gpu->id,
            'raw_title' => 'ASUS Dual RTX 4060 TechArc',
            'category' => 'gpus',
            'department' => 'pc-components',
            'original_price' => 110000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 110000,
            'product_url' => 'https://techarc.pk/asus-4060',
            'is_active' => true,
        ]);

        // Product B (mice): TechArc wins (5k vs 6k)
        $mouse = Product::create([
            'slug' => 'razer-cobra-wired',
            'normalized_title' => 'razer cobra wired mouse',
            'brand' => 'Razer',
            'model_number' => 'COBRA',
            'category' => 'mice',
            'department' => 'accessories',
            'current_min_price_pkr' => 5000,
        ]);
        StoreListing::create([
            'store_id' => $techarc->id,
            'product_id' => $mouse->id,
            'raw_title' => 'Razer Cobra Mouse TechArc',
            'category' => 'mice',
            'department' => 'accessories',
            'original_price' => 5000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 5000,
            'product_url' => 'https://techarc.pk/cobra',
            'is_active' => true,
        ]);
        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $mouse->id,
            'raw_title' => 'Razer Cobra Mouse Czone',
            'category' => 'mice',
            'department' => 'accessories',
            'original_price' => 6000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 6000,
            'product_url' => 'https://czone.com.pk/cobra',
            'is_active' => true,
        ]);

        CompetitorMatrixService::clearCache();
        DB::enableQueryLog();
        $matrix = app(CompetitorMatrixService::class)->getMatrix();
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(4, $queryCount);
        $this->assertSame(2, $matrix['multi_store_products']);

        $czoneRow = collect($matrix['store_rows'])->first(fn ($r) => $r['store']->id === $czone->id);
        $this->assertNotNull($czoneRow);
        $this->assertSame(1, $czoneRow['win_count']);
        $this->assertSame(50.0, $czoneRow['win_rate_pct']);
        $this->assertEquals(500.0, $czoneRow['avg_delta_pkr']);
        $this->assertSame(10.0, $czoneRow['avg_delta_pct']);

        // CompetitorLeaderWidget renders polymorphically on /admin and Matrix appears on /admin/analytics
        $this->actingAs($marketer)
            ->get('/admin')
            ->assertStatus(200)
            ->assertSee('Competitor Price-Gap & Win-Rate Leaders')
            ->assertSee('50% win');

        $this->actingAs($marketer)
            ->get('/admin/analytics')
            ->assertStatus(200)
            ->assertSee('Competitor Price-Gap Intelligence Matrix')
            ->assertSee('Lowest-Price Wins');

        // Verify warm serialized DB cache with serializable_classes=false never emits __PHP_Incomplete_Class
        config([
            'cache.default' => 'database',
            'cache.serializable_classes' => false,
        ]);
        \Illuminate\Support\Facades\Cache::setDefaultDriver('database');
        CompetitorMatrixService::clearCache();

        $this->actingAs($marketer)->get('/admin')->assertOk();
        $this->actingAs($marketer)->get('/admin')->assertOk();
        $this->actingAs($marketer)->get('/admin/analytics')->assertOk();
        $this->assertSame(50.0, app(CompetitorMatrixService::class)->getStoreSummary($czone->id)['win_rate_pct']);

        // Schedule Sponsored Deal on $gpu via AdminProductController (active window)
        $this->actingAs($marketer)
            ->post('/admin/products/'.$gpu->id.'/featured', [
                'mode' => 'schedule',
                'is_featured' => '1',
                'sponsored_starts_at' => now()->subHour()->format('Y-m-d\TH:i'),
                'sponsored_ends_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'sponsored_priority' => 90,
            ])
            ->assertRedirect();

        $gpu->refresh();
        $this->assertTrue($gpu->isCurrentlySponsored());
        $this->assertSame(90, $gpu->sponsored_priority);
        $this->assertSame(1, Product::currentlySponsored()->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'product.sponsored_scheduled',
            'user_id' => $marketer->id,
        ]);

        // Public /deals, /department/pc-components, and /search showcase the active Sponsored Picks
        $this->get('/deals')
            ->assertStatus(200)
            ->assertSee('Sponsored Placements')
            ->assertSee('ASUS Dual RTX 4060 8GB');

        $this->get('/department/pc-components')
            ->assertStatus(200)
            ->assertSee('Sponsored Picks')
            ->assertSee('ASUS Dual RTX 4060 8GB');

        $this->get('/search?q=ASUS')
            ->assertStatus(200)
            ->assertSee('Sponsored Picks')
            ->assertSee('ASUS Dual RTX 4060 8GB');

        // Expire the sponsored placement -> automatically disappears without touching cron or is_featured
        $gpu->update(['sponsored_ends_at' => now()->subMinutes(5)]);
        $this->assertFalse($gpu->fresh()->isCurrentlySponsored());
        $this->assertSame(0, Product::currentlySponsored()->count());

        $this->get('/deals')
            ->assertStatus(200)
            ->assertDontSee('Sponsored Placements');

        $this->get('/department/pc-components')
            ->assertStatus(200)
            ->assertDontSee('Sponsored Picks');
    }
}
