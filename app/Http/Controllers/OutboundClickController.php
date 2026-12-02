<?php

namespace App\Http\Controllers;

use App\Domain\Monetization\BotClickFilter;
use App\Domain\Monetization\OutboundClickResolver;
use App\Models\OutboundClickEvent;
use App\Models\StoreListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Tracks outbound store clicks via BotClickFilter quality classification and
 * redirects seamlessly using OutboundClickResolver's prioritized strategy chain.
 */
class OutboundClickController extends Controller
{
    public function __construct(
        private readonly OutboundClickResolver $resolver,
        private readonly BotClickFilter $botFilter,
    ) {}

    public function __invoke(Request $request, StoreListing $listing): RedirectResponse
    {
        $url = trim((string) $listing->product_url);
        abort_unless($url !== '' && preg_match('/^https?:\/\//i', $url) === 1, 404);

        $listing->loadMissing('store:id,slug,name,affiliate_url_template');

        $quality = $this->botFilter->evaluate($request, $listing);
        $resolved = $this->resolver->resolveOutcome($listing);

        if ($quality['is_valid_billable']) {
            $listing->increment('outbound_clicks');
        }

        OutboundClickEvent::query()->create([
            'store_listing_id' => $listing->id,
            'store_id' => $listing->store_id,
            'product_id' => $listing->product_id,
            'channel' => $resolved['channel'],
            'is_valid_billable' => $quality['is_valid_billable'],
            'filter_reason' => $quality['filter_reason'],
            'ip_hash' => $quality['ip_hash'],
            'clicked_at' => now(),
        ]);

        return redirect()->away($resolved['url']);
    }
}
