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
            $table->string('slug', 255)->nullable()->after('id');
            $table->string('variant_key', 100)->nullable()->after('model_number');
            $table->string('pta_status', 30)->nullable()->after('variant_key');
            $table->string('department', 50)->nullable()->after('category');

            $table->unique('slug', 'uniq_products_slug');
            $table->index('variant_key', 'idx_products_variant');
            $table->index('pta_status', 'idx_products_pta');
            $table->index('department', 'idx_products_department');
        });

        Schema::table('store_listings', function (Blueprint $table) {
            $table->string('department', 50)->nullable()->after('category');
            $table->string('variant_key', 100)->nullable()->after('department');
            $table->string('pta_status', 30)->nullable()->after('variant_key');

            $table->index('department', 'idx_listings_department');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_listings', function (Blueprint $table) {
            $table->dropIndex('idx_listings_department');
            $table->dropColumn(['department', 'variant_key', 'pta_status']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique('uniq_products_slug');
            $table->dropIndex('idx_products_variant');
            $table->dropIndex('idx_products_pta');
            $table->dropIndex('idx_products_department');
            $table->dropColumn(['slug', 'variant_key', 'pta_status', 'department']);
        });
    }
};
