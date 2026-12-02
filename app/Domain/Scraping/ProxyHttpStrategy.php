<?php

namespace App\Domain\Scraping;

use GuzzleHttp\Client;

/**
 * Optional HTTP proxy strategy routing store requests through SCRAPER_PROXY_URL
 * so Cloudflare/region-gated storefronts remain reachable from US cloud runners.
 */
class ProxyHttpStrategy extends StandardBrowserHttpStrategy
{
    public function __construct(
        private readonly string $proxyUrl,
        ?Client $client = null,
        int $defaultTimeoutSeconds = 25,
        int $defaultConnectTimeoutSeconds = 12,
    ) {
        parent::__construct($client, $defaultTimeoutSeconds, $defaultConnectTimeoutSeconds);
    }

    public function strategyKey(): string
    {
        return 'proxy';
    }

    protected function usesProxy(): bool
    {
        return true;
    }

    protected function strategyTransportOptions(): array
    {
        return [
            'proxy' => $this->proxyUrl,
        ];
    }
}
