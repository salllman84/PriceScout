<?php

namespace App\Domain\Widgets;

use App\Models\DirectOrder;
use App\Models\DirectOrderItem;
use App\Models\DirectProduct;
use Illuminate\Support\Facades\DB;

/**
 * 10th polymorphic Open/Closed dashboard widget surfacing direct cable fulfillment queues,
 * 30d sales volume/revenue, and low-stock SKUs using scalar queries.
 */
class DirectCommerceWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'direct_commerce';
    }

    public function title(): string
    {
        return 'Direct Cables & Fulfillment';
    }

    public function requiredPermission(): string
    {
        return 'commerce.orders.view';
    }

    public function priority(): int
    {
        return 15;
    }

    public function domain(): string
    {
        return self::DOMAIN_IN_STORE;
    }

    public function resolveData(): array
    {
        $cutoff = now()->subDays(30);

        $pendingOrders = (int) DirectOrder::query()
            ->where('status', DirectOrder::STATUS_PENDING)
            ->count();

        $inProgressOrders = (int) DirectOrder::query()
            ->whereIn('status', [DirectOrder::STATUS_CONFIRMED, DirectOrder::STATUS_PACKING])
            ->count();

        $sold30dUnits = (int) DB::table('direct_order_items as doi')
            ->join('direct_orders as do', 'do.id', '=', 'doi.direct_order_id')
            ->where('do.status', '!=', DirectOrder::STATUS_CANCELLED)
            ->where('do.created_at', '>=', $cutoff)
            ->sum('doi.quantity');

        $revenue30dPkr = (int) DirectOrder::query()
            ->where('status', '!=', DirectOrder::STATUS_CANCELLED)
            ->where('created_at', '>=', $cutoff)
            ->sum('total_pkr');

        $lowStockSkus = DirectProduct::query()
            ->where('is_active', true)
            ->whereColumn('stock_qty', '<=', 'low_stock_threshold')
            ->orderBy('stock_qty')
            ->limit(5)
            ->get(['sku', 'title', 'stock_qty', 'low_stock_threshold'])
            ->map(fn (DirectProduct $p): array => [
                'sku' => (string) $p->sku,
                'title' => (string) $p->title,
                'stock_qty' => (int) $p->stock_qty,
                'low_stock_threshold' => (int) $p->low_stock_threshold,
            ])
            ->all();

        return [
            'pending_orders' => $pendingOrders,
            'in_progress_orders' => $inProgressOrders,
            'sold_30d_units' => $sold30dUnits,
            'revenue_30d_pkr' => $revenue30dPkr,
            'low_stock_skus' => $lowStockSkus,
        ];
    }

    public function view(): string
    {
        return 'admin.widgets.direct-commerce';
    }
}
