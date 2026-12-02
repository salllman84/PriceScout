<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Scraping\HttpClientStrategyFactory;
use App\Domain\Trust\StoreReliabilityScorer;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Scrapers\BaseStoreScraper;
use App\Services\AuditLogger;
use App\Services\CatalogNavigationService;
use App\Services\ScrapeOrchestrator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Displays per-store catalog counts, scraper status, failure/partial diagnostics,
 * proxy/commercial CPC configuration, dry-run URL testing, and cloud scrape dispatch.
 */
class AdminStoreController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(StoreReliabilityScorer $reliabilityScorer): View
    {
        $stores = Store::query()
            ->with(['latestScrapeLog', 'latestFailedScrapeLog', 'latestProblemScrapeLog'])
            ->withCount([
                'listings as active_listings_count' => fn ($q) => $q->where('is_active', true),
                'listings as inactive_listings_count' => fn ($q) => $q->where('is_active', false),
            ])
            ->withSum('listings as total_clicks', 'outbound_clicks')
            ->withMax('listings as last_listing_scraped_at', 'last_scraped_at')
            ->orderBy('id')
            ->get();

        $githubConfigured = trim((string) config('services.github.token')) !== ''
            && trim((string) config('services.github.repo')) !== '';

        return view('admin.stores', [
            'stores' => $stores,
            'storeScores' => $reliabilityScorer->getAllScores(),
            'githubConfigured' => $githubConfigured,
            'proxyConfigured' => trim((string) config('services.scraper.proxy_url')) !== '',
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

    public function updateCommercial(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'cpc_rate_pkr' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'shipping_summary' => ['nullable', 'string', 'max:160'],
            'warranty_summary' => ['nullable', 'string', 'max:160'],
            'partner_contact_email' => ['nullable', 'email', 'max:255'],
        ]);

        $before = [
            'cpc_rate_pkr' => (float) $store->cpc_rate_pkr,
            'is_verified_partner' => (bool) $store->is_verified_partner,
            'use_proxy' => (bool) $store->use_proxy,
            'shipping_summary' => $store->shipping_summary,
            'warranty_summary' => $store->warranty_summary,
            'partner_contact_email' => $store->partner_contact_email,
        ];

        $store->update([
            'cpc_rate_pkr' => round((float) $validated['cpc_rate_pkr'], 2),
            'is_verified_partner' => $request->boolean('is_verified_partner'),
            'use_proxy' => $request->boolean('use_proxy'),
            'shipping_summary' => trim((string) ($validated['shipping_summary'] ?? '')) ?: null,
            'warranty_summary' => trim((string) ($validated['warranty_summary'] ?? '')) ?: null,
            'partner_contact_email' => trim((string) ($validated['partner_contact_email'] ?? '')) ?: null,
        ]);

        CatalogNavigationService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'store.commercial_updated',
            target: $store,
            before: $before,
            after: [
                'cpc_rate_pkr' => (float) $store->cpc_rate_pkr,
                'is_verified_partner' => (bool) $store->is_verified_partner,
                'use_proxy' => (bool) $store->use_proxy,
                'shipping_summary' => $store->shipping_summary,
                'warranty_summary' => $store->warranty_summary,
                'partner_contact_email' => $store->partner_contact_email,
            ],
            request: $request,
        );

        return redirect()
            ->route('admin.stores.index')
            ->with('admin_status', "Updated commercial settings & proxy preferences for {$store->name}.");
    }

    public function testUrl(
        Request $request,
        Store $store,
        ScrapeOrchestrator $orchestrator,
        HttpClientStrategyFactory $strategyFactory,
    ): RedirectResponse {
        $validated = $request->validate([
            'test_url' => [
                'required',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (preg_match('/^https?:\/\//i', trim((string) $value)) !== 1) {
                        $fail('Dry-run URL must start with http:// or https://');
                    }
                },
            ],
        ]);

        $url = trim((string) $validated['test_url']);

        try {
            $scraper = $orchestrator->resolveScraper($store->slug);
            if (! $scraper instanceof BaseStoreScraper) {
                return back()->withErrors([
                    'test_url' => "Scraper for {$store->name} does not support live dry-run URL probes.",
                ]);
            }

            if (! $scraper->hasCustomClient()) {
                $scraper->useHttpStrategy($strategyFactory->forStore($store));
            }
            $probe = $scraper->probeUrl($url, $store->currency);

            return redirect()
                ->route('admin.stores.index')
                ->with('store_test_result', array_merge($probe, [
                    'store_id' => $store->id,
                    'store_name' => $store->name,
                ]));
        } catch (Throwable $e) {
            return back()->withErrors([
                'test_url' => 'Dry-run test failed: '.$e->getMessage(),
            ]);
        }
    }

    public function triggerScrape(Request $request): RedirectResponse
    {
        $token = trim((string) config('services.github.token'));
        $repo = trim((string) config('services.github.repo'));
        $workflow = trim((string) config('services.github.workflow', 'daily-scrape.yml'));
        $ref = trim((string) config('services.github.ref', 'master'));

        if ($token === '' || $repo === '') {
            return redirect()
                ->route('admin.stores.index')
                ->with(
                    'admin_status',
                    'Cloud scrape dispatch is not configured yet. Set GITHUB_ACTIONS_TOKEN (with workflow scope) and GITHUB_REPO (e.g. owner/repo) in your deployment environment variables, or trigger Daily Store Scrape from GitHub Actions.'
                );
        }

        try {
            $endpoint = "https://api.github.com/repos/{$repo}/actions/workflows/{$workflow}/dispatches";
            $response = Http::withToken($token)
                ->withHeaders([
                    'Accept' => 'application/vnd.github+json',
                    'X-GitHub-Api-Version' => '2022-11-28',
                ])
                ->timeout(12)
                ->post($endpoint, ['ref' => $ref]);

            if (! $response->successful()) {
                return redirect()
                    ->route('admin.stores.index')
                    ->withErrors([
                        'cloud_scrape' => "GitHub Actions dispatch returned HTTP {$response->status()}: ".substr($response->body(), 0, 200),
                    ]);
            }

            $this->auditLogger->log(
                actor: $request->user(),
                action: 'scrape.cloud_dispatched',
                target: null,
                before: null,
                after: ['repo' => $repo, 'workflow' => $workflow, 'ref' => $ref],
                request: $request,
            );

            return redirect()
                ->route('admin.stores.index')
                ->with('admin_status', "Dispatched GitHub Actions workflow '{$workflow}' on {$repo}@{$ref}. New scrape logs will appear in a few minutes.");
        } catch (Throwable $e) {
            return redirect()
                ->route('admin.stores.index')
                ->withErrors([
                    'cloud_scrape' => 'Failed to dispatch cloud scrape: '.$e->getMessage(),
                ]);
        }
    }
}
