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
        Schema::create('price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_listing_id')->constrained('store_listings')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->unsignedBigInteger('price_pkr');
            $table->boolean('in_stock')->default(true);
            $table->timestamp('recorded_at');

            $table->index(['product_id', 'recorded_at'], 'idx_price_histories_product_date');
            $table->index(['store_listing_id', 'recorded_at'], 'idx_price_histories_listing_date');
        });

        // Chunked SQL INSERT INTO ... SELECT ... backfill so existing active listings start with a baseline point.
        $maxId = (int) DB::table('store_listings')->max('id');
        if ($maxId > 0) {
            $castType = DB::getDriverName() === 'sqlite' ? 'INTEGER' : 'UNSIGNED';
            $chunkSize = 2000;

            for ($start = 1; $start <= $maxId; $start += $chunkSize) {
                $end = $start + $chunkSize - 1;
                DB::statement(
                    "INSERT INTO price_histories (store_listing_id, product_id, price_pkr, in_stock, recorded_at)
                     SELECT id, product_id, CAST(ROUND(normalized_price_pkr, 0) AS {$castType}), is_active, COALESCE(last_scraped_at, updated_at, CURRENT_TIMESTAMP)
                     FROM store_listings
                     WHERE id BETWEEN ? AND ? AND is_active = 1 AND normalized_price_pkr > 0",
                    [$start, $end]
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('price_histories');
    }
};
