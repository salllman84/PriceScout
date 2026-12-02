<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Reports\PriceReportService;
use App\Domain\Reports\States\InvalidReportTransitionException;
use App\Domain\Reports\States\ReportStateFactory;
use App\Http\Controllers\Controller;
use App\Models\PriceAlert;
use App\Models\PriceReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Displays shopper-submitted price & broken-link reports governed by ReportStateInterface
 * and surfaces privacy-masked price alert telemetry.
 */
class AdminReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.reports', $this->buildIndexPayload($request));
    }

    public function updateStatus(
        Request $request,
        PriceReport $report,
        PriceReportService $reportService,
    ): Response|RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', 'string', 'max:30'],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $updated = $reportService->transition(
                report: $report,
                targetStatus: $validated['status'],
                actor: $request->user(),
                resolutionNotes: $validated['resolution_notes'] ?? null,
                request: $request,
            );

            return back()->with('admin_status', "Report #{$report->id} moved to {$updated->state()->label()}.");
        } catch (InvalidReportTransitionException|InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return response()->view(
                'admin.reports',
                array_merge($this->buildIndexPayload($request), [
                    'transitionError' => $e->getMessage(),
                ]),
                422
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildIndexPayload(Request $request): array
    {
        $states = ReportStateFactory::allStates();
        $validKeys = array_map(fn ($s) => $s->key(), $states);
        $statusParam = (string) $request->query('status', PriceReport::STATUS_OPEN);
        $activeStatus = in_array($statusParam, array_merge($validKeys, ['all']), true)
            ? $statusParam
            : PriceReport::STATUS_OPEN;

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

        $rawCounts = PriceReport::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $counts = [];
        foreach ($validKeys as $k) {
            $counts[$k] = (int) ($rawCounts[$k] ?? 0);
        }

        $alertMetrics = [
            'active_count' => PriceAlert::query()->where('status', PriceAlert::STATUS_ACTIVE)->count(),
            'triggered_count' => PriceAlert::query()->where('status', PriceAlert::STATUS_TRIGGERED)->count(),
            'recent' => PriceAlert::query()
                ->with('product:id,slug,normalized_title,brand,model_number')
                ->latest()
                ->limit(10)
                ->get(),
        ];

        return [
            'reports' => $reportsQuery->paginate(20)->withQueryString(),
            'activeStatus' => $activeStatus,
            'states' => $states,
            'counts' => $counts,
            'alertMetrics' => $alertMetrics,
        ];
    }
}
