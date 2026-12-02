<?php

namespace App\Http\Controllers\PartnerPortal;

use App\Http\Controllers\Controller;
use App\Models\PriceReport;
use App\Models\Store;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Store-scoped shopper dispute inbox (/partner/reports) allowing merchants
 * to inspect and submit responses strictly for listings belonging to their store.
 */
class PartnerReportController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        /** @var Store $store */
        $store = $request->attributes->get('partner_store');

        $statusParam = (string) $request->query('status', PriceReport::STATUS_OPEN);
        $allowed = [PriceReport::STATUS_OPEN, PriceReport::STATUS_RESOLVED, PriceReport::STATUS_DISMISSED, 'all'];
        $activeStatus = in_array($statusParam, $allowed, true) ? $statusParam : PriceReport::STATUS_OPEN;

        $baseQuery = PriceReport::query()
            ->whereHas('listing', fn ($q) => $q->where('store_id', $store->id));

        $counts = [
            'open' => (clone $baseQuery)->where('status', PriceReport::STATUS_OPEN)->count(),
            'resolved' => (clone $baseQuery)->where('status', PriceReport::STATUS_RESOLVED)->count(),
            'dismissed' => (clone $baseQuery)->where('status', PriceReport::STATUS_DISMISSED)->count(),
        ];

        $reportsQuery = (clone $baseQuery)
            ->with([
                'product:id,slug,normalized_title,brand,model_number',
                'listing:id,store_id,raw_title,normalized_price_pkr,product_url',
            ])
            ->latest();

        if ($activeStatus !== 'all') {
            $reportsQuery->where('status', $activeStatus);
        }

        return view('partner.reports', [
            'store' => $store,
            'reports' => $reportsQuery->paginate(20)->withQueryString(),
            'activeStatus' => $activeStatus,
            'counts' => $counts,
        ]);
    }

    public function respond(Request $request, PriceReport $report): RedirectResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('partner_store');
        $report->loadMissing('listing:id,store_id');

        if ($report->listing === null || (int) $report->listing->store_id !== (int) $store->id) {
            abort(403, 'You can only respond to shopper reports for your own store listings.');
        }

        $validated = $request->validate([
            'merchant_response' => ['required', 'string', 'max:1500'],
        ]);

        $before = ['merchant_response' => $report->merchant_response];
        $responseBody = trim((string) $validated['merchant_response']);

        $report->update([
            'merchant_response' => $responseBody,
            'merchant_responded_at' => now(),
        ]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'partner.report_responded',
            target: $report,
            before: $before,
            after: ['merchant_response' => $report->merchant_response],
            request: $request,
        );

        return back()->with('partner_status', "Submitted merchant response for Report #{$report->id}. Internal staff will review shortly.");
    }
}
