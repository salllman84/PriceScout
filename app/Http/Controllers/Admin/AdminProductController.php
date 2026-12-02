<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalog\CatalogMdmService;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StoreListing;
use App\Services\AuditLogger;
use App\Services\CatalogNavigationService;
use App\Services\ProductSearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Manages canonical products (featured toggle, duplicate merge/301 redirect) and store listings
 * (custom affiliate overrides, active/inactive moderation, split & match lock/unlock).
 */
class AdminProductController extends Controller
{
    public function __construct(
        private readonly ProductSearchService $searchService,
        private readonly AuditLogger $auditLogger,
        private readonly CatalogMdmService $catalogMdm,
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
            ->orderByDesc('sponsored_priority')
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

    public function toggleFeatured(Request $request, Product $product): RedirectResponse
    {
        $before = [
            'is_featured' => (bool) $product->is_featured,
            'sponsored_starts_at' => $product->sponsored_starts_at?->toIso8601String(),
            'sponsored_ends_at' => $product->sponsored_ends_at?->toIso8601String(),
            'sponsored_priority' => (int) $product->sponsored_priority,
        ];

        if ($request->input('mode') === 'schedule') {
            $validated = $request->validate([
                'sponsored_starts_at' => ['nullable', 'date'],
                'sponsored_ends_at' => ['nullable', 'date', 'after_or_equal:sponsored_starts_at'],
                'sponsored_priority' => ['required', 'integer', 'min:0', 'max:255'],
            ]);

            $product->update([
                'is_featured' => $request->boolean('is_featured'),
                'sponsored_starts_at' => $validated['sponsored_starts_at'] ?? null,
                'sponsored_ends_at' => $validated['sponsored_ends_at'] ?? null,
                'sponsored_priority' => (int) $validated['sponsored_priority'],
            ]);
            CatalogNavigationService::clearCache();

            $this->auditLogger->log(
                actor: $request->user(),
                action: 'product.sponsored_scheduled',
                target: $product,
                before: $before,
                after: [
                    'is_featured' => (bool) $product->is_featured,
                    'sponsored_starts_at' => $product->sponsored_starts_at?->toIso8601String(),
                    'sponsored_ends_at' => $product->sponsored_ends_at?->toIso8601String(),
                    'sponsored_priority' => (int) $product->sponsored_priority,
                ],
                request: $request,
            );

            return back()->with('admin_status', 'Updated sponsored placement schedule for '.$product->displayTitle().'.');
        }

        $product->update(['is_featured' => ! $product->is_featured]);
        CatalogNavigationService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'product.featured_toggled',
            target: $product,
            before: $before,
            after: ['is_featured' => (bool) $product->is_featured],
            request: $request,
        );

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

        $before = ['custom_affiliate_url' => $listing->custom_affiliate_url];
        $customUrl = trim((string) ($validated['custom_affiliate_url'] ?? ''));

        $listing->update([
            'custom_affiliate_url' => $customUrl !== '' ? $customUrl : null,
        ]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'listing.affiliate_updated',
            target: $listing,
            before: $before,
            after: ['custom_affiliate_url' => $listing->custom_affiliate_url],
            request: $request,
        );

        return back()->with('admin_status', 'Updated custom affiliate link for listing #'.$listing->id.'.');
    }

    public function toggleListingActive(Request $request, StoreListing $listing): RedirectResponse
    {
        $before = ['is_active' => (bool) $listing->is_active];
        $listing->update(['is_active' => ! $listing->is_active]);
        CatalogNavigationService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'listing.toggled',
            target: $listing,
            before: $before,
            after: ['is_active' => (bool) $listing->is_active],
            request: $request,
        );

        return back()->with(
            'admin_status',
            'Listing #'.$listing->id.' marked '.($listing->is_active ? 'active' : 'inactive').'.'
        );
    }

    public function merge(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'target_identifier' => ['required', 'string', 'max:255'],
        ]);

        $rawIdentifier = trim((string) $validated['target_identifier']);
        $target = null;

        if (ctype_digit($rawIdentifier)) {
            $target = Product::query()->find((int) $rawIdentifier);
        } else {
            $slugCandidate = preg_replace('/^https?:\/\/[^\/]+/i', '', $rawIdentifier) ?? $rawIdentifier;
            $slugCandidate = ltrim(preg_replace('/^\/?product\//i', '', $slugCandidate) ?? $slugCandidate, '/');
            $target = Product::query()->where('slug', $slugCandidate)->first();
        }

        if ($target === null) {
            return back()->withErrors([
                'target_identifier' => 'Target product not found by ID or slug.',
            ]);
        }

        try {
            $mergedTarget = $this->catalogMdm->mergeProducts($product, $target, $request->user(), $request);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors([
                'target_identifier' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('admin.products.index', ['q' => $mergedTarget->model_number ?: $mergedTarget->displayTitle()])
            ->with(
                'admin_status',
                "Merged duplicate product #{$product->id} into #{$mergedTarget->id} ({$mergedTarget->displayTitle()}) with 301 redirect and match-lock protection."
            );
    }

    public function splitListing(Request $request, StoreListing $listing): RedirectResponse
    {
        $validated = $request->validate([
            'custom_title' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $newProduct = $this->catalogMdm->splitListing(
                $listing,
                $request->user(),
                $validated['custom_title'] ?? null,
                $request,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors([
                'custom_title' => $e->getMessage(),
            ]);
        }

        return back()->with(
            'admin_status',
            "Split listing #{$listing->id} into standalone product #{$newProduct->id} ({$newProduct->displayTitle()}) and locked against re-merging."
        );
    }

    public function unlockListing(Request $request, StoreListing $listing): RedirectResponse
    {
        $this->catalogMdm->unlockListing($listing, $request->user(), $request);

        return back()->with('admin_status', "Match lock removed from listing #{$listing->id}.");
    }
}
