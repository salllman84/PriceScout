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
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('store_id')
                ->nullable()
                ->after('role')
                ->constrained('stores')
                ->nullOnDelete();

            $table->index('store_id', 'idx_users_store_id');
        });

        Schema::table('price_reports', function (Blueprint $table) {
            $table->text('merchant_response')->nullable()->after('details');
            $table->timestamp('merchant_responded_at')->nullable()->after('merchant_response');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('price_reports', function (Blueprint $table) {
            $table->dropColumn(['merchant_response', 'merchant_responded_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('store_id');
        });
    }
};
