<?php

namespace Tests\Feature;

use App\Domain\Commerce\DirectOrderService;
use App\Domain\Commerce\Exceptions\InsufficientStockException;
use App\Domain\Commerce\Exceptions\InvalidPaymentMethodException;
use App\Models\AuditLog;
use App\Models\DirectOrder;
use App\Models\DirectProduct;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DirectProductSeeder;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase16ADirectCommerceTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_catalog_filtering_and_cost_price_never_exposed_publicly(): void
    {
        $this->seed(DirectProductSeeder::class);
        $this->seed(DirectProductSeeder::class); // idempotent

        $this->assertSame(4, DirectProduct::count());

        $hybridCable = DirectProduct::where('sku', 'PS-AC-33W')->firstOrFail();

        // /wholesale displays catalog and excludes internal manufacturing cost_price_pkr
        $this->get('/wholesale')
            ->assertOk()
            ->assertSee('PS-AB-18W')
            ->assertSee('PS-AC-33W')
            ->assertSee('PS-CC-65W')
            ->assertSee('PS-CL-27W')
            ->assertDontSee('135'); // cost_price_pkr must never render publicly

        // Filter by connector pair & wattage
        $this->get('/wholesale?connector=Type-C->Lightning')
            ->assertOk()
            ->assertSee('PS-CL-27W')
            ->assertDontSee('PS-AB-18W');

        $this->get('/wholesale?wattage=65')
            ->assertOk()
            ->assertSee('PS-CC-65W')
            ->assertDontSee('PS-AB-18W');

        $this->get('/wholesale?mode=retail')
            ->assertOk()
            ->assertSee('PS-AC-33W')
            ->assertSee('PS-CC-65W')
            ->assertDontSee('PS-AB-18W');

        // Product page omits cost_price_pkr from both HTML and inline JSON config
        $productPage = $this->get('/wholesale/'.$hybridCable->slug)->assertOk();
        $productPage->assertDontSee('cost_price_pkr');

        // /sitemaps/pages.xml includes /wholesale & active SKUs
        $this->get('/sitemaps/pages.xml')
            ->assertOk()
            ->assertSee('/wholesale')
            ->assertSee('/wholesale/'.$hybridCable->slug);
    }

    public function test_transactional_checkout_stock_deduction_payment_rules_and_tracking(): void
    {
        $this->seed(DirectProductSeeder::class);
        $wholesaleCable = DirectProduct::where('sku', 'PS-AB-18W')->firstOrFail();
        $hybridCable = DirectProduct::where('sku', 'PS-CC-65W')->firstOrFail();

        // Wholesale bulk order rejects COD cleanly
        $this->post('/wholesale/'.$wholesaleCable->slug.'/order', [
            'customer_name' => 'Imran Traders',
            'shop_name' => 'Mobile Mall Lahore',
            'phone_whatsapp' => '+92 300-1234567',
            'city' => 'Lahore',
            'shipping_address' => 'Hall Road Shop 14',
            'payment_method' => DirectOrder::PAYMENT_COD,
            'quantity' => 100,
        ])->assertSessionHasErrors('payment_method');

        $this->assertSame(2400, $wholesaleCable->fresh()->stock_qty);

        // Valid Wholesale bulk order via Bank Transfer decrements stock atomically
        $response = $this->post('/wholesale/'.$wholesaleCable->slug.'/order', [
            'customer_name' => 'Imran Traders',
            'shop_name' => 'Mobile Mall Lahore',
            'phone_whatsapp' => '+92 300 1234567',
            'city' => 'Lahore',
            'shipping_address' => 'Hall Road Shop 14',
            'payment_method' => DirectOrder::PAYMENT_BANK_TRANSFER,
            'quantity' => 200,
        ]);

        $order = DirectOrder::firstOrFail();
        $response->assertRedirect();
        $this->followRedirects($response)
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Rs. 29,600')
            ->assertSee('Bank Transfer');

        $this->assertSame(2200, $wholesaleCable->fresh()->stock_qty);
        $this->assertSame('wholesale', $order->order_type);

        // Retail single unit on hybrid SKU allows COD & decrements 1 pc
        $this->post('/wholesale/'.$hybridCable->slug.'/order', [
            'customer_name' => 'Sana Tariq',
            'phone_whatsapp' => '0321-7654321',
            'city' => 'Karachi',
            'shipping_address' => 'Clifton Block 5',
            'payment_method' => DirectOrder::PAYMENT_COD,
            'quantity' => 2,
        ])->assertRedirect();

        $this->assertSame(1798, $hybridCable->fresh()->stock_qty);
        $this->assertSame('retail', DirectOrder::orderByDesc('id')->firstOrFail()->order_type);

        // Sample pack allows COD even on wholesale_only SKU
        $this->post('/wholesale/'.$wholesaleCable->slug.'/order', [
            'customer_name' => 'Test Shopkeeper',
            'phone_whatsapp' => '03331112233',
            'city' => 'Multan',
            'shipping_address' => 'Cantt Market',
            'payment_method' => DirectOrder::PAYMENT_COD,
            'is_sample_pack' => '1',
        ])->assertRedirect();

        $this->assertSame(2195, $wholesaleCable->fresh()->stock_qty);

        // Zero-login /track-order normalizes local 0300 vs +92 300 digits
        $this->post('/track-order', [
            'order_number' => $order->order_number,
            'phone_whatsapp' => '03001234567',
        ])
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Pending Confirmation');

        // Wrong phone returns friendly not-found without crashing
        $this->post('/track-order', [
            'order_number' => $order->order_number,
            'phone_whatsapp' => '03999999999',
        ])
            ->assertOk()
            ->assertSee('No matching order was found');

        // Insufficient stock fails safely without negative inventory
        $this->expectException(InsufficientStockException::class);
        try {
            app(DirectOrderService::class)->placeOrder([
                'customer_name' => 'Too Much',
                'phone_whatsapp' => '03001234567',
                'city' => 'Lahore',
                'shipping_address' => 'Address',
                'payment_method' => DirectOrder::PAYMENT_BANK_TRANSFER,
            ], $wholesaleCable->fresh(), 99999);
        } finally {
            $this->assertSame(2195, $wholesaleCable->fresh()->stock_qty);
        }
    }

    public function test_admin_direct_products_crud_selling_mode_toggle_rbac_and_audit(): void
    {
        $this->seed(StoreSeeder::class);
        $this->seed(DirectProductSeeder::class);

        $store = Store::firstOrFail();
        $merchant = User::create([
            'name' => 'Merchant Blocked',
            'email' => 'merchant-cables@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MERCHANT,
            'store_id' => $store->id,
            'is_active' => true,
        ]);
        $editor = User::create([
            'name' => 'Editor Blocked',
            'email' => 'editor-cables@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_EDITOR,
            'is_active' => true,
        ]);
        $marketer = User::create([
            'name' => 'Marketer Commerce',
            'email' => 'marketer-cables@pricescout.pk',
            'password' => 'password123',
            'role' => User::ROLE_MARKETER,
            'is_active' => true,
        ]);

        $this->actingAs($merchant)->get('/admin/direct-products')->assertStatus(403);
        $this->actingAs($editor)->get('/admin/direct-products')->assertStatus(403);
        $this->actingAs($marketer)->get('/admin/direct-products')->assertOk()->assertSee('Internal Margin:');

        // Marketer creates a 100W E-Marker cable SKU with dynamic tiers
        $this->actingAs($marketer)
            ->post('/admin/direct-products', [
                'sku' => 'PS-CC-100W',
                'title' => 'Type-C to Type-C 100W E-Marker Laptop Cable (1.5m)',
                'connector_from' => 'Type-C',
                'connector_to' => 'Type-C',
                'power_wattage' => 100,
                'length_cm' => 150,
                'material' => 'Aramid Nylon',
                'warranty_months' => 12,
                'selling_mode' => DirectProduct::MODE_WHOLESALE_ONLY,
                'min_order_qty' => 100,
                'cost_price_pkr' => 300,
                'stock_qty' => 600,
                'low_stock_threshold' => 100,
                'allow_sample_pack' => '1',
                'sample_pack_qty' => 5,
                'sample_pack_price_pkr' => 2800,
                'tiers' => [
                    ['min_qty' => 100, 'max_qty' => 199, 'unit_price_pkr' => 480, 'pack_label' => 'Box (100 pcs)'],
                    ['min_qty' => 500, 'max_qty' => null, 'unit_price_pkr' => 410, 'pack_label' => 'Master Carton (500 pcs)'],
                ],
            ])
            ->assertRedirect('/admin/direct-products');

        $created = DirectProduct::where('sku', 'PS-CC-100W')->firstOrFail();
        $this->assertSame(2, $created->orderedTiers()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'direct_product.created', 'auditable_id' => $created->id]);

        // 1-click selling mode switch enables hybrid single-unit retail immediately
        $this->actingAs($marketer)
            ->post("/admin/direct-products/{$created->id}/selling-mode", [
                'selling_mode' => DirectProduct::MODE_HYBRID,
                'retail_price_pkr' => 950,
            ])
            ->assertRedirect();

        $created->refresh();
        $this->assertSame(DirectProduct::MODE_HYBRID, $created->selling_mode);
        $this->assertSame(950, $created->retail_price_pkr);
        $this->assertDatabaseHas('audit_logs', ['action' => 'direct_product.selling_mode_updated', 'auditable_id' => $created->id]);

        // Service enforces payment method validation directly too
        $this->expectException(InvalidPaymentMethodException::class);
        app(DirectOrderService::class)->placeOrder([
            'customer_name' => 'Buyer',
            'phone_whatsapp' => '03001112233',
            'city' => 'Lahore',
            'shipping_address' => 'Street 1',
            'payment_method' => 'cod',
        ], $created, 100);
    }
}
