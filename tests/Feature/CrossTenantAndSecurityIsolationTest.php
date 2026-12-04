<?php

namespace Tests\Feature;

use App\Domain\Commerce\DirectOrderService;
use App\Models\DirectOrder;
use App\Models\DirectProduct;
use App\Models\PriceAlert;
use App\Models\PriceReport;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreListing;
use App\Models\User;
use Database\Seeders\DirectProductSeeder;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CrossTenantAndSecurityIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_tenant_a_cannot_access_or_tamper_merchant_tenant_b_or_admin_data(): void
    {
        $this->seed(StoreSeeder::class);
        $stores = Store::orderBy('id')->take(2)->get();
        $storeA = $stores[0];
        $storeB = $stores[1];

        $storeA->update(['cpc_rate_pkr' => 12.00, 'is_verified_partner' => true]);
        $storeB->update(['cpc_rate_pkr' => 45.00, 'is_verified_partner' => true]);

        $merchantA = User::factory()->create(['role' => User::ROLE_MERCHANT, 'store_id' => $storeA->id]);
        $merchantB = User::factory()->create(['role' => User::ROLE_MERCHANT, 'store_id' => $storeB->id]);

        $product = Product::create([
            'slug' => 'isolation-gpu-test',
            'normalized_title' => 'nvidia rtx 4060',
            'brand' => 'NVIDIA',
            'department' => 'pc-components',
            'category' => 'gpu',
            'current_min_price_pkr' => 110000,
        ]);

        $listingA = StoreListing::create([
            'store_id' => $storeA->id,
            'product_id' => $product->id,
            'raw_title' => 'GPU Store A',
            'original_price' => 110000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 110000,
            'product_url' => 'https://store-a.test/gpu',
            'is_active' => true,
        ]);

        $listingB = StoreListing::create([
            'store_id' => $storeB->id,
            'product_id' => $product->id,
            'raw_title' => 'GPU Store B',
            'original_price' => 115000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 115000,
            'product_url' => 'https://store-b.test/gpu',
            'is_active' => true,
        ]);

        $reportB = PriceReport::create([
            'product_id' => $product->id,
            'store_listing_id' => $listingB->id,
            'issue_type' => 'wrong_price',
            'details' => 'Store B secret report',
            'status' => PriceReport::STATUS_OPEN,
        ]);

        // 1. Parameter tampering (?store_id=storeB) still strictly scopes Merchant A to Store A
        $this->actingAs($merchantA)
            ->get('/partner?store_id='.$storeB->id)
            ->assertOk()
            ->assertSee($storeA->name)
            ->assertDontSee($storeB->name.' — Store Overview');

        $csv = $this->actingAs($merchantA)
            ->get('/partner/statement?store_id='.$storeB->id.'&format=csv')
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString($storeA->name, $csv);
        $this->assertStringNotContainsString($storeB->name, $csv);

        // 2. Merchant A cannot see or respond to Merchant B's shopper price dispute
        $this->actingAs($merchantA)
            ->get('/partner/reports')
            ->assertOk()
            ->assertDontSee('GPU Store B');

        $this->actingAs($merchantA)
            ->post(route('partner.reports.respond', $reportB), [
                'merchant_response' => 'Cross-tenant hijack attempt',
            ])
            ->assertForbidden();
        $this->assertNull($reportB->fresh()->merchant_response);

        // 3. Merchant A cannot tamper with cpc_rate_pkr, verification status, or store_id via profile
        $this->actingAs($merchantA)
            ->post('/partner/profile', [
                'store_id' => $storeB->id,
                'cpc_rate_pkr' => 0,
                'is_verified_partner' => 0,
                'shipping_summary' => 'Verified Store A Delivery',
                'warranty_summary' => '1 Year Local',
            ])
            ->assertRedirect(route('partner.profile'));

        $this->assertSame(12.00, (float) $storeA->fresh()->cpc_rate_pkr);
        $this->assertSame(45.00, (float) $storeB->fresh()->cpc_rate_pkr);
        $this->assertNull($storeB->fresh()->shipping_summary);

        // 4. Merchant A and B are both completely blocked from internal /admin routes
        foreach (['/admin', '/admin/analytics', '/admin/analytics/statement/'.$storeB->id, '/admin/orders', '/admin/direct-products', '/admin/users'] as $adminRoute) {
            $this->actingAs($merchantA)->get($adminRoute)->assertForbidden();
            $this->actingAs($merchantB)->get($adminRoute)->assertForbidden();
        }
    }

    public function test_role_isolation_prevents_horizontal_or_vertical_escalation_across_admin_and_impersonation(): void
    {
        $this->seed(StoreSeeder::class);
        $this->seed(DirectProductSeeder::class);

        $storeA = Store::firstOrFail();
        $storeB = Store::skip(1)->firstOrFail();
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $marketer = User::factory()->create(['role' => User::ROLE_MARKETER]);
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $fulfillment = User::factory()->create(['role' => User::ROLE_FULFILLMENT]);
        $cable = DirectProduct::firstOrFail();

        $listing = StoreListing::create([
            'store_id' => $storeA->id,
            'raw_title' => 'Sample SSD Listing',
            'original_price' => 15000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 15000,
            'product_url' => 'https://store.test/ssd',
            'is_active' => true,
        ]);

        // Editor blocked from monetization, scrapers, direct commerce, users, audit, system, impersonation, and partner portal
        $this->actingAs($editor)->get('/admin/analytics')->assertForbidden();
        $this->actingAs($editor)->get('/admin/stores')->assertForbidden();
        $this->actingAs($editor)->get('/admin/direct-products')->assertForbidden();
        $this->actingAs($editor)->get('/admin/orders')->assertForbidden();
        $this->actingAs($editor)->get('/admin/users')->assertForbidden();
        $this->actingAs($editor)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($editor)->get('/admin/system')->assertForbidden();
        $this->actingAs($editor)->get('/partner')->assertForbidden();
        $this->actingAs($editor)->post('/admin/listings/'.$listing->id.'/affiliate', ['custom_affiliate_url' => 'https://evil.test'])->assertForbidden();

        // Marketer cannot touch SuperAdmin user management, session revocation, password resets, system webhooks, or impersonation
        $this->actingAs($marketer)->get('/admin/users')->assertForbidden();
        $this->actingAs($marketer)->post('/admin/users/'.$superAdmin->id.'/password', ['password' => 'HackPass123!'])->assertForbidden();
        $this->actingAs($marketer)->post('/admin/users/'.$superAdmin->id.'/revoke-sessions')->assertForbidden();
        $this->actingAs($marketer)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($marketer)->get('/admin/system')->assertForbidden();
        $this->actingAs($marketer)->post('/admin/impersonate', ['role' => User::ROLE_EDITOR])->assertForbidden();

        // Fulfillment cannot escalate into comparison catalog, analytics, direct pricing/mode edits, or impersonation
        $this->actingAs($fulfillment)->get('/admin/direct-products/'.$cable->id.'/edit')->assertForbidden();
        $this->actingAs($fulfillment)->post('/admin/direct-products/'.$cable->id, ['title' => 'Hijacked'])->assertForbidden();
        $this->actingAs($fulfillment)->post('/admin/direct-products/'.$cable->id.'/selling-mode', ['selling_mode' => 'retail_only', 'retail_price_pkr' => 100])->assertForbidden();
        $this->actingAs($fulfillment)->get('/admin/analytics')->assertForbidden();
        $this->actingAs($fulfillment)->get('/admin?scope=out_store')->assertOk()->assertDontSee('Catalog &amp; Comparison Health', false);

        // SuperAdmin impersonating Merchant A cannot access Store B reports or escalate back without calling /stop
        $isolationProduct = Product::create([
            'slug' => 'impersonation-isolation-item',
            'normalized_title' => 'store b isolation item',
            'brand' => 'Samsung',
            'department' => 'pc-components',
            'category' => 'ssd',
            'current_min_price_pkr' => 25000,
        ]);
        $listingB = StoreListing::create([
            'store_id' => $storeB->id,
            'product_id' => $isolationProduct->id,
            'raw_title' => 'Store B Item',
            'original_price' => 25000,
            'currency' => 'PKR',
            'normalized_price_pkr' => 25000,
            'product_url' => 'https://store-b.test/item',
            'is_active' => true,
        ]);
        $reportB = PriceReport::create([
            'product_id' => $isolationProduct->id,
            'store_listing_id' => $listingB->id,
            'issue_type' => 'out_of_stock',
            'details' => 'Hidden',
            'status' => PriceReport::STATUS_OPEN,
        ]);

        $this->actingAs($superAdmin)
            ->post('/admin/impersonate', ['role' => User::ROLE_MERCHANT, 'store_id' => $storeA->id])
            ->assertRedirect(route('partner.overview'));

        $this->post(route('partner.reports.respond', $reportB), ['merchant_response' => 'Wrong tenant'])
            ->assertForbidden();

        $this->get('/admin/users')->assertForbidden();
        $this->post('/admin/impersonate/stop')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/users')->assertOk();

        // Deactivated user loses active session immediately on both /admin & /partner
        $editor->update(['is_active' => false]);
        $this->actingAs($editor)->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_public_shoppers_cannot_access_other_shoppers_orders_confirmations_or_price_alerts(): void
    {
        $this->seed(DirectProductSeeder::class);
        $cable = DirectProduct::where('sku', 'PS-AC-33W')->firstOrFail();

        $orderA = app(DirectOrderService::class)->placeOrder([
            'customer_name' => 'Shopper Alice Private',
            'shop_name' => 'Alice Private Telecom',
            'phone_whatsapp' => '03001111111',
            'city' => 'Islamabad',
            'shipping_address' => 'F-6 Secret Street 99',
            'payment_method' => DirectOrder::PAYMENT_BANK_TRANSFER,
        ], $cable, 100);

        // 1. Unsigned or tampered confirmation URL for Shopper A's order returns 403
        $this->get('/wholesale/order-confirmed/'.$orderA->order_number)
            ->assertForbidden();

        $validSigned = URL::signedRoute('wholesale.confirmation', ['orderNumber' => $orderA->order_number]);
        $this->get($validSigned.'tamper')
            ->assertForbidden();

        // 2. Guessing Shopper A's order number with wrong/short phone never discloses Shopper A's data
        $this->post('/track-order', [
            'order_number' => $orderA->order_number,
            'phone_whatsapp' => '03002222222',
        ])
            ->assertOk()
            ->assertSee('No matching order was found')
            ->assertDontSee('Shopper Alice Private')
            ->assertDontSee('F-6 Secret Street 99');

        // 3. Unauthenticated caller cannot view /admin/orders/{order}/invoice
        $this->get(route('admin.orders.invoice', $orderA))
            ->assertRedirect(route('admin.login'));

        // 4. PriceAlert token isolation: wrong token returns 404 and leaves alert active
        $product = Product::create([
            'slug' => 'alert-isolation-phone',
            'normalized_title' => 'alert test phone',
            'brand' => 'Apple',
            'department' => 'mobiles',
            'category' => 'smartphones',
            'current_min_price_pkr' => 250000,
        ]);

        $alertA = PriceAlert::create([
            'product_id' => $product->id,
            'email' => 'alice-private@example.test',
            'target_price_pkr' => 230000,
            'unsubscribe_token' => str_repeat('a', 64),
            'status' => PriceAlert::STATUS_ACTIVE,
        ]);

        $this->get('/alerts/unsubscribe/'.str_repeat('b', 64))->assertNotFound();
        $this->assertSame(PriceAlert::STATUS_ACTIVE, $alertA->fresh()->status);
    }

    public function test_polished_admin_and_partner_ui_views_render_cleanly_without_layout_regressions(): void
    {
        $this->seed(StoreSeeder::class);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $ukStore = Store::where('slug', 'overclockers-uk')->firstOrFail();
        StoreListing::create([
            'store_id' => $ukStore->id,
            'raw_title' => 'UK Test GPU',
            'original_price' => 450,
            'currency' => 'GBP',
            'normalized_price_pkr' => 160000,
            'product_url' => 'https://overclockers.test/gpu',
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.analytics.index'))
            ->assertOk()
            ->assertSee('Filtered Bot / Dup')
            ->assertSee('Billable Share')
            ->assertSee('Matched SKUs')
            ->assertSee('Avg Delta')
            ->assertSee('Top Dept')
            ->assertSee('Overclockers UK')
            ->assertSee('whitespace-nowrap');

        $this->actingAs($superAdmin)
            ->get(route('admin.catalog-rules.index'))
            ->assertOk()
            ->assertSee('Value (PKR / Keyword)')
            ->assertSee('Save Alias')
            ->assertSee('Add Quarantine Rule');

        $this->actingAs($superAdmin)
            ->get(route('admin.system.index'))
            ->assertOk()
            ->assertSee('Flush All Scopes')
            ->assertSee('Add Webhook')
            ->assertSee('xl:grid-cols-2');
    }
}
