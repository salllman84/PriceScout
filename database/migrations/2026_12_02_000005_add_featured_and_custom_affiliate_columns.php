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
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('department');
            $table->index('is_featured', 'idx_products_is_featured');
        });

        Schema::table('store_listings', function (Blueprint $table) {
            $table->string('custom_affiliate_url', 1000)->nullable()->after('product_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_listings', function (Blueprint $table) {
            $table->dropColumn('custom_affiliate_url');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_is_featured');
            $table->dropColumn('is_featured');
        });
    }
};
