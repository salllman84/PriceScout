<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\AuditLogger;
use App\Services\CatalogNavigationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Displays per-store catalog counts, scraper status, exact failure error details,
 * active/inactive toggle, and store-wide affiliate URL template configuration.
 */
class AdminStoreController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): View
    {
        $stores = Store::query()
            ->with(['latestScrapeLog', 'latestFailedScrapeLog'])
            ->withCount([
                'listings as active_listings_count' => fn ($q) => $q->where('is_active', true),
                'listings as inactive_listings_count' => fn ($q) => $q->where('is_active', false),
            ])
            ->withSum('listings as total_clicks', 'outbound_clicks')
            ->withMax('listings as last_listing_scraped_at', 'last_scraped_at')
            ->orderBy('id')
            ->get();

        return view('admin.stores', [
            'stores' => $stores,
        ]);
    }

    public function toggle(Request $request, Store $store): RedirectResponse
    {
        $before = ['is_active' => (bool) $store->is_active];
        $newState = ! $store->is_active;

        $store->update(['is_active' => $newState]);
        CatalogNavigationService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'store.toggled',
            target: $store,
            before: $before,
            after: ['is_active' => (bool) $store->is_active],
            request: $request,
        );

        return redirect()
            ->route('admin.stores.index')
            ->with('admin_status', "{$store->name} marked ".($store->is_active ? 'active' : 'inactive').'.');
    }

    public function updateAffiliate(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'affiliate_url_template' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $trimmed = trim((string) $value);
                    if ($trimmed !== '' && preg_match('/^https?:\/\//i', $trimmed) !== 1) {
                        $fail('Affiliate URL template must start with http:// or https://');
                    }
                },
            ],
        ]);

        $template = trim((string) ($validated['affiliate_url_template'] ?? ''));
        $before = ['affiliate_url_template' => $store->affiliate_url_template];

        $store->update([
            'affiliate_url_template' => $template !== '' ? $template : null,
        ]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'store.affiliate_updated',
            target: $store,
            before: $before,
            after: ['affiliate_url_template' => $store->affiliate_url_template],
            request: $request,
        );

        return redirect()
            ->route('admin.stores.index')
            ->with('admin_status', "Saved affiliate template for {$store->name}.");
    }
}
