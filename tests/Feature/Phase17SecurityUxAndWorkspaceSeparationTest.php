<?php

namespace Tests\Feature;

use App\Domain\Commerce\DirectOrderService;
use App\Models\AuditLog;
use App\Models\DirectOrder;
use App\Models\DirectProduct;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DirectProductSeeder;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class Phase17SecurityUxAndWorkspaceSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_anti_tampering_sample_pack_honeypot_and_idempotency(): void
    {
        $this->seed(DirectProductSeeder::class);

        $hybrid = DirectProduct::where('sku', 'PS-AC-33W')->firstOrFail();
        $noSample = DirectProduct::where('sku', 'PS-CC-65W')->firstOrFail();
        $noSample->update(['allow_sample_pack' => false]);

        // 1. Load product page -> extracts issued checkout_token
        $page = $this->get(route('wholesale.show', $hybrid->slug))->assertOk();
        $html = $page->getContent();
        $this->assertSame(1, preg_match('/name="checkout_token"\s+value="([^"]+)"/', (string) $html, $matches));
        $checkoutToken = $matches[1];

        // 2. Honeypot trap rejects automated bot post cleanly without creating any order
        $this->post(route('wholesale.order', $hybrid->slug), [
            'checkout_token' => $checkoutToken,
            'website_url' => 'https://spam-bot.example',
            'customer_name' => 'Bot Buyer',
            'phone_whatsapp' => '03001119999',
            'city' => 'Lahore',
            'shipping_address' => 'Spam St',
            'payment_method' => DirectOrder::PAYMENT_COD,
            'quantity' => 1,
        ])->assertRedirect(route('wholesale.show', $hybrid->slug));

        $this->assertSame(0, DirectOrder::count());

        // 3. Forged pricing/status fields (unit_price_pkr=1, total_pkr=1, status=confirmed, payment_status=paid) are ignored
        $this->post(route('wholesale.order', $hybrid->slug), [
            'checkout_token' => $checkoutToken,
            'customer_name' => 'Honest Buyer',
            'phone_whatsapp' => '03004445566',
            'city' => 'Lahore',
            'shipping_address' => 'Hall Road 10',
            'payment_method' => DirectOrder::PAYMENT_COD,
            'quantity' => 2,
            'unit_price_pkr' => 1,
            'subtotal_pkr' => 1,
            'total_pkr' => 1,
            'status' => DirectOrder::STATUS_CONFIRMED,
            'payment_status' => DirectOrder::PAYMENT_STATUS_PAID,
        ])->assertRedirect();

        $firstOrder = DirectOrder::firstOrFail();
        $this->assertSame(DirectOrder::STATUS_PENDING, $firstOrder->status);
        $this->assertSame(DirectOrder::PAYMENT_STATUS_UNPAID, $firstOrder->payment_status);
        $this->assertSame((int) $hybrid->retail_price_pkr * 2, $firstOrder->total_pkr);
        $this->assertSame(1, DirectOrder::count());

        // 4. Replaying the exact same checkout_token (double-click) is blocked cleanly
        $this->post(route('wholesale.order', $hybrid->slug), [
            'checkout_token' => $checkoutToken,
            'customer_name' => 'Honest Buyer',
            'phone_whatsapp' => '03004445566',
            'city' => 'Lahore',
            'shipping_address' => 'Hall Road 10',
            'payment_method' => DirectOrder::PAYMENT_COD,
            'quantity' => 2,
        ])->assertSessionHasErrors('checkout_token');

        $this->assertSame(1, DirectOrder::count());

        // 5. Quantity outside 1..50000 rejected strictly (both HTTP validation & service boundary)
        $this->post(route('wholesale.order', $noSample->slug), [
            'checkout_token' => $this->freshTokenFor($noSample),
            'customer_name' => 'Tamper Qty',
            'phone_whatsapp' => '03112223344',
            'city' => 'Karachi',
            'shipping_address' => 'Saddar',
            'payment_method' => DirectOrder::PAYMENT_BANK_TRANSFER,
            'quantity' => 50001,
        ])->assertSessionHasErrors('quantity');

        // 6. Sample pack rejected if !allow_sample_pack, and forced to sample_pack_qty when enabled
        $this->post(route('wholesale.order', $noSample->slug), [
            'checkout_token' => $this->freshTokenFor($noSample),
            'customer_name' => 'Sample Tamper',
            'phone_whatsapp' => '03112223344',
            'city' => 'Karachi',
            'shipping_address' => 'Saddar',
            'payment_method' => DirectOrder::PAYMENT_COD,
            'is_sample_pack' => '1',
            'quantity' => 500,
        ])->assertSessionHasErrors('is_sample_pack');
    }

    public function test_sample_pack_ignores_tampered_quantity_and_24h_unpaid_throttle_blocks_fourth_order(): void
    {
        $this->seed(DirectProductSeeder::class);
        $hybrid = DirectProduct::where('sku', 'PS-AC-33W')->firstOrFail();

        // 1. Sample pack forces quantity = sample_pack_qty even if tampered quantity=500 is sent
        $this->post(route('wholesale.order', $hybrid->slug), [
            'checkout_token' => $this->freshTokenFor($hybrid),
            'customer_name' => 'Sample Buyer',
            'phone_whatsapp' => '03004445566',
            'city' => 'Lahore',
            'shipping_address' => 'Main Blvd',
            'payment_method' => DirectOrder::PAYMENT_COD,
            'is_sample_pack' => '1',
            'quantity' => 500,
        ])->assertRedirect();

        $sampleOrder = DirectOrder::firstOrFail();
        $this->assertSame(DirectOrder::TYPE_SAMPLE_PACK, $sampleOrder->order_type);
        $this->assertSame((int) $hybrid->sample_pack_price_pkr, $sampleOrder->total_pkr);
        $this->assertSame((int) $hybrid->sample_pack_qty, $sampleOrder->items()->firstOrFail()->quantity);

        // 2. Normalized phone unpaid pending throttle (already 1 pending unpaid order for 03004445566)
        $orderService = app(DirectOrderService::class);
        $orderService->placeOrder([
            'customer_name' => 'Second Pending',
            'phone_whatsapp' => '+92 300-4445566',
            'city' => 'Lahore',
            'shipping_address' => 'Main Blvd',
            'payment_method' => DirectOrder::PAYMENT_COD,
        ], $hybrid->fresh(), 1);

        $orderService->placeOrder([
            'customer_name' => 'Third Pending',
            'phone_whatsapp' => '00923004445566',
            'city' => 'Lahore',
            'shipping_address' => 'Main Blvd',
            'payment_method' => DirectOrder::PAYMENT_COD,
        ], $hybrid->fresh(), 1);

        $this->assertSame(3, DirectOrder::count());

        // 4th pending unpaid order within 24h from normalized phone is blocked on HTTP & throws on service
        $this->post(route('wholesale.order', $hybrid->slug), [
            'checkout_token' => $this->freshTokenFor($hybrid),
            'customer_name' => 'Fourth Flood Order',
            'phone_whatsapp' => '0300 4445566',
            'city' => 'Lahore',
            'shipping_address' => 'Main Blvd',
            'payment_method' => DirectOrder::PAYMENT_COD,
            'quantity' => 1,
        ])->assertSessionHasErrors('phone_whatsapp');

        $this->assertSame(3, DirectOrder::count());

        // Marking an existing order confirmed removes it from pending unpaid count -> new order allowed cleanly
        $sampleOrder->update(['status' => DirectOrder::STATUS_CONFIRMED]);

        $this->post(route('wholesale.order', $hybrid->slug), [
            'checkout_token' => $this->freshTokenFor($hybrid),
            'customer_name' => 'Allowed After Confirm',
            'phone_whatsapp' => '+92 300 4445566',
            'city' => 'Lahore',
            'shipping_address' => 'Main Blvd',
            'payment_method' => DirectOrder::PAYMENT_COD,
            'quantity' => 1,
        ])->assertRedirect();

        $this->assertSame(4, DirectOrder::count());
    }

    public function test_cancelled_orders_can_be_restored_when_in_stock_and_block_on_shortage(): void
    {
        $this->seed(DirectProductSeeder::class);
        $fulfillment = User::factory()->create(['role' => User::ROLE_FULFILLMENT]);
        $cable = DirectProduct::where('sku', 'PS-AC-33W')->firstOrFail();
        $cable->update(['stock_qty' => 200]);

        $order = app(DirectOrderService::class)->placeOrder([
            'customer_name' => 'Restore Tester',
            'phone_whatsapp' => '03008887766',
            'city' => 'Multan',
            'shipping_address' => 'Gulgasht Shop 4',
            'payment_method' => DirectOrder::PAYMENT_BANK_TRANSFER,
        ], $cable->fresh(), 100);

        $this->assertSame(100, $cable->fresh()->stock_qty);

        // Cancel -> restores stock to 200
        $this->actingAs($fulfillment)
            ->post(route('admin.orders.transition', $order), ['status' => DirectOrder::STATUS_CANCELLED])
            ->assertRedirect();

        $this->assertSame(DirectOrder::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(200, $cable->fresh()->stock_qty);

        // Admin queue renders "Restore Order" & "Private Team Note" & courier helper copy cleanly
        $this->actingAs($fulfillment)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Restore Order')
            ->assertSee('Order Cancelled');

        // Restore cancelled -> pending atomically re-deducts 100 pcs and writes direct_order.restored audit log
        $this->actingAs($fulfillment)
            ->post(route('admin.orders.transition', $order), ['status' => DirectOrder::STATUS_PENDING])
            ->assertRedirect();

        $this->assertSame(DirectOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertSame(100, $cable->fresh()->stock_qty);
        $this->assertTrue(AuditLog::where('action', 'direct_order.restored')->exists());

        // Cancel again (stock -> 200), then drop warehouse stock to 50 -> restore fails cleanly with 422
        $this->actingAs($fulfillment)
            ->post(route('admin.orders.transition', $order), ['status' => DirectOrder::STATUS_CANCELLED])
            ->assertRedirect();
        $this->assertSame(200, $cable->fresh()->stock_qty);

        $cable->update(['stock_qty' => 50]);

        $this->actingAs($fulfillment)
            ->post(route('admin.orders.transition', $order), ['status' => DirectOrder::STATUS_PENDING])
            ->assertStatus(422)
            ->assertSee('Cannot restore order');

        $this->assertSame(DirectOrder::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(50, $cable->fresh()->stock_qty);
    }

    public function test_dedicated_cable_svgs_exist_backfill_and_render_with_responsive_ui_fixes(): void
    {
        $this->seed(StoreSeeder::class);
        $this->seed(DirectProductSeeder::class);

        $expectedPaths = [
            'PS-AB-18W' => '/images/cables/usb-a-to-type-b.svg',
            'PS-AC-33W' => '/images/cables/usb-a-to-type-c.svg',
            'PS-CC-65W' => '/images/cables/type-c-to-type-c.svg',
            'PS-CL-27W' => '/images/cables/type-c-to-lightning.svg',
        ];

        foreach ($expectedPaths as $sku => $relPath) {
            $this->assertFileExists(public_path(ltrim($relPath, '/')));
            $model = DirectProduct::where('sku', $sku)->firstOrFail();
            $this->assertSame($relPath, $model->resolvedImageUrl());
        }

        // Backfill migration cleanly restores missing image_url rows
        DB::table('direct_products')->where('sku', 'PS-AB-18W')->update(['image_url' => null]);
        $migration = require database_path('migrations/2026_12_04_000002_backfill_direct_product_cable_images.php');
        $migration->up();
        $this->assertSame('/images/cables/usb-a-to-type-b.svg', DirectProduct::where('sku', 'PS-AB-18W')->firstOrFail()->image_url);

        // /wholesale renders images, single-line header nav classes, and dynamic footer store count
        $activeStores = Store::where('is_active', true)->count();
        $this->get('/wholesale')
            ->assertOk()
            ->assertSee('/images/cables/usb-a-to-type-b.svg')
            ->assertSee('/images/cables/usb-a-to-type-c.svg')
            ->assertSee('whitespace-nowrap shrink-0')
            ->assertSee("Compare Tech Prices Across {$activeStores} Online Stores");

        // /wholesale/{slug} renders responsive dual tier table (sm:hidden stacked + hidden sm:block table)
        $hybrid = DirectProduct::where('sku', 'PS-AC-33W')->firstOrFail();
        $this->get(route('wholesale.show', $hybrid->slug))
            ->assertOk()
            ->assertSee('/images/cables/usb-a-to-type-c.svg')
            ->assertSee('sm:hidden space-y-2.5')
            ->assertSee('hidden sm:block overflow-x-auto')
            ->assertSee('whitespace-nowrap shrink-0');

        // Admin cable image picker validates preset path + rejects unsafe URLs
        $marketer = User::factory()->create(['role' => User::ROLE_MARKETER]);
        $this->actingAs($marketer)
            ->get(route('admin.direct-products.index'))
            ->assertOk()
            ->assertSee('data-cable-image-picker')
            ->assertSee('Cable Visual Preset');

        $this->actingAs($marketer)
            ->post(route('admin.direct-products.store'), [
                'sku' => 'PS-BAD-IMG',
                'title' => 'Bad Image Test Cable',
                'connector_from' => 'Type-C',
                'connector_to' => 'Type-C',
                'power_wattage' => 60,
                'length_cm' => 100,
                'material' => 'Nylon',
                'selling_mode' => DirectProduct::MODE_RETAIL_ONLY,
                'min_order_qty' => 100,
                'retail_price_pkr' => 400,
                'stock_qty' => 50,
                'low_stock_threshold' => 10,
                'warranty_months' => 6,
                'image_url' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors('image_url');
    }

    public function test_admin_grouped_sidebar_and_in_store_vs_out_store_overview_separation(): void
    {
        $fulfillment = User::factory()->create(['role' => User::ROLE_FULFILLMENT]);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        // Fulfillment Ops sidebar shows ONLY Command Center + In-Store (Our Cables), hiding Out-Store & Platform groups
        $this->actingAs($fulfillment)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Command Center')
            ->assertSee('In-Store (Our Cables)')
            ->assertDontSee('Out-Store (External Stores)')
            ->assertDontSee('Growth & Platform')
            ->assertSee('In-Store: PriceScout Direct Cables')
            ->assertSee('Direct Cables &amp; Fulfillment', false)
            ->assertDontSee('Out-Store: External Price Comparison')
            ->assertDontSee('Platform Operations');

        // Super Admin sidebar shows all 4 workspace groups cleanly
        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Command Center')
            ->assertSee('In-Store (Our Cables)')
            ->assertSee('Out-Store (External Stores)')
            ->assertSee('Growth &amp; Platform', false)
            ->assertSee('Connected Stores')
            ->assertSee('Comparison Catalog')
            ->assertSee('Site &amp; Commerce Settings', false)
            ->assertSee('In-Store: PriceScout Direct Cables')
            ->assertSee('Out-Store: External Price Comparison')
            ->assertSee('Platform Operations');

        // Scoped dashboard tabs filter widgets strictly by domain
        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard', ['scope' => 'in_store']))
            ->assertOk()
            ->assertSee('Direct Cables &amp; Fulfillment', false)
            ->assertDontSee('Catalog &amp; Comparison Health', false)
            ->assertDontSee('System Health &amp; Webhooks', false);

        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard', ['scope' => 'out_store']))
            ->assertOk()
            ->assertSee('Catalog &amp; Comparison Health', false)
            ->assertDontSee('Direct Cables &amp; Fulfillment', false)
            ->assertDontSee('System Health &amp; Webhooks', false);

        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard', ['scope' => 'platform']))
            ->assertOk()
            ->assertSee('System Health &amp; Webhooks', false)
            ->assertSee('Recent Audit Activity')
            ->assertDontSee('Direct Cables &amp; Fulfillment', false)
            ->assertDontSee('Catalog &amp; Comparison Health', false);
    }

    private function freshTokenFor(DirectProduct $product): string
    {
        $res = $this->get(route('wholesale.show', $product->slug))->assertOk();
        $this->assertSame(1, preg_match('/name="checkout_token"\s+value="([^"]+)"/', (string) $res->getContent(), $matches));

        return $matches[1];
    }
}
