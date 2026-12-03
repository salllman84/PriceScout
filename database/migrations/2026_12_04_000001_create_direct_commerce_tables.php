<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('direct_products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 64)->unique();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->string('connector_from', 32);
            $table->string('connector_to', 32);
            $table->unsignedSmallInteger('power_wattage')->index('idx_direct_products_wattage');
            $table->unsignedSmallInteger('length_cm')->default(100);
            $table->string('material', 100)->default('Braided Nylon');
            $table->string('supported_protocols', 255)->nullable();
            $table->string('image_url', 1000)->nullable();
            $table->text('description')->nullable();
            $table->string('selling_mode', 32)->default('wholesale_only')->index('idx_direct_products_mode');
            $table->unsignedInteger('min_order_qty')->default(100);
            $table->unsignedBigInteger('retail_price_pkr')->nullable();
            $table->unsignedBigInteger('cost_price_pkr')->nullable();
            $table->unsignedInteger('stock_qty')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(50);
            $table->unsignedTinyInteger('warranty_months')->default(6);
            $table->boolean('allow_sample_pack')->default(true);
            $table->unsignedSmallInteger('sample_pack_qty')->default(5);
            $table->unsignedBigInteger('sample_pack_price_pkr')->nullable();
            $table->boolean('is_active')->default(true)->index('idx_direct_products_active');
            $table->foreignId('linked_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->timestamps();

            $table->index(['connector_from', 'connector_to'], 'idx_direct_products_connectors');
        });

        Schema::create('direct_price_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('direct_product_id')->constrained('direct_products')->cascadeOnDelete();
            $table->unsignedInteger('min_qty');
            $table->unsignedInteger('max_qty')->nullable();
            $table->unsignedBigInteger('unit_price_pkr');
            $table->string('pack_label', 120)->nullable();
            $table->timestamps();

            $table->unique(['direct_product_id', 'min_qty'], 'uniq_direct_tier_min_qty');
        });

        Schema::create('direct_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 32)->unique();
            $table->string('order_type', 32)->index('idx_direct_orders_type');
            $table->string('customer_name', 160);
            $table->string('shop_name', 160)->nullable();
            $table->string('phone_whatsapp', 40)->index('idx_direct_orders_phone');
            $table->string('city', 80);
            $table->text('shipping_address');
            $table->unsignedBigInteger('subtotal_pkr');
            $table->unsignedBigInteger('shipping_fee_pkr')->default(0);
            $table->unsignedBigInteger('total_pkr');
            $table->string('payment_method', 32);
            $table->string('payment_status', 32)->default('unpaid');
            $table->string('status', 32)->default('pending')->index('idx_direct_orders_status');
            $table->string('tracking_number', 100)->nullable();
            $table->string('courier_name', 100)->nullable();
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('direct_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('direct_order_id')->constrained('direct_orders')->cascadeOnDelete();
            $table->foreignId('direct_product_id')->nullable()->constrained('direct_products')->nullOnDelete();
            $table->string('product_title_snapshot', 255);
            $table->string('sku_snapshot', 64);
            $table->unsignedInteger('quantity');
            $table->string('applied_tier_label', 120)->nullable();
            $table->unsignedBigInteger('unit_price_pkr');
            $table->unsignedBigInteger('line_total_pkr');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('direct_order_items');
        Schema::dropIfExists('direct_orders');
        Schema::dropIfExists('direct_price_tiers');
        Schema::dropIfExists('direct_products');
    }
};
