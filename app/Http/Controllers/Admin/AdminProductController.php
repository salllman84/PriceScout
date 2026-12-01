<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StoreListing;
use App\Services\CatalogNavigationService;
use App\Services\ProductSearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Manages canonical products (featured/sponsored toggle) and store listings
 * (per-listing custom affiliate URL overrides and active/inactive moderation).
 */
class AdminProductController extends Controller
{
    public function __construct(
        private readonly ProductSearchService $searchService,
    ) {}

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $department = trim((string) $request->query('department', ''));
        $onlyFeatured = $request->query('featured') === '1';

        $departments = config('categories.departments', []);
        $activeDepartment = array_key_exists($department, $departments) ? $department : null;

        $productsQuery = Product::query()
            ->with(['listings' => function ($q): void {
                $q->with('store:id,name,slug,logo_path')
                    ->orderBy('normalized_price_pkr', 'asc');
            }])
            ->orderByDesc('is_featured')
            ->orderByDesc('id');

        if ($activeDepartment !== null) {
            $productsQuery->where('department', $activeDepartment);
        }

        if ($onlyFeatured) {
            $productsQuery->where('is_featured', true);
        }

        if ($query !== '') {
            $this->searchService->applyKeywordFilter($productsQuery, $query);
        }

        $products = $productsQuery->paginate(20)->withQueryString();

        return view('admin.products', [
            'products' => $products,
            'departments' => $departments,
            'activeDepartment' => $activeDepartment,
            'query' => $query,
            'onlyFeatured' => $onlyFeatured,
        ]);
    }

    public function toggleFeatured(Product $product): RedirectResponse
    {
        $product->update(['is_featured' => ! $product->is_featured]);
        CatalogNavigationService::clearCache();

        return back()->with(
            'admin_status',
            $product->displayTitle().' marked '.($product->is_featured ? 'Featured / Sponsored' : 'Standard').'.'
        );
    }

    public function updateListingAffiliate(Request $request, StoreListing $listing): RedirectResponse
    {
        $validated = $request->validate([
            'custom_affiliate_url' => [
                'nullable',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $trimmed = trim((string) $value);
                    if ($trimmed !== '' && preg_match('/^https?:\/\//i', $trimmed) !== 1) {
                        $fail('Custom affiliate URL must start with http:// or https://');
                    }
                },
            ],
        ]);

        $customUrl = trim((string) ($validated['custom_affiliate_url'] ?? ''));

        $listing->update([
            'custom_affiliate_url' => $customUrl !== '' ? $customUrl : null,
        ]);

        return back()->with('admin_status', 'Updated custom affiliate link for listing #'.$listing->id.'.');
    }

    public function toggleListingActive(StoreListing $listing): RedirectResponse
    {
        $listing->update(['is_active' => ! $listing->is_active]);
        CatalogNavigationService::clearCache();

        return back()->with(
            'admin_status',
            'Listing #'.$listing->id.' marked '.($listing->is_active ? 'active' : 'inactive').'.'
        );
    }
}
