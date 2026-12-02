<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Search\SearchSynonymService;
use App\Http\Controllers\Controller;
use App\Models\SearchLog;
use App\Models\SearchSynonym;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Surfaces public shopper search intelligence (zero-result demand gaps & popular terms)
 * and manages cached SearchSynonym rewrites with full audit trail coverage.
 */
class AdminSearchIntelligenceController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $days = in_array((int) $request->query('days', 14), [7, 14, 30], true)
            ? (int) $request->query('days', 14)
            : 14;
        $cutoff = now()->subDays($days);

        $totalSearches = SearchLog::query()->where('created_at', '>=', $cutoff)->count();
        $zeroResultSearches = SearchLog::query()
            ->where('created_at', '>=', $cutoff)
            ->where('results_count', 0)
            ->count();

        $topZeroResultQueries = DB::table('search_logs')
            ->selectRaw('normalized_query, COUNT(*) as search_count, MAX(department_slug) as department_slug, AVG(budget_max) as avg_budget, MAX(created_at) as last_seen')
            ->where('created_at', '>=', $cutoff)
            ->where('results_count', 0)
            ->where('normalized_query', '!=', '')
            ->groupBy('normalized_query')
            ->orderByDesc('search_count')
            ->orderByDesc('last_seen')
            ->limit(25)
            ->get();

        $topPopularQueries = DB::table('search_logs')
            ->selectRaw('normalized_query, COUNT(*) as search_count, AVG(results_count) as avg_results, MAX(created_at) as last_seen')
            ->where('created_at', '>=', $cutoff)
            ->where('normalized_query', '!=', '')
            ->groupBy('normalized_query')
            ->orderByDesc('search_count')
            ->limit(15)
            ->get();

        $synonyms = SearchSynonym::query()
            ->orderByDesc('is_active')
            ->orderBy('term')
            ->get();

        $topComparedPairs = DB::table('comparison_logs')
            ->selectRaw('slug_a, slug_b, COUNT(*) as compare_count, MAX(created_at) as last_compared')
            ->where('created_at', '>=', $cutoff)
            ->groupBy('slug_a', 'slug_b')
            ->orderByDesc('compare_count')
            ->limit(15)
            ->get();

        return view('admin.search-intelligence', [
            'days' => $days,
            'totalSearches' => $totalSearches,
            'zeroResultSearches' => $zeroResultSearches,
            'zeroRatePct' => $totalSearches > 0 ? round(($zeroResultSearches / $totalSearches) * 100, 1) : 0.0,
            'topZeroResultQueries' => $topZeroResultQueries,
            'topPopularQueries' => $topPopularQueries,
            'topComparedPairs' => $topComparedPairs,
            'synonyms' => $synonyms,
            'prefillTerm' => trim((string) $request->query('term', '')),
        ]);
    }

    public function storeSynonym(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'term' => ['required', 'string', 'max:100'],
            'replacement' => ['required', 'string', 'max:150'],
        ]);

        $term = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $validated['term'])), 'UTF-8');
        $replacement = trim((string) preg_replace('/\s+/u', ' ', $validated['replacement']));

        if ($term === '' || $replacement === '' || $term === mb_strtolower($replacement, 'UTF-8')) {
            return back()->withErrors([
                'term' => 'Please enter two distinct non-empty search terms.',
            ]);
        }

        if (SearchSynonym::query()->where('term', $term)->exists()) {
            return back()->withErrors([
                'term' => "A synonym rule for \"{$term}\" already exists.",
            ]);
        }

        $synonym = SearchSynonym::query()->create([
            'term' => $term,
            'replacement' => $replacement,
            'is_active' => true,
        ]);

        SearchSynonymService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'search.synonym_created',
            target: $synonym,
            before: null,
            after: [
                'term' => $synonym->term,
                'replacement' => $synonym->replacement,
                'is_active' => true,
            ],
            request: $request,
        );

        return redirect()
            ->route('admin.search.index')
            ->with('admin_status', "Added search synonym \"{$synonym->term}\" → \"{$synonym->replacement}\".");
    }

    public function toggleSynonym(Request $request, SearchSynonym $synonym): RedirectResponse
    {
        $before = ['is_active' => (bool) $synonym->is_active];
        $synonym->update(['is_active' => ! $synonym->is_active]);

        SearchSynonymService::clearCache();

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'search.synonym_toggled',
            target: $synonym,
            before: $before,
            after: ['is_active' => (bool) $synonym->is_active],
            request: $request,
        );

        return back()->with(
            'admin_status',
            "Synonym \"{$synonym->term}\" marked ".($synonym->is_active ? 'active' : 'inactive').'.'
        );
    }

    public function destroySynonym(Request $request, SearchSynonym $synonym): RedirectResponse
    {
        $before = [
            'term' => $synonym->term,
            'replacement' => $synonym->replacement,
            'is_active' => (bool) $synonym->is_active,
        ];

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'search.synonym_deleted',
            target: $synonym,
            before: $before,
            after: null,
            request: $request,
        );

        $term = $synonym->term;
        $synonym->delete();

        SearchSynonymService::clearCache();

        return back()->with('admin_status', "Deleted search synonym \"{$term}\".");
    }
}
