<?php

namespace App\Domain\Commerce;

use App\Models\DirectProduct;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreListing;
use App\Services\CatalogNavigationService;
use Illuminate\Support\Str;

/**
 * Synchronizes single-unit enabled (hybrid/retail_only) first-party DirectProducts into the main
 * PriceScout comparison catalog under the verified in-house store "PriceScout Direct",
 * and hides them automatically when switched to wholesale_only, paused, or out of stock.
 */
class DirectCatalogSyncService
{
    public const DIRECT_STORE_SLUG = 'pricescout-direct';

    public const DIRECT_DEPARTMENT = 'accessories';

    public const DIRECT_CATEGORY = 'cables-hubs';

    public function ensureDirectStore(): Store
    {
        return Store::query()->firstOrCreate(
            ['slug' => self::DIRECT_STORE_SLUG],
            [
                'name' => 'PriceScout Direct',
                'base_url' => url('/wholesale'),
                'currency' => 'PKR',
                'is_active' => true,
                'is_verified_partner' => true,
                'shipping_summary' => 'Direct from Manufacturer • Nationwide Delivery',
                'warranty_summary' => 'Official Direct Replacement Warranty',
            ]
        );
    }

    public function syncProduct(DirectProduct $directProduct): void
    {
        $directStore = $this->ensureDirectStore();
        $productUrl = route('wholesale.show', $directProduct->slug);

        $shouldBePublished = (bool) $directProduct->is_active
            && (int) $directProduct->stock_qty > 0
            && in_array($directProduct->selling_mode, [DirectProduct::MODE_HYBRID, DirectProduct::MODE_RETAIL_ONLY], true)
            && (int) ($directProduct->retail_price_pkr ?? 0) > 0;

        if (! $shouldBePublished) {
            StoreListing::query()
                ->where('store_id', $directStore->id)
                ->where(function ($q) use ($directProduct, $productUrl): void {
                    $q->where('product_url', $productUrl);
                    if ($directProduct->linked_product_id !== null) {
                        $q->orWhere('product_id', $directProduct->linked_product_id);
                    }
                })
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);

            if ($directProduct->linked_product_id !== null) {
                $this->refreshProductMinPrice((int) $directProduct->linked_product_id);
            }

            CatalogNavigationService::clearCache();

            return;
        }

        $retailPrice = (float) $directProduct->retail_price_pkr;

        $linkedProduct = $directProduct->linked_product_id !== null
            ? Product::query()->find($directProduct->linked_product_id)
            : null;

        $resolvedImage = $directProduct->resolvedImageUrl();

        if ($linkedProduct === null) {
            $canonicalSlug = 'direct-'.Str::slug($directProduct->slug ?: $directProduct->sku);
            $linkedProduct = Product::query()->firstOrCreate(
                ['slug' => $canonicalSlug],
                [
                    'normalized_title' => mb_strtolower($directProduct->title, 'UTF-8'),
                    'brand' => 'PriceScout Direct',
                    'model_number' => $directProduct->sku,
                    'department' => self::DIRECT_DEPARTMENT,
                    'category' => self::DIRECT_CATEGORY,
                    'image_url' => $resolvedImage,
                    'current_min_price_pkr' => $retailPrice,
                ]
            );
        } else {
            $linkedProduct->update([
                'normalized_title' => mb_strtolower($directProduct->title, 'UTF-8'),
                'brand' => 'PriceScout Direct',
                'model_number' => $directProduct->sku,
                'department' => self::DIRECT_DEPARTMENT,
                'category' => self::DIRECT_CATEGORY,
                'image_url' => $resolvedImage,
            ]);
        }

        if ((int) $directProduct->linked_product_id !== (int) $linkedProduct->id) {
            DirectProduct::query()
                ->whereKey($directProduct->id)
                ->update(['linked_product_id' => $linkedProduct->id]);
            $directProduct->linked_product_id = $linkedProduct->id;
        }

        StoreListing::query()->updateOrCreate(
            [
                'store_id' => $directStore->id,
                'product_id' => $linkedProduct->id,
            ],
            [
                'raw_title' => $directProduct->title,
                'department' => self::DIRECT_DEPARTMENT,
                'category' => self::DIRECT_CATEGORY,
                'original_price' => $retailPrice,
                'currency' => 'PKR',
                'normalized_price_pkr' => $retailPrice,
                'product_url' => $productUrl,
                'image_url' => $resolvedImage,
                'is_active' => true,
                'match_locked' => true,
                'last_scraped_at' => now(),
            ]
        );

        $this->refreshProductMinPrice((int) $linkedProduct->id);
        CatalogNavigationService::clearCache();
    }

    private function refreshProductMinPrice(int $productId): void
    {
        $minActive = StoreListing::query()
            ->where('product_id', $productId)
            ->where('is_active', true)
            ->min('normalized_price_pkr');

        if ($minActive !== null) {
            Product::query()->whereKey($productId)->update([
                'current_min_price_pkr' => (float) $minActive,
            ]);
        }
    }
}
