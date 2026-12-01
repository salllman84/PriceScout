<?php

namespace App\Scrapers;

use App\Contracts\StoreScraperInterface;
use GuzzleHttp\Client;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Shared base class for all store scrapers providing Guzzle HTTP setup,
 * polite request delays, price parsing, URL resolution, and JSON-LD extraction.
 */
abstract class BaseStoreScraper implements StoreScraperInterface
{
    protected Client $httpClient;

    private bool $hasMadeRequest = false;

    public function __construct(?Client $httpClient = null)
    {
        $this->httpClient = $httpClient ?? new Client([
            'timeout' => 20,
            'connect_timeout' => 10,
            'allow_redirects' => true,
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.9',
            ],
        ]);
    }

    /**
     * Fetch raw HTML from a URL with a polite 1-2 second delay between requests.
     */
    protected function fetchHtml(string $url): string
    {
        if ($this->hasMadeRequest) {
            usleep(random_int(1000000, 1800000));
        }

        $this->hasMadeRequest = true;
        $response = $this->httpClient->get($url);

        return (string) $response->getBody();
    }

    /**
     * Extract and decode all JSON-LD blocks from an HTML document.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function extractJsonLd(string $html): array
    {
        $crawler = new Crawler($html);
        $blocks = [];

        $crawler->filter('script[type="application/ld+json"]')->each(function (Crawler $node) use (&$blocks): void {
            $raw = trim($node->text());
            if ($raw === '') {
                return;
            }

            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $blocks[] = $decoded;
            }
        });

        return $blocks;
    }

    /**
     * Parse a formatted price string (e.g. "Rs. 12,500", "£89.99") into a float.
     * Returns 0.0 if no valid positive number can be extracted.
     */
    protected function parsePrice(string|int|float|null $rawPrice): float
    {
        if ($rawPrice === null) {
            return 0.0;
        }

        if (is_int($rawPrice) || is_float($rawPrice)) {
            return max(0.0, (float) $rawPrice);
        }

        if (preg_match('/\d[\d,]*(?:\.\d+)?/', $rawPrice, $matches) !== 1) {
            return 0.0;
        }

        return (float) str_replace(',', '', $matches[0]);
    }

    /**
     * Resolve a potentially relative URL against the store's base URL.
     */
    protected function resolveUrl(string $url, string $baseUrl): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        if (str_starts_with($url, '//')) {
            return 'https:'.$url;
        }

        return rtrim($baseUrl, '/').'/'.ltrim($url, '/');
    }

    /**
     * Parse product cards from Webx-powered storefronts (e.g. Czone, JunaidTech).
     *
     * @return array<int, array{
     *     raw_title: string,
     *     original_price: float,
     *     currency: string,
     *     product_url: string,
     *     image_url: ?string
     * }>
     */
    protected function parseWebxProductCards(string $html, string $baseUrl, string $currency): array
    {
        $crawler = new Crawler($html);
        $items = [];

        $crawler->filter('.product-card-2')->each(function (Crawler $card) use (&$items, $baseUrl, $currency): void {
            $titleNode = $card->filter('.product-title')->first();
            $priceNode = $card->filter('.product-price')->first();
            $imgNode = $card->filter('img.media-item')->first();

            if (! $titleNode->count() || ! $priceNode->count()) {
                return;
            }

            $title = trim($titleNode->text());
            $href = (string) $titleNode->attr('href');
            $price = $this->parsePrice($priceNode->text());
            $image = $imgNode->count() ? ($imgNode->attr('data-src') ?: $imgNode->attr('src')) : null;

            $items[] = [
                'raw_title' => $title,
                'original_price' => $price,
                'currency' => $currency,
                'product_url' => $this->resolveUrl($href, $baseUrl),
                'image_url' => $image ? $this->resolveUrl($image, $baseUrl) : null,
            ];
        });

        return $items;
    }

    /**
     * Extract product listings from JSON-LD ItemList blocks (top-level or inside @graph).
     *
     * @return array<int, array{
     *     raw_title: string,
     *     original_price: float,
     *     currency: string,
     *     product_url: string,
     *     image_url: ?string
     * }>
     */
    protected function extractJsonLdItemListProducts(string $html, string $baseUrl, string $defaultCurrency): array
    {
        $items = [];

        foreach ($this->extractJsonLd($html) as $block) {
            $candidates = [$block];
            if (isset($block['@graph']) && is_array($block['@graph'])) {
                $candidates = array_merge($candidates, $block['@graph']);
            }

            foreach ($candidates as $node) {
                if (! is_array($node) || ($node['@type'] ?? null) !== 'ItemList') {
                    continue;
                }

                foreach ($node['itemListElement'] ?? [] as $listItem) {
                    $product = $listItem['item'] ?? $listItem;
                    if (! is_array($product) || ($product['@type'] ?? null) !== 'Product') {
                        continue;
                    }

                    $offers = $product['offers'] ?? [];
                    if (isset($offers[0]) && is_array($offers[0])) {
                        $offers = $offers[0];
                    }

                    $image = $product['image'] ?? null;
                    if (is_array($image)) {
                        $image = $image[0] ?? ($image['url'] ?? null);
                    }

                    $items[] = [
                        'raw_title' => trim((string) ($product['name'] ?? '')),
                        'original_price' => $this->parsePrice($offers['price'] ?? ($offers['lowPrice'] ?? 0)),
                        'currency' => strtoupper((string) ($offers['priceCurrency'] ?? $defaultCurrency)),
                        'product_url' => $this->resolveUrl((string) ($product['url'] ?? ($offers['url'] ?? '')), $baseUrl),
                        'image_url' => is_string($image) ? $this->resolveUrl($image, $baseUrl) : null,
                    ];
                }
            }
        }

        return $items;
    }

    /**
     * Deduplicate scraped items by product_url while preserving order.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function deduplicateByUrl(array $items): array
    {
        $unique = [];
        foreach ($items as $item) {
            $url = $item['product_url'] ?? '';
            if ($url !== '' && ! isset($unique[$url])) {
                $unique[$url] = $item;
            }
        }

        return array_values($unique);
    }
}
