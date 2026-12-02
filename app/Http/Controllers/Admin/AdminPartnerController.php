<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Partners\PartnerLeadService;
use App\Domain\Partners\States\InvalidLeadTransitionException;
use App\Domain\Partners\States\LeadStateFactory;
use App\Http\Controllers\Controller;
use App\Models\PartnerLead;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Internal B2B Merchant Lead Pipeline (/admin/partners) strictly driven by
 * the LeadStateInterface state machine and audit-logged transitions.
 */
class AdminPartnerController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.partners', $this->buildIndexPayload($request));
    }

    public function transition(
        Request $request,
        PartnerLead $lead,
        PartnerLeadService $leadService,
    ): Response|RedirectResponse {
        $validated = $request->validate([
            'target_status' => ['required', 'string', 'max:30'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $updated = $leadService->transition(
                lead: $lead,
                targetStatus: $validated['target_status'],
                actor: $request->user(),
                internalNotes: $validated['internal_notes'] ?? null,
                request: $request,
            );

            return redirect()
                ->route('admin.partners.index', array_filter(['status' => $request->query('filter')]))
                ->with('admin_status', "Moved '{$updated->store_name}' to state '{$updated->state()->label()}'.");
        } catch (InvalidLeadTransitionException|InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return response()->view(
                'admin.partners',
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
        $states = LeadStateFactory::allStates();
        $validKeys = array_map(fn ($s) => $s->key(), $states);
        $requestedStatus = strtolower(trim((string) $request->query('status', '')));
        $activeStatus = in_array($requestedStatus, $validKeys, true) ? $requestedStatus : null;

        $counts = PartnerLead::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $query = PartnerLead::query()
            ->with('assignee:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($activeStatus !== null) {
            $query->where('status', $activeStatus);
        }

        return [
            'leads' => $query->paginate(20)->withQueryString(),
            'states' => $states,
            'stateCounts' => $counts,
            'activeStatus' => $activeStatus,
            'totalLeads' => array_sum(array_map('intval', $counts)),
        ];
    }
}
