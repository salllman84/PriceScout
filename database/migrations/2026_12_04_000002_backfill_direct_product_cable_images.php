<?php

use App\Models\DirectProduct;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Backfill dedicated SVG cable graphics on existing direct_products with empty image_url.
     */
    public function up(): void
    {
        $products = DB::table('direct_products')
            ->select(['id', 'connector_from', 'connector_to', 'image_url', 'linked_product_id'])
            ->get();

        foreach ($products as $row) {
            if (is_string($row->image_url) && trim($row->image_url) !== '') {
                continue;
            }

            $resolved = DirectProduct::presetImageForPair($row->connector_from, $row->connector_to);

            DB::table('direct_products')
                ->where('id', $row->id)
                ->update(['image_url' => $resolved]);

            if ($row->linked_product_id !== null) {
                DB::table('products')
                    ->where('id', $row->linked_product_id)
                    ->where(function ($q): void {
                        $q->whereNull('image_url')->orWhere('image_url', '');
                    })
                    ->update(['image_url' => $resolved]);

                DB::table('store_listings')
                    ->where('product_id', $row->linked_product_id)
                    ->where(function ($q): void {
                        $q->whereNull('image_url')->orWhere('image_url', '');
                    })
                    ->update(['image_url' => $resolved]);
            }
        }
    }

    public function down(): void
    {
        // Idempotent data backfill only.
    }
};
