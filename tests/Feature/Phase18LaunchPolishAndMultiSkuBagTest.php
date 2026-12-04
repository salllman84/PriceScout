<?php

namespace Tests\Feature;

use App\Domain\Commerce\DirectOrderService;
use App\Models\AuditLog;
use App\Models\DirectOrder;
use App\Models\DirectOrderItem;
use App\Models\DirectProduct;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DirectProductSeeder;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase18LaunchPolishAndMultiSkuBagTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_users_can_create_and_update_fulfillment_ops_without_store_id_and_login(): void
    {
        $this->seed(StoreSeeder::class);
        $store = Store::firstOrFail();
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        // Form page includes Fulfillment Ops in role selector
        $this->actingAs($superAdmin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Fulfillment Ops');

        // Create Fulfillment Ops user (even if store_id happens to be selected, store_id is coerced to null)
        $this->actingAs($superAdmin)
            ->post(route('admin.users.store'), [
                'name' => 'Bilal Warehouse',
                'email' => 'ops-bilal@pricescout.pk',
                'password' => 'SecretPass123!',
                'role' => User::ROLE_FULFILLMENT,
                'store_id' => $store->id,
            ])
            ->assertRedirect(route('admin.users.index'));

        $fulfillmentUser = User::where('email', 'ops-bilal@pricescout.pk')->firstOrFail();
        $this->assertSame(User::ROLE_FULFILLMENT, $fulfillmentUser->role);
        $this->assertNull($fulfillmentUser->store_id);

        // Update another user to Fulfillment Ops without passing store_id
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $this->actingAs($superAdmin)
            ->post(route('admin.users.role', $editor), [
                'role' => User::ROLE_FULFILLMENT,
            ])
            ->assertRedirect();

        $this->assertSame(User::ROLE_FULFILLMENT, $editor->fresh()->role);
        $this->assertNull($editor->fresh()->store_id);

        // Created Fulfillment Ops user can log in cleanly & reach /admin + /admin/orders (but hits branded 403 on /admin/users)
        $this->actingAs($fulfillmentUser)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('In-Store: PriceScout Direct Cables');

        $this->actingAs($fulfillmentUser)
            ->get(route('admin.orders.index'))
            ->assertOk();

        $this->actingAs($fulfillmentUser)
            ->get(route('admin.users.index'))
            ->assertStatus(403)
            ->assertSee('HTTP 403')
            ->assertSee('Access Restricted')
            ->assertSee('Return to Admin Overview');
    }

    public function test_unit_cost_snapshot_persists_backfills_and_profit_analytics_strictly_hide_from_fulfillment(): void
    {
        $this->seed(DirectProductSeeder::class);
        $cable = DirectProduct::where('sku', 'PS-AC-33W')->firstOrFail();
        $this->assertSame(135, $cable->cost_price_pkr);

        $order = app(DirectOrderService::class)->placeOrder([
            'customer_name' => 'Cost Test Shop',
            'phone_whatsapp' => '03007778899',
            'city' => 'Lahore',
            'shipping_address' => 'Hall Road',
            'payment_method' => DirectOrder::PAYMENT_BANK_TRANSFER,
        ], $cable, 100);

        $item = $order->items()->firstOrFail();
        $this->assertSame(135, $item->unit_cost_snapshot_pkr);
        $this->assertArrayNotHasKey('unit_cost_snapshot_pkr', $item->toArray());

        // Later increasing factory cost on DirectProduct does NOT alter historical unit_cost_snapshot_pkr
        $cable->update(['cost_price_pkr' => 210]);
        $this->assertSame(135, $item->fresh()->unit_cost_snapshot_pkr);

        // Backfill sets unit_cost_snapshot_pkr cleanly on null rows from DirectProduct
        DB::table('direct_order_items')->where('id', $item->id)->update(['unit_cost_snapshot_pkr' => null]);
        $costs = DB::table('direct_products')->whereNotNull('cost_price_pkr')->pluck('cost_price_pkr', 'id');
        foreach ($costs as $pid => $cost) {
            DB::table('direct_order_items')->where('direct_product_id', $pid)->whereNull('unit_cost_snapshot_pkr')->update(['unit_cost_snapshot_pkr' => (int) $cost]);
        }
        $this->assertSame(210, $item->fresh()->unit_cost_snapshot_pkr);

        // Reset cost snapshot cleanly to verify 100 pcs @ 225 - 135 cost = Rs. 9,000 profit (40.0% margin)
        DB::table('direct_order_items')->where('id', $item->id)->update(['unit_cost_snapshot_pkr' => 135]);

        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $marketer = User::factory()->create(['role' => User::ROLE_MARKETER]);
        $fulfillment = User::factory()->create(['role' => User::ROLE_FULFILLMENT]);

        // SuperAdmin & Marketer DO see Gross Profit & Net Margin on /admin and /admin/orders
        foreach ([$superAdmin, $marketer] as $privileged) {
            $this->actingAs($privileged)
                ->get(route('admin.dashboard'))
                ->assertOk()
                ->assertSee('30d Direct Gross Profit')
                ->assertSee('Rs. 9,000')
                ->assertSee('Net Margin: 40.0%');

            $this->actingAs($privileged)
                ->get(route('admin.orders.index'))
                ->assertOk()
                ->assertSee('30-Day Direct Gross Profit')
                ->assertSee('Rs. 9,000')
                ->assertSee('40.0%');
        }

        // Fulfillment Ops NEVER sees cost, profit, or margin metrics anywhere
        $this->actingAs($fulfillment)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('30d Direct Revenue')
            ->assertDontSee('30d Direct Gross Profit')
            ->assertDontSee('Net Margin:')
            ->assertDontSee('Rs. 9,000');

        $this->actingAs($fulfillment)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertDontSee('30-Day Direct Gross Profit')
            ->assertDontSee('30-Day Net Margin')
            ->assertDontSee('Rs. 9,000');
    }

    public function test_multi_sku_wholesale_bag_checkout_enforces_payment_security_cost_snapshot_and_atomic_restore(): void
    {
        $this->seed(DirectProductSeeder::class);

        $skuA = DirectProduct::where('sku', 'PS-AB-18W')->firstOrFail(); // wholesale_only, stock 2400
        $skuB = DirectProduct::where('sku', 'PS-AC-33W')->firstOrFail(); // hybrid, stock 3000

        // Public /wholesale/bag & /wholesale/bag-quote render cleanly and never leak cost_price_pkr
        $bagPage = $this->get(route('wholesale.bag'))->assertOk();
        $bagPage->assertDontSee('cost_price_pkr');

        $this->getJson(route('wholesale.bag.quote', ['slugs' => "{$skuA->slug},{$skuB->slug}"]))
            ->assertOk()
            ->assertJsonMissingPath('items.0.cost_price_pkr')
            ->assertJsonFragment(['sku' => 'PS-AB-18W'])
            ->assertJsonFragment(['sku' => 'PS-AC-33W']);

        $html = (string) $bagPage->getContent();
        $this->assertSame(1, preg_match('/name="checkout_token"\s+value="([^"]+)"/', $html, $matches));
        $token = $matches[1];

        // 1. Honeypot rejection on bag POST
        $this->post(route('wholesale.bag.order'), [
            'checkout_token' => $token,
            'hp_field' => 'bot-spam',
            'customer_name' => 'Bot Bag',
            'phone_whatsapp' => '03001234567',
            'city' => 'Lahore',
            'shipping_address' => 'Spam Market',
            'payment_method' => DirectOrder::PAYMENT_BANK_TRANSFER,
            'items' => [
                ['direct_product_id' => $skuA->id, 'quantity' => 100],
            ],
        ])->assertRedirect(route('wholesale.bag'));

        $this->assertSame(0, DirectOrder::count());

        // 2. Mixed Bag (100x Wholesale PS-AB-18W + 5x Retail PS-AC-33W) rejects COD
        $this->post(route('wholesale.bag.order'), [
            'checkout_token' => $token,
            'customer_name' => 'Mixed Bag COD Fail',
            'phone_whatsapp' => '03001112233',
            'city' => 'Lahore',
            'shipping_address' => 'Hall Road',
            'payment_method' => DirectOrder::PAYMENT_COD,
            'items' => [
                ['direct_product_id' => $skuA->id, 'quantity' => 100],
                ['direct_product_id' => $skuB->id, 'quantity' => 5],
            ],
        ])->assertSessionHasErrors('payment_method');

        $this->assertSame(0, DirectOrder::count());

        // 3. Valid Multi-SKU Bag POST consolidates duplicate SKUs, ignores forged totals/prices, deducts stocks, snapshots costs
        $resp = $this->post(route('wholesale.bag.order'), [
            'checkout_token' => $token,
            'customer_name' => 'Sadiq Mobile Center',
            'shop_name' => 'Sadiq Traders',
            'phone_whatsapp' => '+92 321-4455667',
            'city' => 'Rawalpindi',
            'shipping_address' => 'Imperial Market Shop 18',
            'payment_method' => DirectOrder::PAYMENT_BANK_TRANSFER,
            'total_pkr' => 1,
            'status' => DirectOrder::STATUS_DELIVERED,
            'payment_status' => DirectOrder::PAYMENT_STATUS_PAID,
            'items' => [
                ['direct_product_id' => $skuA->id, 'quantity' => 60],
                ['direct_product_id' => $skuA->id, 'quantity' => 40], // consolidates to 100 pcs @ Rs. 165 = 16,500
                ['direct_product_id' => $skuB->id, 'quantity' => 5],   // hybrid < 100 MOQ -> retail 5 pcs @ Rs. 420 = 2,100
            ],
        ])->assertRedirect();

        $combinedOrder = DirectOrder::with('items')->firstOrFail();
        $this->assertSame(DirectOrder::TYPE_WHOLESALE, $combinedOrder->order_type);
        $this->assertSame(DirectOrder::STATUS_PENDING, $combinedOrder->status);
        $this->assertSame(DirectOrder::PAYMENT_STATUS_UNPAID, $combinedOrder->payment_status);
        $this->assertSame(18600, $combinedOrder->total_pkr);
        $this->assertCount(2, $combinedOrder->items);

        $this->assertSame(2300, $skuA->fresh()->stock_qty);
        $this->assertSame(2995, $skuB->fresh()->stock_qty);

        // Confirmation, tracking & printable invoice show both SKUs seamlessly
        $this->followRedirects($resp)
            ->assertOk()
            ->assertSee($combinedOrder->order_number)
            ->assertSee('PS-AB-18W')
            ->assertSee('PS-AC-33W')
            ->assertSee('Rs. 18,600');

        $this->post('/track-order', [
            'order_number' => $combinedOrder->order_number,
            'phone_whatsapp' => '03214455667',
        ])->assertOk()->assertSee('100 pcs')->assertSee('5 pcs');

        $fulfillment = User::factory()->create(['role' => User::ROLE_FULFILLMENT]);
        $this->actingAs($fulfillment)
            ->get(route('admin.orders.invoice', $combinedOrder))
            ->assertOk()
            ->assertSee('PS-AB-18W')
            ->assertSee('PS-AC-33W')
            ->assertSee('Rs. 18,600')
            ->assertDontSee('135')
            ->assertDontSee('105');

        // 4. Duplicate bag token replay fails cleanly
        $this->post(route('wholesale.bag.order'), [
            'checkout_token' => $token,
            'customer_name' => 'Replay Attempt',
            'phone_whatsapp' => '03214455667',
            'city' => 'Rawalpindi',
            'shipping_address' => 'Imperial Market',
            'payment_method' => DirectOrder::PAYMENT_BANK_TRANSFER,
            'items' => [
                ['direct_product_id' => $skuA->id, 'quantity' => 100],
            ],
        ])->assertSessionHasErrors('checkout_token');

        // 5. Cancel combined order -> BOTH SKUs restock cleanly; then lower skuB stock below 5 and try restoring -> atomic 422 rollback!
        $this->actingAs($fulfillment)
            ->post(route('admin.orders.transition', $combinedOrder), ['status' => DirectOrder::STATUS_CANCELLED])
            ->assertRedirect();

        $this->assertSame(2400, $skuA->fresh()->stock_qty);
        $this->assertSame(3000, $skuB->fresh()->stock_qty);

        // Deplete skuB stock to 2 pcs while skuA still has 2400 pcs -> restore MUST abort completely & leave skuA = 2400!
        $skuB->update(['stock_qty' => 2]);

        $this->actingAs($fulfillment)
            ->post(route('admin.orders.transition', $combinedOrder), ['status' => DirectOrder::STATUS_PENDING])
            ->assertStatus(422)
            ->assertSee('Cannot restore order');

        $this->assertSame(DirectOrder::STATUS_CANCELLED, $combinedOrder->fresh()->status);
        $this->assertSame(2400, $skuA->fresh()->stock_qty);
        $this->assertSame(2, $skuB->fresh()->stock_qty);
    }

    public function test_trust_legal_pages_sitemap_and_branded_error_views(): void
    {
        $this->seed(StoreSeeder::class);

        $this->get(route('trust.about'))
            ->assertOk()
            ->assertSee('100% Login-Free Storefront')
            ->assertSee('Partner With Us');

        $this->get(route('trust.privacy'))
            ->assertOk()
            ->assertSee('Zero Public Shopper Accounts')
            ->assertSee('ip_hash');

        $this->get(route('trust.warranty'))
            ->assertOk()
            ->assertSee('Official Replacement Warranty')
            ->assertSee('Shopkeeper Sample Packs');

        // Footer links present on public pages
        $this->get('/')
            ->assertOk()
            ->assertSee(route('trust.about'))
            ->assertSee(route('trust.privacy'))
            ->assertSee(route('trust.warranty'));

        // Sitemap pages include all 3 trust routes
        $this->get(route('sitemaps.pages'))
            ->assertOk()
            ->assertSee(route('trust.about'))
            ->assertSee(route('trust.privacy'))
            ->assertSee(route('trust.warranty'));

        // Branded 403 renders cleanly for Editor trying /admin/users
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $this->actingAs($editor)
            ->get(route('admin.users.index'))
            ->assertStatus(403)
            ->assertSee('Access Restricted')
            ->assertSee('Return to Admin Overview');

        // Branded 500 view renders cleanly without DB dependencies or leaks
        $rendered500 = view('errors.500')->render();
        $this->assertStringContainsString('HTTP 500', $rendered500);
        $this->assertStringContainsString('Something went wrong on our end', $rendered500);
    }
}
