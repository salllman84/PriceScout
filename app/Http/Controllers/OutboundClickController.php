<?php

namespace App\Http\Controllers;

use App\Models\OutboundClickEvent;
use App\Models\StoreListing;
use Illuminate\Http\RedirectResponse;

/**
 * Tracks outbound store clicks (listing counter + time-series event log),
 * applies per-listing custom affiliate links or store affiliate templates,
 * and falls back cleanly to UTM referral parameters.
 */
class OutboundClickController extends Controller
{
    public function __invoke(StoreListing $listing): RedirectResponse
    {
        $url = trim((string) $listing->product_url);
        abort_unless($url !== '' && preg_match('/^https?:\/\//i', $url) === 1, 404);

        $listing->loadMissing('store:id,slug,name,affiliate_url_template');
        $listing->increment('outbound_clicks');

        OutboundClickEvent::query()->create([
            'store_listing_id' => $listing->id,
            'store_id' => $listing->store_id,
            'product_id' => $listing->product_id,
            'clicked_at' => now(),
        ]);

        // Priority 1: per-listing custom affiliate URL override.
        $customUrl = $this->resolveTemplate((string) ($listing->custom_affiliate_url ?? ''), $url);
        if ($customUrl !== null) {
            return redirect()->away($customUrl);
        }

        // Priority 2: store-level affiliate URL template.
        $storeTemplateUrl = $this->resolveTemplate((string) ($listing->store?->affiliate_url_template ?? ''), $url);
        if ($storeTemplateUrl !== null) {
            return redirect()->away($storeTemplateUrl);
        }

        // Priority 3: direct merchant URL with PriceScout UTM referral parameters.
        return redirect()->away($this->appendUtmParams($url));
    }

    private function resolveTemplate(string $template, string $destinationUrl): ?string
    {
        $trimmed = trim($template);
        if ($trimmed === '' || preg_match('/^https?:\/\//i', $trimmed) !== 1) {
            return null;
        }

        $resolved = strtr($trimmed, [
            '{encoded_url}' => rawurlencode($destinationUrl),
            '{url}' => $destinationUrl,
        ]);

        return preg_match('/^https?:\/\//i', $resolved) === 1 ? $resolved : null;
    }

    /**
     * Append PriceScout referral UTM tags while preserving existing query parameters and fragments.
     */
    private function appendUtmParams(string $url): string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return $url;
        }

        $queryParams = [];
        if (! empty($parts['query'])) {
            parse_str($parts['query'], $queryParams);
        }

        $queryParams['utm_source'] = 'pricescout';
        $queryParams['utm_medium'] = 'referral';

        $rebuilt = $parts['scheme'].'://';
        if (! empty($parts['user'])) {
            $rebuilt .= $parts['user'];
            if (! empty($parts['pass'])) {
                $rebuilt .= ':'.$parts['pass'];
            }
            $rebuilt .= '@';
        }

        $rebuilt .= $parts['host'];
        if (! empty($parts['port'])) {
            $rebuilt .= ':'.$parts['port'];
        }

        $rebuilt .= $parts['path'] ?? '';
        $rebuilt .= '?'.http_build_query($queryParams);

        if (! empty($parts['fragment'])) {
            $rebuilt .= '#'.$parts['fragment'];
        }

        return $rebuilt;
    }
}
