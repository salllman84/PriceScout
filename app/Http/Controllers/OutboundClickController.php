<?php

namespace App\Http\Controllers;

use App\Models\StoreListing;
use Illuminate\Http\RedirectResponse;

/**
 * Tracks outbound store referral clicks, attaches UTM referral attribution,
 * and redirects cleanly to the merchant's direct product page.
 */
class OutboundClickController extends Controller
{
    public function __invoke(StoreListing $listing): RedirectResponse
    {
        $url = trim((string) $listing->product_url);
        abort_unless($url !== '' && preg_match('/^https?:\/\//i', $url) === 1, 404);

        $listing->increment('outbound_clicks');

        return redirect()->away($this->appendUtmParams($url));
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
