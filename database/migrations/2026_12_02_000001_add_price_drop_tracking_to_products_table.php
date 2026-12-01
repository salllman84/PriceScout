<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('current_min_price_pkr', 12, 2)->nullable()->after('image_url');
            $table->decimal('previous_min_price_pkr', 12, 2)->nullable()->after('current_min_price_pkr');
            $table->timestamp('price_dropped_at')->nullable()->after('previous_min_price_pkr');

            $table->index('price_dropped_at', 'idx_products_price_dropped_at');
        });

        // Seed current_min_price_pkr baseline from existing active offers so the next scrape can detect drops.
        DB::statement(
            'UPDATE products SET current_min_price_pkr = (
                SELECT MIN(sl.normalized_price_pkr)
                FROM store_listings sl
                INNER JOIN stores st ON st.id = sl.store_id
                WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1
            )'
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_price_dropped_at');
            $table->dropColumn(['current_min_price_pkr', 'previous_min_price_pkr', 'price_dropped_at']);
        });
    }
};
