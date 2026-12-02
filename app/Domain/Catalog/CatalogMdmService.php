<?php

namespace App\Domain\Catalog;

use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductRedirect;
use App\Models\StoreListing;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CatalogNavigationService;
use App\Services\ProductMatcherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Master Data Management (MDM) service handling canonical product merges
 * (with permanent 301 SEO redirects), manual listing splits, and match locks.
 */
class CatalogMdmService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly ProductMatcherService $matcherService,
    ) {}

    /**
     * Merge $source into $target: migrate listings & history, lock moved listings,
     * create a 301 redirect from $source->slug, delete $source, recalculate min price, and audit.
     */
    public function mergeProducts(
        Product $source,
        Product $target,
        User $actor,
        ?Request $request = null,
    ): Product {
        if ($source->id === $target->id) {
            throw new InvalidArgumentException('Cannot merge a product into itself.');
        }

        $sourceListingsCount = $source->listings()->count();
        $movedListingIds = $source->listings()->pluck('id')->map(fn ($id) => (int) $id)->all();

        $before = [
            'source_id' => $source->id,
            'source_slug' => $source->slug,
            'source_title' => $source->normalized_title,
            'source_listings_count' => $sourceListingsCount,
            'target_id' => $target->id,
            'target_slug' => $target->slug,
        ];

        DB::transaction(function () use ($source, $target, $actor, $movedListingIds): void {
            if ($movedListingIds !== []) {
                StoreListing::query()
                    ->whereIn('id', $movedListingIds)
                    ->update([
                        'product_id' => $target->id,
                        'match_locked' => true,
                        'updated_at' => now(),
                    ]);
            }

            PriceHistory::query()
                ->where('product_id', $source->id)
                ->update(['product_id' => $target->id]);

            // Repoint any prior redirects pointing at $source directly to $target so no chains break.
            ProductRedirect::query()
                ->where('target_product_id', $source->id)
                ->update(['target_product_id' => $target->id]);

            if ($source->slug !== null && $source->slug !== '' && $source->slug !== $target->slug) {
                ProductRedirect::query()->updateOrCreate(
                    ['old_slug' => $source->slug],
                    [
                        'target_product_id' => $target->id,
                        'created_by' => $actor->id,
                        'created_at' => now(),
                    ]
                );
            }

            if ($target->image_url === null && $source->image_url !== null) {
                $target->image_url = $source->image_url;
                $target->save();
            }

            $source->delete();

            $this->recalculateProductMinPrice($target);
        });

        CatalogNavigationService::clearCache();

        $this->auditLogger->log(
            actor: $actor,
            action: 'catalog.merge',
            target: $target,
            before: $before,
            after: [
                'target_id' => $target->id,
                'target_slug' => $target->slug,
                'redirect_from_slug' => $before['source_slug'],
                'moved_listing_ids' => $movedListingIds,
            ],
            request: $request,
        );

        return $target->fresh();
    }

    /**
     * Extract a listing out of its current canonical product into its own locked standalone Product.
     */
    public function splitListing(
        StoreListing $listing,
        User $actor,
        ?string $customTitle = null,
        ?Request $request = null,
    ): Product {
        $oldProduct = $listing->product;
        $before = [
            'product_id' => $listing->product_id,
            'match_locked' => (bool) $listing->match_locked,
            'raw_title' => $listing->raw_title,
        ];

        $newProduct = DB::transaction(function () use ($listing, $oldProduct, $customTitle): Product {
            $titleInput = trim((string) ($customTitle ?? ''));
            $normalizedTitle = $titleInput !== ''
                ? $this->matcherService->normalizeTitle($titleInput)
                : $this->matcherService->normalizeTitle($listing->raw_title);

            if ($normalizedTitle === '') {
                $normalizedTitle = strtolower(trim($listing->raw_title));
            }

            $brand = $this->matcherService->extractBrand($titleInput !== '' ? $titleInput : $listing->raw_title);
            $category = $listing->category;
            $department = $listing->department ?? ($category ? config("categories.items.{$category}.department") : null);

            $product = Product::query()->create([
                'normalized_title' => $normalizedTitle,
                'brand' => $brand,
                'model_number' => null,
                'variant_key' => $listing->variant_key,
                'pta_status' => $listing->pta_status,
                'category' => $category,
                'department' => $department,
                'image_url' => $listing->image_url,
                'current_min_price_pkr' => round((float) $listing->normalized_price_pkr, 2),
            ]);

            $listing->update([
                'product_id' => $product->id,
                'match_locked' => true,
            ]);

            PriceHistory::query()
                ->where('store_listing_id', $listing->id)
                ->update(['product_id' => $product->id]);

            $this->recalculateProductMinPrice($product);

            if ($oldProduct !== null && $oldProduct->id !== $product->id) {
                $this->recalculateProductMinPrice($oldProduct);
            }

            return $product;
        });

        CatalogNavigationService::clearCache();

        $this->auditLogger->log(
            actor: $actor,
            action: 'catalog.split',
            target: $listing,
            before: $before,
            after: [
                'product_id' => $newProduct->id,
                'new_slug' => $newProduct->slug,
                'match_locked' => true,
            ],
            request: $request,
        );

        return $newProduct;
    }

    /**
     * Release match_locked on a store listing so automated matching can regroup it.
     */
    public function unlockListing(
        StoreListing $listing,
        User $actor,
        ?Request $request = null,
    ): void {
        $before = [
            'product_id' => $listing->product_id,
            'match_locked' => (bool) $listing->match_locked,
        ];

        $listing->update(['match_locked' => false]);

        $this->auditLogger->log(
            actor: $actor,
            action: 'catalog.unlock',
            target: $listing,
            before: $before,
            after: [
                'product_id' => $listing->product_id,
                'match_locked' => false,
            ],
            request: $request,
        );
    }

    private function recalculateProductMinPrice(Product $product): void
    {
        $minPrice = StoreListing::query()
            ->join('stores', 'stores.id', '=', 'store_listings.store_id')
            ->where('store_listings.product_id', $product->id)
            ->where('store_listings.is_active', true)
            ->where('stores.is_active', true)
            ->min('store_listings.normalized_price_pkr');

        if ($minPrice === null) {
            $product->update([
                'current_min_price_pkr' => null,
                'previous_min_price_pkr' => null,
                'price_dropped_at' => null,
            ]);

            return;
        }

        $newMin = round((float) $minPrice, 2);
        $oldMin = $product->current_min_price_pkr;

        if ($oldMin === null) {
            $product->update(['current_min_price_pkr' => $newMin]);
        } elseif ($newMin < $oldMin - 0.01) {
            $product->update([
                'previous_min_price_pkr' => round((float) $oldMin, 2),
                'current_min_price_pkr' => $newMin,
                'price_dropped_at' => now(),
            ]);
        } elseif ($newMin > $oldMin + 0.01) {
            $product->update([
                'current_min_price_pkr' => $newMin,
                'previous_min_price_pkr' => null,
                'price_dropped_at' => null,
            ]);
        }
    }
}
