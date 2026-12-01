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
            $table->string('category', 50)->nullable()->after('model_number');
            $table->index('category', 'idx_products_category');
        });

        Schema::table('store_listings', function (Blueprint $table) {
            $table->string('category', 50)->nullable()->after('raw_title');
            $table->index('category', 'idx_listings_category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_listings', function (Blueprint $table) {
            $table->dropIndex('idx_listings_category');
            $table->dropColumn('category');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_category');
            $table->dropColumn('category');
        });
    }
};
