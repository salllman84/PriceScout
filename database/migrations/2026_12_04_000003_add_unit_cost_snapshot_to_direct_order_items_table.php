<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('direct_order_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('unit_cost_snapshot_pkr')
                ->nullable()
                ->after('unit_price_pkr');
        });

        $costs = DB::table('direct_products')
            ->whereNotNull('cost_price_pkr')
            ->pluck('cost_price_pkr', 'id');

        foreach ($costs as $productId => $costPkr) {
            DB::table('direct_order_items')
                ->where('direct_product_id', $productId)
                ->whereNull('unit_cost_snapshot_pkr')
                ->update(['unit_cost_snapshot_pkr' => (int) $costPkr]);
        }
    }

    public function down(): void
    {
        Schema::table('direct_order_items', function (Blueprint $table): void {
            $table->dropColumn('unit_cost_snapshot_pkr');
        });
    }
};
