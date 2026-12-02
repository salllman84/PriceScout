<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\OutboundClickEvent;
use App\Models\PriceReport;
use App\Models\Product;
use App\Models\ScrapeLog;
use App\Models\Store;
use App\Models\StoreListing;
use App\Models\User;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase12AEnterpriseOopTest extends TestCase
{
    use RefreshDatabase;

    public function test_polymorphic_navigation_widgets_and_super_admin_impersonation_flow(): void
    {
        $this->seed(StoreSeeder::class);

        $superAdmin = User::create([
            'name' => 'Salman Super',
            'email' => 'super@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $marketer = User::create([
            'name' => 'Maya Marketer',
            'email' => 'marketer@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        $editor = User::create([
            'name' => 'Eli Editor',
            'email' => 'editor@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);

        // Editor sees Products & Catalog (never Affiliates/Users/Audit/Analytics widgets).
        $editorDash = $this->actingAs($editor)->get('/admin');
        $editorDash->assertStatus(200);
        $editorDash->assertSee('Products & Catalog');
        $editorDash->assertDontSee('Products & Affiliates');
        $editorDash->assertSee('Catalog & Comparison Health');
        $editorDash->assertSee('Open Price Reports Queue');
        $editorDash->assertDontSee('Referral Click Velocity');
        $editorDash->assertDontSee('Team Management');
        $editorDash->assertDontSee('Audit Log');

        $this->actingAs($editor)->get('/admin/products')
            ->assertStatus(200)
            ->assertSee('Products & Catalog Moderation')
            ->assertDontSee('Custom per-listing affiliate URL override');

        // Marketer & Editor cannot impersonate roles or view audit logs.
        $this->actingAs($marketer)->post('/admin/impersonate', ['role' => 'editor'])->assertStatus(403);
        $this->actingAs($editor)->post('/admin/impersonate', ['role' => 'marketer'])->assertStatus(403);
        $this->actingAs($editor)->post('/admin/impersonate/stop')->assertStatus(403);
        $this->actingAs($marketer)->get('/admin/audit-logs')->assertStatus(403);
        $this->actingAs($editor)->get('/admin/audit-logs')->assertStatus(403);

        // Super Admin starts role preview as Editor.
        $this->actingAs($superAdmin)->post('/admin/impersonate', ['role' => 'editor'])
            ->assertRedirect('/admin');

        $previewDash = $this->actingAs($superAdmin)->get('/admin');
        $previewDash->assertStatus(200);
        $previewDash->assertSee('Previewing as Editor');
        $previewDash->assertSee('Exit Preview');
        $previewDash->assertSee('Products & Catalog');
        $previewDash->assertDontSee('Recent Audit Activity');

        // While previewing as Editor, /admin/users, /admin/audit-logs, /admin/settings return 403.
        $this->actingAs($superAdmin)->get('/admin/users')->assertStatus(403);
        $this->actingAs($superAdmin)->get('/admin/audit-logs')->assertStatus(403);
        $this->actingAs($superAdmin)->get('/admin/settings')->assertStatus(403);

        // Exit preview remains reachable for underlying Super Admin and restores all permissions.
        $this->actingAs($superAdmin)->post('/admin/impersonate/stop')
            ->assertRedirect('/admin');

        $restoredDash = $this->actingAs($superAdmin)->get('/admin');
        $restoredDash->assertStatus(200);
        $restoredDash->assertDontSee('Previewing as Editor');
        $restoredDash->assertSee('Recent Audit Activity');
        $this->actingAs($superAdmin)->get('/admin/audit-logs')->assertStatus(200);

        $this->assertTrue(AuditLog::where('action', 'role.impersonation_started')->exists());
        $this->assertTrue(AuditLog::where('action', 'role.impersonation_stopped')->exists());
    }

    public function test_bot_click_filter_duplicate_window_and_channel_analytics(): void
    {
        $this->seed(StoreSeeder::class);

        $marketer = User::create([
            'name' => 'Marketer',
            'email' => 'clicks@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        $czone = Store::where('slug', 'czone')->firstOrFail();
        $czone->update(['affiliate_url_template' => 'https://partner.pk/go?u={encoded_url}']);

        $zah = Store::where('slug', 'zah-computers')->firstOrFail();

        $product = Product::create([
            'slug' => 'keychron-k2-bot-test',
            'normalized_title' => 'keychron k2 keyboard',
            'brand' => 'Keychron',
            'model_number' => 'K2',
            'department' => 'accessories',
            'category' => 'keyboards',
        ]);

        $storeTemplateListing = StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'Keychron K2 Wireless',
            'department' => 'accessories',
            'category' => 'keyboards',
            'original_price' => 25000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 25000,
            'product_url' => 'https://www.czone.com.pk/keychron-k2',
            'is_active' => true,
        ]);

        $customListing = StoreListing::create([
            'store_id' => $zah->id,
            'product_id' => $product->id,
            'raw_title' => 'Keychron K2 Mechanical',
            'department' => 'accessories',
            'category' => 'keyboards',
            'original_price' => 26000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 26000,
            'product_url' => 'https://zahcomputers.pk/keychron-k2',
            'custom_affiliate_url' => 'https://sponsor.pk/k2-special',
            'is_active' => true,
        ]);

        // 1. Genuine human click -> valid billable on store_affiliate channel with hashed IP (no raw IP).
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/120.0.0.0 Safari/537.36'])
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get('/out/'.$storeTemplateListing->id)
            ->assertRedirect('https://partner.pk/go?u=https%3A%2F%2Fwww.czone.com.pk%2Fkeychron-k2');

        $this->assertSame(1, $storeTemplateListing->fresh()->outbound_clicks);

        $firstEvent = OutboundClickEvent::firstOrFail();
        $this->assertTrue($firstEvent->is_valid_billable);
        $this->assertSame('store_affiliate', $firstEvent->channel);
        $this->assertNull($firstEvent->filter_reason);
        $this->assertSame(64, strlen((string) $firstEvent->ip_hash));
        $this->assertNotSame('203.0.113.10', $firstEvent->ip_hash);

        // 2. Duplicate click from same IP within 10 minutes -> still redirects, NOT billable.
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/120.0.0.0 Safari/537.36'])
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get('/out/'.$storeTemplateListing->id)
            ->assertRedirect('https://partner.pk/go?u=https%3A%2F%2Fwww.czone.com.pk%2Fkeychron-k2');

        $this->assertSame(1, $storeTemplateListing->fresh()->outbound_clicks);

        // 3. Bot / crawler click -> still redirects, NOT billable.
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)'])
            ->withServerVariables(['REMOTE_ADDR' => '66.249.66.1'])
            ->get('/out/'.$customListing->id)
            ->assertRedirect('https://sponsor.pk/k2-special');

        $this->assertSame(0, $customListing->fresh()->outbound_clicks);

        // 4. Genuine click on custom affiliate listing -> billable on custom_affiliate channel.
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Firefox/122.0'])
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.44'])
            ->get('/out/'.$customListing->id)
            ->assertRedirect('https://sponsor.pk/k2-special');

        $this->assertSame(1, $customListing->fresh()->outbound_clicks);
        $this->assertSame(2, OutboundClickEvent::where('is_valid_billable', true)->count());
        $this->assertSame(2, OutboundClickEvent::where('is_valid_billable', false)->count());
        $this->assertSame(1, OutboundClickEvent::where('filter_reason', 'duplicate_window')->count());
        $this->assertSame(1, OutboundClickEvent::where('filter_reason', 'bot_user_agent')->count());

        $analytics = $this->actingAs($marketer)->get('/admin/analytics?period=7d');
        $analytics->assertStatus(200);
        $analytics->assertSee('Valid Billable Clicks');
        $analytics->assertSee('Filtered Bot / Duplicate Clicks');
        $analytics->assertSee('Custom Affiliate Link');
        $analytics->assertSee('Store Affiliate Template');
        $analytics->assertViewHas('totalClicks', 2);
        $analytics->assertViewHas('filteredClicks', 2);

        $csv = $this->actingAs($marketer)->get('/admin/analytics/export?period=7d');
        $csvContent = $csv->streamedContent();
        $this->assertStringContainsString('Monetization Channel', $csvContent);
        $this->assertStringContainsString('custom_affiliate', $csvContent);
        $this->assertStringContainsString('Valid Billable Clicks', $csvContent);
    }

    public function test_admin_mutations_create_immutable_audit_logs_visible_only_to_super_admin(): void
    {
        $this->seed(StoreSeeder::class);

        $superAdmin = User::create([
            'name' => 'Super',
            'email' => 'audit-super@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $czone = Store::where('slug', 'czone')->firstOrFail();

        $product = Product::create([
            'slug' => 'corsair-hs60-audit',
            'normalized_title' => 'corsair hs60 headset',
            'brand' => 'Corsair',
            'model_number' => 'HS60',
            'department' => 'accessories',
            'category' => 'headsets',
        ]);

        $listing = StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'Corsair HS60 Pro',
            'department' => 'accessories',
            'category' => 'headsets',
            'original_price' => 18000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 18000,
            'product_url' => 'https://www.czone.com.pk/hs60',
            'is_active' => true,
        ]);

        $report = PriceReport::create([
            'product_id' => $product->id,
            'store_listing_id' => $listing->id,
            'issue_type' => 'wrong_price',
            'status' => PriceReport::STATUS_OPEN,
        ]);

        ScrapeLog::create([
            'store_id' => $czone->id,
            'status' => 'failed',
            'items_found' => 0,
            'items_updated' => 0,
            'items_failed' => 0,
            'error_details' => 'HTTP 403 Cloudflare block',
            'started_at' => now()->subMinutes(5),
            'finished_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($superAdmin)->post("/admin/stores/{$czone->id}/toggle")->assertRedirect();
        $this->actingAs($superAdmin)->post("/admin/stores/{$czone->id}/toggle")->assertRedirect();
        $this->actingAs($superAdmin)->post("/admin/stores/{$czone->id}/affiliate", [
            'affiliate_url_template' => 'https://aff.pk/cz?u={encoded_url}',
        ])->assertRedirect();
        $this->actingAs($superAdmin)->post("/admin/products/{$product->id}/featured")->assertRedirect();
        $this->actingAs($superAdmin)->post("/admin/listings/{$listing->id}/affiliate", [
            'custom_affiliate_url' => 'https://aff.pk/hs60',
        ])->assertRedirect();
        $this->actingAs($superAdmin)->post("/admin/listings/{$listing->id}/toggle")->assertRedirect();
        $this->actingAs($superAdmin)->post('/admin/settings', ['announcement_text' => 'Sale Live'])->assertRedirect();
        $this->actingAs($superAdmin)->post('/admin/cache/clear')->assertRedirect();
        $this->actingAs($superAdmin)->post("/admin/reports/{$report->id}/status", ['status' => 'resolved'])->assertRedirect();
        $this->actingAs($superAdmin)->post('/admin/users', [
            'name' => 'New Editor',
            'email' => 'new-editor@pricescout.pk',
            'password' => 'secretpass123',
            'role' => User::ROLE_EDITOR,
        ])->assertRedirect();

        $expectedActions = [
            'store.toggled',
            'store.affiliate_updated',
            'product.featured_toggled',
            'listing.affiliate_updated',
            'listing.toggled',
            'settings.updated',
            'cache.cleared',
            'report.status_updated',
            'user.created',
        ];

        foreach ($expectedActions as $action) {
            $this->assertTrue(AuditLog::where('action', $action)->exists(), "Missing audit action [{$action}]");
        }

        // Ensure store affiliate audit log captures exact before/after values without passwords.
        $storeAffiliateLog = AuditLog::where('action', 'store.affiliate_updated')->firstOrFail();
        $this->assertNull($storeAffiliateLog->before_values['affiliate_url_template']);
        $this->assertSame('https://aff.pk/cz?u={encoded_url}', $storeAffiliateLog->after_values['affiliate_url_template']);

        // Dashboard ScraperFleetSlaWidget displays failing error snippet & Audit Log page renders diffs.
        $this->actingAs($superAdmin)->get('/admin')
            ->assertStatus(200)
            ->assertSee('HTTP 403 Cloudflare block')
            ->assertSee('Recent Audit Activity');

        $auditPage = $this->actingAs($superAdmin)->get('/admin/audit-logs?action=store.affiliate_updated');
        $auditPage->assertStatus(200);
        $auditPage->assertSee('store.affiliate_updated');
        $auditPage->assertSee('https://aff.pk/cz?u={encoded_url}');
    }
}
