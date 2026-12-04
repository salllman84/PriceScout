<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Commerce\DirectOrderFulfillmentService;
use App\Domain\Commerce\Exceptions\InsufficientStockException;
use App\Domain\Commerce\Export\OrderDocumentExporterFactory;
use App\Domain\Commerce\States\InvalidOrderTransitionException;
use App\Domain\Commerce\States\OrderStateFactory;
use App\Domain\Widgets\DirectCommerceWidget;
use App\Http\Controllers\Controller;
use App\Models\DirectOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Manages Direct Cable B2B & Retail Orders (/admin/orders), lifecycle State Machine
 * transitions, payment/courier updates, printable invoices, and courier dispatch CSVs.
 */
class AdminDirectOrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.orders', $this->buildIndexPayload($request));
    }

    public function transition(
        Request $request,
        DirectOrder $order,
        DirectOrderFulfillmentService $fulfillment,
    ): Response|RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', 'string', 'max:32'],
            'courier_name' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'payment_status' => ['nullable', 'string', 'in:'.implode(',', array_keys(DirectOrder::PAYMENT_STATUSES))],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $updated = $fulfillment->transition(
                order: $order,
                targetStatus: (string) $validated['status'],
                actor: $request->user(),
                meta: $validated,
                request: $request,
            );

            return back()->with('admin_status', "Order {$updated->order_number} moved to {$updated->state()->label()}.");
        } catch (InvalidOrderTransitionException|InsufficientStockException|InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return response()->view(
                'admin.orders',
                array_merge($this->buildIndexPayload($request), [
                    'transitionError' => $e->getMessage(),
                ]),
                422
            );
        }
    }

    public function updateDetails(
        Request $request,
        DirectOrder $order,
        DirectOrderFulfillmentService $fulfillment,
    ): RedirectResponse {
        $validated = $request->validate([
            'payment_status' => ['required', 'string', 'in:'.implode(',', array_keys(DirectOrder::PAYMENT_STATUSES))],
            'courier_name' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = $fulfillment->updatePaymentAndShipping($order, $validated, $request->user(), $request);

        return back()->with('admin_status', "Updated payment/courier info for order {$updated->order_number}.");
    }

    public function invoice(
        DirectOrder $order,
        OrderDocumentExporterFactory $exporterFactory,
    ): Response {
        return $exporterFactory->make('html_invoice')->export($order);
    }

    public function exportDispatch(
        Request $request,
        OrderDocumentExporterFactory $exporterFactory,
    ): Response {
        $query = $this->applyFilters(DirectOrder::query()->with('items'), $request);
        $orders = $query->orderByDesc('id')->limit(1000)->get();

        return $exporterFactory->make('courier_csv')->export($orders);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildIndexPayload(Request $request): array
    {
        $states = OrderStateFactory::allStates();
        $validStateKeys = array_map(fn ($s) => $s->key(), $states);
        $statusParam = (string) $request->query('status', 'all');
        $activeStatus = in_array($statusParam, array_merge($validStateKeys, ['all']), true)
            ? $statusParam
            : 'all';

        $orderTypeParam = (string) $request->query('order_type', 'all');
        $activeOrderType = in_array($orderTypeParam, ['wholesale', 'retail', 'sample_pack', 'all'], true)
            ? $orderTypeParam
            : 'all';

        $paymentStatusParam = (string) $request->query('payment_status', 'all');
        $activePaymentStatus = in_array($paymentStatusParam, array_merge(array_keys(DirectOrder::PAYMENT_STATUSES), ['all']), true)
            ? $paymentStatusParam
            : 'all';

        $searchTerm = trim((string) $request->query('q', ''));

        $orders = $this->applyFilters(
            DirectOrder::query()->with('items.product')->latest(),
            $request
        )
            ->paginate(20)
            ->withQueryString();

        $rawCounts = DirectOrder::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $counts = [];
        foreach ($validStateKeys as $k) {
            $counts[$k] = (int) ($rawCounts[$k] ?? 0);
        }

        $canSeeProfit = $request->user()?->roleProfile()?->can('commerce.manage') ?? false;
        $profitSummary = $canSeeProfit ? DirectCommerceWidget::computeProfitSummary30d() : null;

        return [
            'orders' => $orders,
            'states' => $states,
            'counts' => $counts,
            'activeStatus' => $activeStatus,
            'activeOrderType' => $activeOrderType,
            'activePaymentStatus' => $activePaymentStatus,
            'searchTerm' => $searchTerm,
            'paymentStatuses' => DirectOrder::PAYMENT_STATUSES,
            'profitSummary' => $profitSummary,
        ];
    }

    private function applyFilters(Builder $query, Request $request): Builder
    {
        $status = (string) $request->query('status', 'all');
        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $orderType = (string) $request->query('order_type', 'all');
        if (in_array($orderType, ['wholesale', 'retail', 'sample_pack'], true)) {
            $query->where('order_type', $orderType);
        }

        $paymentStatus = (string) $request->query('payment_status', 'all');
        if (array_key_exists($paymentStatus, DirectOrder::PAYMENT_STATUSES)) {
            $query->where('payment_status', $paymentStatus);
        }

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function (Builder $inner) use ($like): void {
                $inner->where('order_number', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('shop_name', 'like', $like)
                    ->orWhere('phone_whatsapp', 'like', $like)
                    ->orWhere('city', 'like', $like);
            });
        }

        return $query;
    }
}
