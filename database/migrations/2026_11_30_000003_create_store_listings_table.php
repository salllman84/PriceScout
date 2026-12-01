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
        Schema::create('store_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('raw_title', 500);
            $table->decimal('original_price', 10, 2);
            $table->char('currency', 3);
            $table->decimal('normalized_price_pkr', 12, 2);
            $table->string('product_url', 1000);
            $table->string('image_url', 1000)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_scraped_at')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'normalized_price_pkr'], 'idx_listings_product_price');
            $table->index('store_id', 'idx_listings_store');
            $table->index('is_active', 'idx_listings_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_listings');
    }
};
