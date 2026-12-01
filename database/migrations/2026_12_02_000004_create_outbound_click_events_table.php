<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('outbound_click_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_listing_id')->constrained('store_listings')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->timestamp('clicked_at')->useCurrent();

            $table->index('clicked_at', 'idx_click_events_clicked_at');
            $table->index(['store_id', 'clicked_at'], 'idx_click_events_store_date');
            $table->index(['product_id', 'clicked_at'], 'idx_click_events_product_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outbound_click_events');
    }
};
