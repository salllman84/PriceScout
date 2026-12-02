<?php

namespace App\Domain\Monetization;

use App\Models\StoreListing;

/**
 * Fallback strategy appending PriceScout UTM referral tags to direct merchant URLs.
 */
class DefaultUtmReferralStrategy implements OutboundUrlStrategyInterface
{
    public function supports(StoreListing $listing): bool
    {
        return trim((string) $listing->product_url) !== '';
    }

    public function resolve(StoreListing $listing): string
    {
        $url = trim((string) $listing->product_url);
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

    public function channel(): string
    {
        return 'utm_referral';
    }
}
