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
            $table->timestamp('sponsored_starts_at')->nullable()->after('is_featured');
            $table->timestamp('sponsored_ends_at')->nullable()->after('sponsored_starts_at');
            $table->unsignedTinyInteger('sponsored_priority')->default(0)->after('sponsored_ends_at');

            $table->index(
                ['is_featured', 'sponsored_starts_at', 'sponsored_ends_at'],
                'idx_products_sponsored_window'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_sponsored_window');
            $table->dropColumn(['sponsored_starts_at', 'sponsored_ends_at', 'sponsored_priority']);
        });
    }
};
