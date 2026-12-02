<?php

namespace App\Domain\Alerts;

use App\Domain\Webhooks\WebhookDispatcherService;
use App\Models\PriceAlert;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Evaluates active zero-account price alerts in batch against products.current_min_price_pkr,
 * mails triggered notices gracefully, and marks alerts triggered in chunked SQL updates.
 */
class PriceAlertEvaluatorService
{
    public function __construct(
        private readonly ?WebhookDispatcherService $webhookDispatcher = null,
    ) {}

    /**
     * @return array{checked: int, triggered: int, errors: int}
     */
    public function evaluate(): array
    {
        $matchingAlerts = PriceAlert::query()
            ->select('price_alerts.*')
            ->join('products', 'products.id', '=', 'price_alerts.product_id')
            ->where('price_alerts.status', PriceAlert::STATUS_ACTIVE)
            ->whereNotNull('products.current_min_price_pkr')
            ->whereColumn('products.current_min_price_pkr', '<=', 'price_alerts.target_price_pkr')
            ->with([
                'product:id,slug,normalized_title,brand,model_number,current_min_price_pkr',
                'product.listings' => fn ($q) => $q
                    ->where('is_active', true)
                    ->with('store:id,name')
                    ->orderBy('normalized_price_pkr', 'asc'),
            ])
            ->get();

        if ($matchingAlerts->isEmpty()) {
            return ['checked' => 0, 'triggered' => 0, 'errors' => 0];
        }

        $triggeredCount = 0;
        $errorCount = 0;
        $now = now();
        /** @var array<int, list<int>> $triggeredIdsByPrice */
        $triggeredIdsByPrice = [];

        foreach ($matchingAlerts as $alert) {
            $product = $alert->product;
            if ($product === null || $product->current_min_price_pkr === null) {
                continue;
            }

            $currentMin = (int) round((float) $product->current_min_price_pkr);
            $cheapestStore = $product->listings->first()?->store?->name ?? 'a verified PriceScout store';

            try {
                Mail::to($alert->email)->send(new PriceDropAlertMail(
                    alert: $alert,
                    currentMinPricePkr: $currentMin,
                    cheapestStoreName: $cheapestStore,
                ));
            } catch (Throwable) {
                $errorCount++;
                // Gracefully continue so scrape/match runs never fail due to mail transport issues.
            }

            $triggeredIdsByPrice[$currentMin][] = (int) $alert->id;
            $triggeredCount++;
        }

        // Batch-update triggered alerts by price bucket to minimize remote DB round-trips.
        foreach ($triggeredIdsByPrice as $triggeredPrice => $ids) {
            foreach (array_chunk($ids, 200) as $chunk) {
                PriceAlert::query()
                    ->whereIn('id', $chunk)
                    ->update([
                        'status' => PriceAlert::STATUS_TRIGGERED,
                        'triggered_at' => $now,
                        'triggered_price_pkr' => $triggeredPrice,
                        'updated_at' => $now,
                    ]);
            }
        }

        if ($triggeredCount > 0) {
            ($this->webhookDispatcher ?? app(WebhookDispatcherService::class))->dispatch('price.alert_triggered', [
                'triggered_count' => $triggeredCount,
                'errors' => $errorCount,
                'summary' => "{$triggeredCount} shopper price drop alert(s) triggered.",
            ]);
        }

        return [
            'checked' => $matchingAlerts->count(),
            'triggered' => $triggeredCount,
            'errors' => $errorCount,
        ];
    }
}
