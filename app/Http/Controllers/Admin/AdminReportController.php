<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PriceReport;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Displays shopper-submitted price & broken-link reports and tracks resolution status.
 */
class AdminReportController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $statusParam = (string) $request->query('status', PriceReport::STATUS_OPEN);
        $allowedStatuses = [PriceReport::STATUS_OPEN, PriceReport::STATUS_RESOLVED, PriceReport::STATUS_DISMISSED, 'all'];
        $activeStatus = in_array($statusParam, $allowedStatuses, true) ? $statusParam : PriceReport::STATUS_OPEN;

        $reportsQuery = PriceReport::query()
            ->with([
                'product:id,slug,normalized_title,brand,model_number',
                'listing:id,store_id,raw_title,normalized_price_pkr,product_url',
                'listing.store:id,name,slug',
                'resolver:id,name,email',
            ])
            ->latest();

        if ($activeStatus !== 'all') {
            $reportsQuery->where('status', $activeStatus);
        }

        $counts = [
            'open' => PriceReport::query()->where('status', PriceReport::STATUS_OPEN)->count(),
            'resolved' => PriceReport::query()->where('status', PriceReport::STATUS_RESOLVED)->count(),
            'dismissed' => PriceReport::query()->where('status', PriceReport::STATUS_DISMISSED)->count(),
        ];

        return view('admin.reports', [
            'reports' => $reportsQuery->paginate(20)->withQueryString(),
            'activeStatus' => $activeStatus,
            'counts' => $counts,
        ]);
    }

    public function updateStatus(Request $request, PriceReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                PriceReport::STATUS_OPEN,
                PriceReport::STATUS_RESOLVED,
                PriceReport::STATUS_DISMISSED,
            ])],
        ]);

        $before = ['status' => $report->status];
        $newStatus = $validated['status'];

        $report->update([
            'status' => $newStatus,
            'resolved_by' => $newStatus === PriceReport::STATUS_OPEN ? null : $request->user()?->id,
            'resolved_at' => $newStatus === PriceReport::STATUS_OPEN ? null : now(),
        ]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'report.status_updated',
            target: $report,
            before: $before,
            after: ['status' => $newStatus],
            request: $request,
        );

        return back()->with('admin_status', "Report #{$report->id} marked {$newStatus}.");
    }
}
