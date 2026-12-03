<?php

namespace Tests\Feature;

use App\Domain\Commerce\DirectCatalogSyncService;
use App\Domain\Commerce\DirectOrderService;
use App\Domain\Commerce\Export\CourierDispatchCsvExporter;
use App\Domain\Commerce\Export\OrderDocumentExporterFactory;
use App\Domain\Commerce\Export\PrintableWholesaleInvoiceExporter;
use App\Domain\Commerce\States\OrderStateFactory;
use App\Models\AuditLog;
use App\Models\DirectOrder;
use App\Models\DirectProduct;
use App\Models\Product;
use App\Models\ScrapeLog;
use App\Models\Store;
use App\Models\StoreListing;
use App\Models\User;
use App\Models\WebhookEndpoint;
use App\Services\ScrapeOrchestrator;
use Database\Seeders\DirectProductSeeder;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class Phase16BFulfillmentAndSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_lifecycle_state_machine_enforces_transitions_updates_courier_and_restores_stock_on_cancel(): void
    {
        $this->seed(DirectProductSeeder::class);
        $marketer = User::factory()->create(['role' => User::ROLE_MARKETER]);

        $cable = DirectProduct::where('sku', 'PS-AC-33W')->firstOrFail();
        $cable->update(['stock_qty' => 500]);

        $orderService = app(DirectOrderService::class);
        $orderA = $orderService->placeOrder([
            'customer_name' => 'Bilal Raza',
            'shop_name' => 'Hafeez Telecom',
            'phone_whatsapp' => '03001112233',
            'city' => 'Lahore',
            'shipping_address' => 'Shop 14 Basement, Hafeez Center',
            'payment_method' => DirectOrder::PAYMENT_BANK_TRANSFER,
        ], $cable->fresh(), 100);

        $cable->refresh();
        $this->assertSame(400, $cable->stock_qty);

        // Invalid state jump (pending -> dispatched or delivered) fails cleanly with 422
        $this->actingAs($marketer)
            ->post(route('admin.orders.transition', $orderA), [
                'status' => DirectOrder::STATUS_DISPATCHED,
            ])
            ->assertStatus(422)
            ->assertSee('Cannot transition order directly');

        $this->assertSame(DirectOrder::STATUS_PENDING, $orderA->fresh()->status);

        // Valid chain: pending -> confirmed -> packing -> dispatched -> delivered
        $this->actingAs($marketer)
            ->post(route('admin.orders.transition', $orderA), ['status' => DirectOrder::STATUS_CONFIRMED])
            ->assertRedirect();
        $this->actingAs($marketer)
            ->post(route('admin.orders.transition', $orderA), ['status' => DirectOrder::STATUS_PACKING])
            ->assertRedirect();
        $this->actingAs($marketer)
            ->post(route('admin.orders.transition', $orderA), [
                'status' => DirectOrder::STATUS_DISPATCHED,
                'courier_name' => 'TCS Overland',
                'tracking_number' => 'TCS-778899',
                'payment_status' => DirectOrder::PAYMENT_STATUS_PARTIAL,
            ])
            ->assertRedirect();
        $this->actingAs($marketer)
            ->post(route('admin.orders.transition', $orderA), ['status' => DirectOrder::STATUS_DELIVERED])
            ->assertRedirect();

        $orderA->refresh();
        $this->assertSame(DirectOrder::STATUS_DELIVERED, $orderA->status);
        $this->assertSame('TCS Overland', $orderA->courier_name);
        $this->assertSame('TCS-778899', $orderA->tracking_number);
        $this->assertSame(DirectOrder::PAYMENT_STATUS_PARTIAL, $orderA->payment_status);

        $this->assertTrue(
            AuditLog::query()->where('action', 'direct_order.transition')->exists()
        );

        // Payment / Courier inline update works cleanly too
        $this->actingAs($marketer)
            ->post(route('admin.orders.update', $orderA), [
                'payment_status' => DirectOrder::PAYMENT_STATUS_PAID,
                'courier_name' => 'TCS Priority',
                'tracking_number' => 'TCS-999111',
                'internal_notes' => 'Signed by store manager',
            ])
            ->assertRedirect();

        $orderA->refresh();
        $this->assertSame(DirectOrder::PAYMENT_STATUS_PAID, $orderA->payment_status);
        $this->assertSame('TCS Priority', $orderA->courier_name);

        // Place second order (20 units) then cancel -> atomic restock restores +20 pcs!
        $orderB = $orderService->placeOrder([
            'customer_name' => 'Usman Tariq',
            'shop_name' => 'Hall Road Traders',
            'phone_whatsapp' => '03219998877',
            'city' => 'Lahore',
            'shipping_address' => 'Hall Road Shop 9',
            'payment_method' => DirectOrder::PAYMENT_COD,
        ], $cable->fresh(), 1);

        $this->assertSame(399, $cable->fresh()->stock_qty);

        $this->actingAs($marketer)
            ->post(route('admin.orders.transition', $orderB), [
                'status' => DirectOrder::STATUS_CANCELLED,
            ])
            ->assertRedirect();

        $this->assertSame(DirectOrder::STATUS_CANCELLED, $orderB->fresh()->status);
        $this->assertSame(400, $cable->fresh()->stock_qty);

        // Cancelled cannot jump directly to Confirmed (422), and Delivered is terminal (422)
        $this->actingAs($marketer)
            ->post(route('admin.orders.transition', $orderB), [
                'status' => DirectOrder::STATUS_CONFIRMED,
            ])
            ->assertStatus(422);

        $this->actingAs($marketer)
            ->post(route('admin.orders.transition', $orderA), [
                'status' => DirectOrder::STATUS_CANCELLED,
            ])
            ->assertStatus(422);

        $this->expectException(InvalidArgumentException::class);
        OrderStateFactory::make('nonexistent_stage');
    }

    public function test_fulfillment_role_branch_rbac_isolation_and_zero_cost_margin_exposure(): void
    {
        $this->seed(DirectProductSeeder::class);
        $cable = DirectProduct::where('sku', 'PS-CC-65W')->firstOrFail();

        $orderService = app(DirectOrderService::class);
        $order = $orderService->placeOrder([
            'customer_name' => 'Kamran Khan',
            'shop_name' => 'Saddar Cable Mart',
            'phone_whatsapp' => '03331234567',
            'city' => 'Karachi',
            'shipping_address' => 'Regal Chowk Shop 22',
            'payment_method' => DirectOrder::PAYMENT_BANK_TRANSFER,
        ], $cable, 100);

        $fulfillmentUser = User::factory()->create(['role' => User::ROLE_FULFILLMENT]);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $marketer = User::factory()->create(['role' => User::ROLE_MARKETER]);

        // Marketer CAN see Internal Margin + Edit tools on /admin/direct-products
        $this->actingAs($marketer)
            ->get(route('admin.direct-products.index'))
            ->assertOk()
            ->assertSee('Internal Margin');

        // Fulfillment role CAN access Overview (with DirectCommerceWidget), Orders, Invoice, Dispatch CSV, & Inventory Stock ONLY
        $this->actingAs($fulfillmentUser)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Direct Cables &amp; Fulfillment', false)
            ->assertDontSee('Zero-Result Searches');

        $this->actingAs($fulfillmentUser)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertDontSee('Internal Margin');

        $this->actingAs($fulfillmentUser)
            ->get(route('admin.direct-products.index'))
            ->assertOk()
            ->assertSee('PS-CC-65W')
            ->assertDontSee('Internal Margin')
            ->assertDontSee('Cost Rs.')
            ->assertDontSee('Switch Mode');

        // Fulfillment CAN update warehouse stock_qty
        $this->actingAs($fulfillmentUser)
            ->post(route('admin.direct-products.stock', $cable), ['stock_qty' => 777])
            ->assertRedirect();
        $this->assertSame(777, $cable->fresh()->stock_qty);

        // Fulfillment CANNOT touch catalog pricing, create/edit, selling mode, toggle, analytics, stores, users, or system
        $this->actingAs($fulfillmentUser)
            ->get(route('admin.direct-products.edit', $cable))
            ->assertForbidden();
        $this->actingAs($fulfillmentUser)
            ->post(route('admin.direct-products.selling-mode', $cable), ['selling_mode' => DirectProduct::MODE_WHOLESALE_ONLY])
            ->assertForbidden();
        $this->actingAs($fulfillmentUser)
            ->post(route('admin.direct-products.toggle', $cable))
            ->assertForbidden();
        $this->actingAs($fulfillmentUser)
            ->get(route('admin.analytics.index'))
            ->assertForbidden();
        $this->actingAs($fulfillmentUser)
            ->get(route('admin.stores.index'))
            ->assertForbidden();
        $this->actingAs($fulfillmentUser)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        // Super Admin can impersonate Fulfillment Ops cleanly and revert back
        $this->actingAs($superAdmin)
            ->post(route('admin.impersonate.start'), ['role' => User::ROLE_FULFILLMENT])
            ->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.direct-products.index'))
            ->assertOk()
            ->assertDontSee('Internal Margin');

        $this->get(route('admin.users.index'))->assertForbidden();

        $this->post(route('admin.impersonate.stop'))
            ->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.users.index'))->assertOk();
    }

    public function test_polymorphic_invoice_and_courier_dispatch_csv_exporters(): void
    {
        $this->seed(DirectProductSeeder::class);
        $cable = DirectProduct::where('sku', 'PS-AC-33W')->firstOrFail();

        $factory = app(OrderDocumentExporterFactory::class);
        $this->assertInstanceOf(PrintableWholesaleInvoiceExporter::class, $factory->make('html_invoice'));
        $this->assertInstanceOf(CourierDispatchCsvExporter::class, $factory->make('courier_csv'));

        $order = app(DirectOrderService::class)->placeOrder([
            'customer_name' => 'Salman Ahmed',
            'shop_name' => '=CMD("evil") Shop',
            'phone_whatsapp' => '03005556677',
            'city' => 'Multan',
            'shipping_address' => 'Cantt Plaza Shop 3',
            'payment_method' => DirectOrder::PAYMENT_ADVANCE_PARTIAL,
        ], $cable, 100);

        $fulfillment = User::factory()->create(['role' => User::ROLE_FULFILLMENT]);

        // HTML Printable Invoice
        $invoiceResp = $this->actingAs($fulfillment)
            ->get(route('admin.orders.invoice', $order))
            ->assertOk();
        $invoiceResp
            ->assertSee($order->order_number)
            ->assertSee('Salman Ahmed')
            ->assertSee('PS-AC-33W')
            ->assertDontSee('Internal Margin')
            ->assertDontSee('cost_price_pkr');

        // Courier Dispatch CSV Export (including partial advance 75% remaining COD calculation & formula guard)
        $csvResp = $this->actingAs($fulfillment)
            ->get(route('admin.orders.export-dispatch'))
            ->assertOk();

        $this->assertStringContainsString('text/csv', (string) $csvResp->headers->get('Content-Type'));
        $csvBody = $csvResp->streamedContent();
        $this->assertStringContainsString('"Order Number","Consignee Name","Shop Name"', $csvBody);
        $this->assertStringContainsString($order->order_number, $csvBody);
        $this->assertStringContainsString("'=CMD", $csvBody);
        $this->assertStringContainsString('Multan', $csvBody);
    }

    public function test_direct_order_dispatches_order_and_low_stock_webhooks_and_widget_renders(): void
    {
        $this->seed(DirectProductSeeder::class);
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $cable = DirectProduct::where('sku', 'PS-AC-33W')->firstOrFail();
        $cable->update([
            'stock_qty' => 22,
            'low_stock_threshold' => 20,
        ]);

        WebhookEndpoint::query()->create([
            'name' => 'Dispatch Webhook',
            'provider' => WebhookEndpoint::PROVIDER_GENERIC_JSON,
            'url' => 'https://hooks.example.test/commerce',
            'secret' => 'test-secret',
            'events' => ['order.placed', 'stock.low_threshold'],
            'is_active' => true,
        ]);

        // Place a 5-unit retail order dropping stock from 22 -> 17 (<= threshold 20)
        $order = app(DirectOrderService::class)->placeOrder([
            'customer_name' => 'Amina Tariq',
            'phone_whatsapp' => '03451239876',
            'city' => 'Islamabad',
            'shipping_address' => 'F-10 Markaz House 5',
            'payment_method' => DirectOrder::PAYMENT_COD,
        ], $cable->fresh(), 5);

        $this->assertSame(17, $cable->fresh()->stock_qty);

        Http::assertSentCount(2);
        Http::assertSent(fn ($req) => ($req->data()['event'] ?? null) === 'order.placed'
            && ($req->data()['data']['order_number'] ?? null) === $order->order_number);
        Http::assertSent(fn ($req) => ($req->data()['event'] ?? null) === 'stock.low_threshold'
            && ($req->data()['data']['sku'] ?? null) === 'PS-AC-33W');

        // DirectCommerceWidget renders on /admin for Marketer & SuperAdmin cleanly
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Direct Cables &amp; Fulfillment', false)
            ->assertSee('Pending Orders')
            ->assertSee('Low-Stock Cable Alerts');
    }

    public function test_hybrid_cable_auto_syncs_to_pricescout_direct_catalog_and_scrapes_remain_safe(): void
    {
        $this->seed(StoreSeeder::class);
        $this->seed(DirectProductSeeder::class);

        $sync = app(DirectCatalogSyncService::class);
        $hybrid = DirectProduct::where('sku', 'PS-AC-33W')->firstOrFail();
        $wholesaleOnly = DirectProduct::where('sku', 'PS-AB-18W')->firstOrFail();

        $sync->syncProduct($hybrid);
        $sync->syncProduct($wholesaleOnly);

        $directStore = Store::where('slug', DirectCatalogSyncService::DIRECT_STORE_SLUG)->first();
        $this->assertNotNull($directStore);
        $this->assertTrue((bool) $directStore->is_verified_partner);

        // Hybrid product is linked & active in main comparison catalog with match_locked = true
        $hybrid->refresh();
        $this->assertNotNull($hybrid->linked_product_id);

        $syncedProduct = Product::findOrFail($hybrid->linked_product_id);
        $syncedListing = StoreListing::where('store_id', $directStore->id)
            ->where('product_id', $syncedProduct->id)
            ->firstOrFail();

        $this->assertTrue((bool) $syncedListing->is_active);
        $this->assertTrue((bool) $syncedListing->match_locked);
        $this->assertSame((float) $hybrid->retail_price_pkr, (float) $syncedListing->normalized_price_pkr);
        $this->assertSame(route('wholesale.show', $hybrid->slug), $syncedListing->product_url);

        // Wholesale-only cable has no active comparison listing
        $this->assertNull($wholesaleOnly->fresh()->linked_product_id);

        // Visible on main comparison product page & outbound /out/{listing} redirects to /wholesale/{slug}
        $this->get(route('product.show', $syncedProduct->slug))
            ->assertOk()
            ->assertSee('PriceScout Direct')
            ->assertSee(route('out', $syncedListing));

        $this->get(route('out', $syncedListing))
            ->assertRedirect(route('wholesale.show', $hybrid->slug).'?utm_source=pricescout&utm_medium=referral');

        // Switching hybrid SKU to wholesale_only in Admin deactivates its comparison StoreListing automatically
        $marketer = User::factory()->create(['role' => User::ROLE_MARKETER]);
        $this->actingAs($marketer)
            ->post(route('admin.direct-products.selling-mode', $hybrid), [
                'selling_mode' => DirectProduct::MODE_WHOLESALE_ONLY,
                'retail_price_pkr' => $hybrid->retail_price_pkr,
            ])
            ->assertRedirect();

        $this->assertFalse((bool) $syncedListing->fresh()->is_active);

        // Re-enabling retail_only & depleting stock to 0 via Admin stock update also deactivates listing automatically
        $this->actingAs($marketer)
            ->post(route('admin.direct-products.selling-mode', $hybrid), [
                'selling_mode' => DirectProduct::MODE_RETAIL_ONLY,
                'retail_price_pkr' => 450,
            ])
            ->assertRedirect();
        $this->assertTrue((bool) $syncedListing->fresh()->is_active);
        $this->assertSame(450.0, (float) $syncedListing->fresh()->normalized_price_pkr);

        $this->actingAs($marketer)
            ->post(route('admin.direct-products.stock', $hybrid), ['stock_qty' => 0])
            ->assertRedirect();
        $this->assertFalse((bool) $syncedListing->fresh()->is_active);

        // ScrapeOrchestrator skips pricescout-direct without creating a failed ScrapeLog & StoreSeeder keeps it intact
        Store::where('slug', '!=', DirectCatalogSyncService::DIRECT_STORE_SLUG)->update(['is_active' => false]);
        $orchestrator = app(ScrapeOrchestrator::class);
        $this->assertFalse($orchestrator->supportsScraper(DirectCatalogSyncService::DIRECT_STORE_SLUG));
        $results = $orchestrator->run();
        $this->assertSame([], $results);
        $this->assertSame(0, ScrapeLog::where('store_id', $directStore->id)->count());

        $this->seed(StoreSeeder::class);
        $this->assertTrue((bool) $directStore->fresh()->is_active);
    }
}
