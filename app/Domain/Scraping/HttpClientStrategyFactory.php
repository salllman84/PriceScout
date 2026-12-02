<?php

namespace App\Domain\Scraping;

use App\Models\Store;

/**
 * Selects the appropriate HTTP strategy for a store based on stores.use_proxy
 * and the environment-configured SCRAPER_PROXY_URL endpoint.
 */
class HttpClientStrategyFactory
{
    public function forStore(?Store $store = null): HttpClientStrategyInterface
    {
        $timeout = max(5, (int) config('services.scraper.timeout', 20));
        $connectTimeout = max(3, (int) config('services.scraper.connect_timeout', 10));
        $proxyUrl = trim((string) config('services.scraper.proxy_url', ''));

        if ($store !== null && (bool) $store->use_proxy && $proxyUrl !== '') {
            return new ProxyHttpStrategy(
                proxyUrl: $proxyUrl,
                defaultTimeoutSeconds: $timeout,
                defaultConnectTimeoutSeconds: $connectTimeout,
            );
        }

        return new StandardBrowserHttpStrategy(
            defaultTimeoutSeconds: $timeout,
            defaultConnectTimeoutSeconds: $connectTimeout,
        );
    }
}
