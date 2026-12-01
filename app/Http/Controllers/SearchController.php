<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use App\Models\StoreListing;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Handles the minimalist home search page and price comparison search results.
 */
class SearchController extends Controller
{
    /**
     * Quick-search chips corresponding to real multi-store products in the catalog.
     *
     * @var list<string>
     */
    private const QUICK_SEARCHES = [
        'Logitech B100',
        'Razer DeathAdder',
        'Corsair VOID',
        'Logitech H111',
        'Aula F75',
    ];

    private const PER_PAGE = 12;

    /**
     * Render the search-first home page.
     */
    public function home(): View
    {
        $stores = Store::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'currency']);

        $hasPriceData = StoreListing::query()
            ->where('is_active', true)
            ->whereHas('store', fn (Builder $s) => $s->where('is_active', true))
            ->exists();

        return view('home', [
            'stores' => $stores,
            'quickSearches' => self::QUICK_SEARCHES,
            'hasPriceData' => $hasPriceData,
        ]);
    }

    /**
     * Search grouped products and render price-sorted store comparison cards.
     */
    public function search(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $sort = $request->query('sort') === 'price_desc' ? 'price_desc' : 'price_asc';

        $hasPriceData = StoreListing::query()
            ->where('is_active', true)
            ->whereHas('store', fn (Builder $s) => $s->where('is_active', true))
            ->exists();

        if ($query === '') {
            return view('search', [
                'query' => '',
                'sort' => $sort,
                'products' => null,
                'quickSearches' => self::QUICK_SEARCHES,
                'hasPriceData' => $hasPriceData,
            ]);
        }

        $direction = $sort === 'price_desc' ? 'desc' : 'asc';

        $productsQuery = Product::query()
            ->whereHas('listings', function (Builder $listingQuery): void {
                $listingQuery->where('is_active', true)
                    ->whereHas('store', fn (Builder $s) => $s->where('is_active', true));
            })
            ->withMin(['listings as min_price_pkr' => function (Builder $listingQuery): void {
                $listingQuery->where('is_active', true)
                    ->whereHas('store', fn (Builder $s) => $s->where('is_active', true));
            }], 'normalized_price_pkr')
            ->with(['listings' => function ($listingQuery): void {
                $listingQuery->where('is_active', true)
                    ->whereHas('store', fn (Builder $s) => $s->where('is_active', true))
                    ->with('store:id,name,slug,currency')
                    ->orderBy('normalized_price_pkr', 'asc');
            }]);

        $this->applyKeywordFilter($productsQuery, $query);

        $products = $productsQuery
            ->orderBy('min_price_pkr', $direction)
            ->orderBy('id', 'asc')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        // Mark the cheapest active offer(s) inside each product card.
        $products->getCollection()->transform(function (Product $product): Product {
            $listings = $product->listings;
            if ($listings->isNotEmpty()) {
                $minPrice = (float) $listings->min('normalized_price_pkr');

                foreach ($listings as $listing) {
                    $listing->setAttribute(
                        'lowest_price',
                        (float) $listing->normalized_price_pkr <= $minPrice + 0.001
                    );
                }
            }

            return $product;
        });

        return view('search', [
            'query' => $query,
            'sort' => $sort,
            'products' => $products,
            'quickSearches' => self::QUICK_SEARCHES,
            'hasPriceData' => $hasPriceData,
        ]);
    }

    /**
     * Apply tokenized keyword matching across canonical product columns and active raw titles.
     */
    private function applyKeywordFilter(Builder $productsQuery, string $query): void
    {
        $tokens = array_slice(
            array_values(array_filter(preg_split('/\s+/u', $query) ?: [])),
            0,
            12
        );

        foreach ($tokens as $token) {
            $like = '%'.$this->escapeLike($token).'%';
            $compact = str_replace('-', '', $token);
            $compactLike = '%'.$this->escapeLike($compact).'%';

            $productsQuery->where(function (Builder $sub) use ($like, $compactLike): void {
                $sub->where('normalized_title', 'like', $like)
                    ->orWhere('brand', 'like', $like)
                    ->orWhere('model_number', 'like', $like)
                    ->orWhere('model_number', 'like', $compactLike)
                    ->orWhereHas('listings', function (Builder $listingQuery) use ($like): void {
                        $listingQuery->where('is_active', true)
                            ->where('raw_title', 'like', $like)
                            ->whereHas('store', fn (Builder $s) => $s->where('is_active', true));
                    });
            });
        }
    }

    /**
     * Escape SQL LIKE wildcard characters.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
