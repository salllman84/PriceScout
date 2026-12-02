<?php

namespace Tests\Feature;

use App\Models\OutboundClickEvent;
use App\Models\PriceReport;
use App\Models\Product;
use App\Models\ScrapeLog;
use App\Models\Store;
use App\Models\StoreListing;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class Phase11AdminAndBusinessPlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_five_department_budget_routes_return_200_and_seo_meta(): void
    {
        $this->seed(StoreSeeder::class);

        $urls = [
            '/mobiles/under-50000' => 'Best Mobile Phones Under Rs. 50,000 in Pakistan',
            '/laptops/under-150000' => 'Best Laptops Under Rs. 150,000 in Pakistan',
            '/tablets/under-80000' => 'Best Tablets Under Rs. 80,000 in Pakistan',
            '/accessories/under-5000' => 'Best Accessories Under Rs. 5,000 in Pakistan',
            '/pc-components/under-50000' => 'Best PC Components Under Rs. 50,000 in Pakistan',
            '/pc-components/gpus/under-100000' => 'Best Graphics Cards Under Rs. 100,000 in Pakistan',
        ];

        foreach ($urls as $path => $expectedHeading) {
            $resp = $this->get($path);
            $resp->assertStatus(200);
            $resp->assertSee("<title>{$expectedHeading} | PriceScout</title>", false);
            $resp->assertSee('<link rel="canonical" href="'.url($path).'">', false);
            $resp->assertSee($expectedHeading);
        }
    }

    public function test_admin_auth_session_lifecycle_password_reset_and_idempotent_seeder(): void
    {
        $this->seed(StoreSeeder::class);

        // Public site must never link to /admin and robots.txt must disallow it.
        $publicHome = $this->get('/');
        $publicHome->assertStatus(200);
        $publicHome->assertDontSee('/admin', false);

        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertIsString($robots);
        $this->assertStringContainsString('Disallow: /admin', $robots);

        // Unauthenticated visitors to /admin redirect cleanly to /admin/login.
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertStatus(200);

        // AdminUserSeeder seeds super_admin idempotently without overwriting a changed password.
        config([
            'services.admin.name' => 'Founder',
            'services.admin.email' => 'founder@pricescout.pk',
            'services.admin.password' => 'initial-password-123',
        ]);
        $this->seed(AdminUserSeeder::class);

        $admin = User::where('email', 'founder@pricescout.pk')->firstOrFail();
        $this->assertSame(User::ROLE_SUPER_ADMIN, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('initial-password-123', $admin->password));

        // Login via session form + Remember Me.
        $login = $this->post('/admin/login', [
            'email' => 'founder@pricescout.pk',
            'password' => 'initial-password-123',
            'remember' => '1',
        ]);
        $login->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);

        // Update display name & password from /admin/profile.
        $this->post('/admin/profile', [
            'name' => 'Salman Founder',
            'current_password' => 'initial-password-123',
            'password' => 'updated-secret-999',
            'password_confirmation' => 'updated-secret-999',
        ])->assertRedirect('/admin/profile');

        // Re-running AdminUserSeeder preserves updated password!
        $this->seed(AdminUserSeeder::class);
        $admin->refresh();
        $this->assertSame('Salman Founder', $admin->name);
        $this->assertTrue(Hash::check('updated-secret-999', $admin->password));

        // Logout clears session.
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();

        // Password reset token & reset form flow.
        $token = Password::broker()->createToken($admin);
        $this->get("/admin/reset-password/{$token}?email=".urlencode($admin->email))
            ->assertStatus(200);

        $this->post('/admin/reset-password', [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'reset-password-456',
            'password_confirmation' => 'reset-password-456',
        ])->assertRedirect('/admin/login');

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'reset-password-456',
        ])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);

        // CLI break-glass password reset command works cleanly.
        $this->artisan('pricescout:reset-admin-password', [
            'email' => $admin->email,
            '--password' => 'cli-reset-7890',
        ])->assertExitCode(0);

        $this->assertTrue(Hash::check('cli-reset-7890', $admin->fresh()->password));
    }

    public function test_admin_rbac_restricts_marketer_and_editor_permissions(): void
    {
        $this->seed(StoreSeeder::class);

        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $marketer = User::create([
            'name' => 'Growth Marketer',
            'email' => 'marketer@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        $editor = User::create([
            'name' => 'Catalog Editor',
            'email' => 'editor@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);

        $store = Store::firstOrFail();
        $product = Product::create([
            'slug' => 'logitech-g102-rbac',
            'normalized_title' => 'logitech g102 mouse',
            'brand' => 'Logitech',
            'model_number' => 'G102',
            'department' => 'accessories',
            'category' => 'mice',
        ]);
        $listing = StoreListing::create([
            'store_id' => $store->id,
            'product_id' => $product->id,
            'raw_title' => 'Logitech G102 Lightsync',
            'department' => 'accessories',
            'category' => 'mice',
            'original_price' => 5500,
            'currency' => 'PKR',
            'normalized_price_pkr' => 5500,
            'product_url' => 'https://example.com/g102',
            'is_active' => true,
        ]);

        // Editor: allowed Overview, Products catalog listing toggle, Price Reports; denied Analytics, Stores, Monetization, Settings, Team.
        $this->actingAs($editor)->get('/admin')->assertStatus(200)->assertDontSee('Team Management');
        $this->actingAs($editor)->get('/admin/products')->assertStatus(200);
        $this->actingAs($editor)->get('/admin/reports')->assertStatus(200);
        $this->actingAs($editor)->post("/admin/listings/{$listing->id}/toggle")->assertRedirect();
        $this->assertFalse($listing->fresh()->is_active);

        $this->actingAs($editor)->get('/admin/analytics')->assertStatus(403);
        $this->actingAs($editor)->get('/admin/stores')->assertStatus(403);
        $this->actingAs($editor)->get('/admin/settings')->assertStatus(403);
        $this->actingAs($editor)->post('/admin/settings', ['announcement_text' => 'Hack'])->assertStatus(403);
        $this->actingAs($editor)->post("/admin/products/{$product->id}/featured")->assertStatus(403);
        $this->actingAs($editor)->post("/admin/listings/{$listing->id}/affiliate", ['custom_affiliate_url' => 'https://bad.test'])->assertStatus(403);
        $this->actingAs($editor)->get('/admin/users')->assertStatus(403);

        // Marketer: allowed Analytics, Stores, Featured, Custom Affiliate, Settings; denied /admin/users.
        $this->actingAs($marketer)->get('/admin/analytics')->assertStatus(200);
        $this->actingAs($marketer)->get('/admin/stores')->assertStatus(200);
        $this->actingAs($marketer)->get('/admin/settings')->assertStatus(200);
        $this->actingAs($marketer)->post("/admin/products/{$product->id}/featured")->assertRedirect();
        $this->assertTrue($product->fresh()->is_featured);
        $this->actingAs($marketer)->get('/admin/users')->assertStatus(403);

        // Super Admin: allowed Team Management, create user, change role, deactivate, reset password.
        $this->actingAs($superAdmin)->get('/admin/users')->assertStatus(200);
        $this->actingAs($superAdmin)->post('/admin/users', [
            'name' => 'Junior Editor',
            'email' => 'junior@pricescout.pk',
            'password' => 'editorpass123',
            'role' => User::ROLE_EDITOR,
        ])->assertRedirect('/admin/users');

        $junior = User::where('email', 'junior@pricescout.pk')->firstOrFail();
        $this->actingAs($superAdmin)->post("/admin/users/{$junior->id}/toggle")->assertRedirect();
        $this->assertFalse($junior->fresh()->is_active);

        // Deactivated user cannot log in or stay logged in.
        $this->actingAs($junior->fresh())->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();

        $this->post('/admin/login', [
            'email' => 'junior@pricescout.pk',
            'password' => 'editorpass123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_custom_listing_affiliate_priority_click_events_and_csv_export(): void
    {
        $this->seed(StoreSeeder::class);

        $marketer = User::create([
            'name' => 'Marketer',
            'email' => 'm@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        $czone = Store::where('slug', 'czone')->firstOrFail();
        $czone->update(['affiliate_url_template' => 'https://store-partner.example/go?u={encoded_url}']);

        $product = Product::create([
            'slug' => 'hyperx-cloud-ii-affiliate',
            'normalized_title' => 'hyperx cloud ii headset',
            'brand' => 'HyperX',
            'model_number' => 'CLOUD II',
            'department' => 'accessories',
            'category' => 'headsets',
        ]);

        $listing = StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'HyperX Cloud II Gaming Headset',
            'department' => 'accessories',
            'category' => 'headsets',
            'original_price' => 24000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 24000,
            'product_url' => 'https://www.czone.com.pk/cloud-ii',
            'is_active' => true,
        ]);

        // Set per-listing custom affiliate override from Admin panel.
        $this->actingAs($marketer)->post("/admin/listings/{$listing->id}/affiliate", [
            'custom_affiliate_url' => 'https://direct-sponsor.example/deal/cloud-ii',
        ])->assertRedirect();

        // /out/{listing} prioritizes custom_affiliate_url over store template and logs OutboundClickEvent.
        $this->get('/out/'.$listing->id)
            ->assertRedirect('https://direct-sponsor.example/deal/cloud-ii');

        $this->assertSame(1, OutboundClickEvent::count());
        $this->assertSame(1, $listing->fresh()->outbound_clicks);

        // Seed additional click events at 15 days ago and 45 days ago to verify 7d / 30d / all windows.
        OutboundClickEvent::create([
            'store_listing_id' => $listing->id,
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'clicked_at' => now()->subDays(15),
        ]);
        OutboundClickEvent::create([
            'store_listing_id' => $listing->id,
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'clicked_at' => now()->subDays(45),
        ]);

        $this->actingAs($marketer)->get('/admin/analytics?period=7d')
            ->assertStatus(200)
            ->assertSee('Valid Billable Clicks')
            ->assertViewHas('totalClicks', 1);

        $this->actingAs($marketer)->get('/admin/analytics?period=30d')
            ->assertStatus(200)
            ->assertViewHas('totalClicks', 2);

        $this->actingAs($marketer)->get('/admin/analytics?period=all')
            ->assertStatus(200)
            ->assertViewHas('totalClicks', 3);

        $csv = $this->actingAs($marketer)->get('/admin/analytics/export?period=30d');
        $csv->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $csvContent = $csv->streamedContent();
        $this->assertStringContainsString('Czone', $csvContent);
        $this->assertStringContainsString('HyperX CLOUD II Headset', $csvContent);
    }

    public function test_site_settings_banner_tracking_tags_store_errors_and_public_price_reports(): void
    {
        $this->seed(StoreSeeder::class);

        $marketer = User::create([
            'name' => 'Marketer',
            'email' => 'settings@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        $editor = User::create([
            'name' => 'Editor',
            'email' => 'rep-editor@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);

        $czone = Store::where('slug', 'czone')->firstOrFail();

        ScrapeLog::create([
            'store_id' => $czone->id,
            'status' => 'failed',
            'items_found' => 0,
            'items_updated' => 0,
            'items_failed' => 0,
            'error_details' => 'cURL error 28: Connection timed out after 15000 ms',
            'started_at' => now()->subHour(),
            'finished_at' => now()->subHour(),
        ]);

        // /admin/stores surfaces exact error_details from the latest failed scrape log.
        $this->actingAs($marketer)->get('/admin/stores')
            ->assertStatus(200)
            ->assertSee('cURL error 28: Connection timed out after 15000 ms');

        // Configure announcement banner, GA4, Search Console meta, and AdSense via /admin/settings.
        $this->actingAs($marketer)->post('/admin/settings', [
            'announcement_enabled' => '1',
            'announcement_text' => 'Ramadan Tech Deals are Live!',
            'announcement_url' => '/deals',
            'ga4_measurement_id' => 'G-PRICESCOUT99',
            'search_console_meta' => '<meta name="google-site-verification" content="verify-token-xyz">',
            'adsense_enabled' => '1',
            'adsense_client_id' => 'ca-pub-555123',
        ])->assertRedirect('/admin/settings');

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('Ramadan Tech Deals are Live!');
        $home->assertSee('<meta name="google-site-verification" content="verify-token-xyz">', false);
        $home->assertSee('https://www.googletagmanager.com/gtag/js?id=G-PRICESCOUT99', false);
        $home->assertSee('data-ad-slot="home-mid"', false);

        // Public shopper (no login) submits a price report on /product/{slug}.
        $product = Product::create([
            'slug' => 'apple-ipad-10-64gb',
            'normalized_title' => 'apple ipad 10 64gb',
            'brand' => 'Apple',
            'model_number' => 'IPAD 10',
            'variant_key' => '64GB',
            'department' => 'tablets',
            'category' => 'tablets',
        ]);
        $listing = StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'Apple iPad 10th Gen 64GB',
            'department' => 'tablets',
            'category' => 'tablets',
            'original_price' => 115000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 115000,
            'product_url' => 'https://www.czone.com.pk/ipad-10',
            'is_active' => true,
        ]);

        $reportPost = $this->post("/product/{$product->slug}/report", [
            'issue_type' => 'wrong_price',
            'store_listing_id' => $listing->id,
            'details' => 'Store website currently shows Rs. 119,000.',
        ]);
        $reportPost->assertRedirect("/product/{$product->slug}");

        $report = PriceReport::firstOrFail();
        $this->assertSame(PriceReport::STATUS_OPEN, $report->status);
        $this->assertSame($listing->id, $report->store_listing_id);

        // Editor reviews and resolves the report from /admin/reports.
        $this->actingAs($editor)->get('/admin/reports')
            ->assertStatus(200)
            ->assertSee('Store website currently shows Rs. 119,000.');

        $this->actingAs($editor)->post("/admin/reports/{$report->id}/status", [
            'status' => PriceReport::STATUS_RESOLVED,
        ])->assertRedirect();

        $report->refresh();
        $this->assertSame(PriceReport::STATUS_RESOLVED, $report->status);
        $this->assertSame($editor->id, $report->resolved_by);
        $this->assertNotNull($report->resolved_at);
    }
}
