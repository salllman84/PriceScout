<?php

namespace App\Http\Controllers;

use App\Domain\Pricing\PriceIntelligenceService;
use App\Domain\Trust\StoreReliabilityScorer;
use App\Models\Product;
use App\Models\ProductRedirect;
use App\Services\ProductSearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

/**
 * Displays dedicated canonical SEO product comparison pages (/product/{slug})
 * with store-by-store offers, savings summary, JSON-LD AggregateOffer, and related items.
 */
class ProductController extends Controller
{
    public function __construct(
        private readonly ProductSearchService $searchService,
        private readonly PriceIntelligenceService $priceIntelligence,
        private readonly StoreReliabilityScorer $reliabilityScorer,
    ) {}

    public function show(string $slug): View|RedirectResponse
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->with(['listings' => function ($query): void {
                $this->searchService->scopeActiveListings($query);
                $query->with('store:id,name,slug,currency,logo_path,is_verified_partner,shipping_summary,warranty_summary')
                    ->orderBy('normalized_price_pkr', 'asc');
            }])
            ->first();

        if ($product === null) {
            $redirect = ProductRedirect::query()
                ->with('targetProduct:id,slug')
                ->where('old_slug', $slug)
                ->first();

            if ($redirect?->targetProduct?->slug) {
                return redirect()->route('product.show', $redirect->targetProduct->slug, 301);
            }

            abort(404);
        }

        abort_if($product->listings->isEmpty(), 404);

        $this->searchService->annotateOfferPrices([$product]);

        $listings = $product->listings;
        $cheapest = $listings->first();
        $minPrice = (float) $listings->min('normalized_price_pkr');
        $maxPrice = (float) $listings->max('normalized_price_pkr');
        $savings = max(0, round($maxPrice - $minPrice, 0));
        $savingsPercent = $maxPrice > 0 && $savings > 0
            ? (int) round(($savings / $maxPrice) * 100)
            : 0;
        $storeCount = $listings->pluck('store_id')->unique()->count();
        $imageUrl = $product->image_url ?: ($cheapest?->image_url);

        $departmentSlug = $product->department
            ?? ($product->category ? config("categories.items.{$product->category}.department") : null);
        $departmentLabel = $departmentSlug ? (config("categories.departments.{$departmentSlug}.label") ?? null) : null;
        $categoryLabel = $product->category ? (config("categories.items.{$product->category}.label") ?? null) : null;

        $priceIntel = $this->priceIntelligence->analyze($product, $minPrice, $maxPrice);
        $storeScores = $this->reliabilityScorer->getAllScores();
        $relatedProducts = $this->fetchRelatedProducts($product, $departmentSlug);
        $schemaJsonLd = $this->buildProductJsonLd($product, $listings, $minPrice, $maxPrice, $imageUrl);

        return view('product', [
            'product' => $product,
            'listings' => $listings,
            'cheapest' => $cheapest,
            'storeCount' => $storeCount,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'savings' => $savings,
            'savingsPercent' => $savingsPercent,
            'imageUrl' => $imageUrl,
            'departmentSlug' => $departmentSlug,
            'departmentLabel' => $departmentLabel,
            'categoryLabel' => $categoryLabel,
            'priceIntel' => $priceIntel,
            'storeScores' => $storeScores,
            'relatedProducts' => $relatedProducts,
            'schemaJsonLd' => $schemaJsonLd,
        ]);
    }

    /**
     * Fetch up to 4 related products from the same category (or department).
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function fetchRelatedProducts(Product $product, ?string $departmentSlug)
    {
        if ($product->category === null && $departmentSlug === null) {
            return collect();
        }

        $storeCountExpr = '(SELECT COUNT(DISTINCT sl.store_id) FROM store_listings sl INNER JOIN stores st ON st.id = sl.store_id WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1)';

        return Product::query()
            ->select('products.*')
            ->selectRaw("{$storeCountExpr} as active_store_count")
            ->where('id', '!=', $product->id)
            ->when(
                $product->category !== null,
                fn (Builder $q) => $q->where('category', $product->category),
                fn (Builder $q) => $q->where('department', $departmentSlug),
            )
            ->whereHas('listings', fn (Builder $q) => $this->searchService->scopeActiveListings($q))
            ->with(['listings' => function ($q): void {
                $this->searchService->scopeActiveListings($q);
                $q->with('store:id,name,slug,currency,logo_path')
                    ->orderBy('normalized_price_pkr', 'asc');
            }])
            ->orderByDesc('active_store_count')
            ->orderByRaw("CASE WHEN COALESCE(products.image_url, '') <> '' THEN 0 ELSE 1 END ASC")
            ->orderBy('id', 'asc')
            ->limit(4)
            ->get()
            ->map(function (Product $related): ?array {
                $cheapest = $related->listings->first();
                if ($cheapest === null) {
                    return null;
                }

                $minPrice = (float) $related->listings->min('normalized_price_pkr');
                $maxPrice = (float) $related->listings->max('normalized_price_pkr');

                return [
                    'product' => $related,
                    'min_pkr' => $minPrice,
                    'savings_pkr' => max(0, round($maxPrice - $minPrice, 0)),
                    'price_drop_pkr' => $related->priceDropAmount(),
                    'store_count' => $related->listings->pluck('store_id')->unique()->count(),
                    'cheapest_store' => $cheapest->store->name,
                    'image_url' => $related->image_url ?: $cheapest->image_url,
                    'url' => route('product.show', $related->slug),
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * Build schema.org Product + AggregateOffer JSON-LD payload safely encoded for HTML <script>.
     */
    private function buildProductJsonLd(
        Product $product,
        $listings,
        float $minPrice,
        float $maxPrice,
        ?string $imageUrl,
    ): string {
        $offers = $listings->map(function ($listing): array {
            return [
                '@type' => 'Offer',
                'priceCurrency' => 'PKR',
                'price' => round((float) $listing->normalized_price_pkr, 2),
                'availability' => 'https://schema.org/InStock',
                'url' => route('out', $listing),
                'seller' => [
                    '@type' => 'Organization',
                    'name' => $listing->store->name,
                ],
            ];
        })->values()->all();

        $schema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->displayTitle(),
            'image' => $imageUrl,
            'sku' => $product->model_number,
            'brand' => $product->brand ? [
                '@type' => 'Brand',
                'name' => $product->brand,
            ] : null,
            'offers' => [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'PKR',
                'lowPrice' => round($minPrice, 2),
                'highPrice' => round($maxPrice, 2),
                'offerCount' => $listings->count(),
                'offers' => $offers,
            ],
        ], fn ($v) => $v !== null);

        return json_encode(
            $schema,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PRETTY_PRINT
        ) ?: '{}';
    }
}
