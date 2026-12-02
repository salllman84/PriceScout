<?php

namespace App\Http\Controllers;

use App\Domain\Webhooks\WebhookDispatcherService;
use App\Models\PriceReport;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Handles lightweight, no-login shopper reports flagging wrong prices,
 * out-of-stock listings, or broken store links on SEO product pages.
 */
class PriceReportController extends Controller
{
    public function store(
        Request $request,
        string $slug,
        WebhookDispatcherService $webhookDispatcher,
    ): RedirectResponse {
        $product = Product::query()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'issue_type' => ['required', 'string', Rule::in(array_keys(PriceReport::ISSUE_TYPES))],
            'store_listing_id' => [
                'nullable',
                'integer',
                Rule::exists('store_listings', 'id')->where('product_id', $product->id),
            ],
            'details' => ['nullable', 'string', 'max:500'],
        ]);

        $report = PriceReport::query()->create([
            'product_id' => $product->id,
            'store_listing_id' => $validated['store_listing_id'] ?? null,
            'issue_type' => $validated['issue_type'],
            'details' => filled($validated['details'] ?? null) ? trim((string) $validated['details']) : null,
            'reporter_ip' => $request->ip(),
            'status' => PriceReport::STATUS_OPEN,
        ]);

        $webhookDispatcher->dispatch('report.created', [
            'report_id' => $report->id,
            'product' => $product->displayTitle(),
            'product_slug' => $product->slug,
            'issue_type' => $report->issue_type,
            'summary' => "New {$report->issue_type} report on {$product->displayTitle()}",
        ]);

        return redirect()
            ->route('product.show', $product->slug)
            ->with('report_submitted', 'Thank you! Our team has received your report and will review this listing.');
    }
}
