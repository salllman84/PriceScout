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
        Schema::table('store_listings', function (Blueprint $table) {
            $table->boolean('match_locked')->default(false)->after('is_active');
            $table->index('match_locked', 'idx_listings_match_locked');
        });

        Schema::create('product_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('old_slug', 255)->unique();
            $table->foreignId('target_product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index('target_product_id', 'idx_product_redirects_target');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_redirects');

        Schema::table('store_listings', function (Blueprint $table) {
            $table->dropIndex('idx_listings_match_locked');
            $table->dropColumn('match_locked');
        });
    }
};
