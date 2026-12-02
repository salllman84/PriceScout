<?php

namespace App\Scrapers;

use App\Contracts\StoreScraperInterface;
use App\Domain\Scraping\HttpClientStrategyFactory;
use App\Domain\Scraping\HttpClientStrategyInterface;
use App\Domain\Scraping\HttpResponseDto;
use App\Domain\Scraping\StandardBrowserHttpStrategy;
use GuzzleHttp\Client;
use Illuminate\Support\Str;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Shared base class for all store scrapers providing strategy-backed HTTP requests,
 * polite delays, partial-failure resilience, price parsing, URL resolution,
 * and shared HTML / JSON-LD extraction helpers.
 */
abstract class BaseStoreScraper implements StoreScraperInterface
{
    protected Client $httpClient;

    protected ?HttpClientStrategyInterface $httpStrategy = null;

    /**
     * @var list<array{category: string, page: int, url: string, status: int, error: string}>
     */
    protected array $categoryWarnings = [];

    private bool $hasMadeRequest = false;

    private bool $customClientInjected = false;

    public function __construct(?Client $httpClient = null)
    {
        if ($httpClient !== null) {
            $this->httpClient = $httpClient;
            $this->customClientInjected = true;
            $this->httpStrategy = new StandardBrowserHttpStrategy($httpClient);
        } else {
            $this->httpClient = new Client([
                'timeout' => 20,
                'connect_timeout' => 10,
                'allow_redirects' => true,
            ]);
        }
    }

    /**
     * Inject the store-configured HTTP strategy (StandardBrowser vs. Proxy).
     */
    public function useHttpStrategy(HttpClientStrategyInterface $strategy): static
    {
        $this->httpStrategy = $strategy;

        return $this;
    }

    public function hasCustomClient(): bool
    {
        return $this->customClientInjected;
    }

    /**
     * Return per-category HTTP/parse diagnostics captured during the last run.
     *
     * @return list<array{category: string, page: int, url: string, status: int, error: string}>
     */
    public function getWarnings(): array
    {
        return $this->categoryWarnings;
    }

    public function formatDiagnosticsSummary(): ?string
    {
        if ($this->categoryWarnings === []) {
            return null;
        }

        $count = count($this->categoryWarnings);
        $lines = array_map(
            fn (array $w): string => "[{$w['category']} p{$w['page']}] {$w['error']}",
            array_slice($this->categoryWarnings, 0, 5)
        );

        $suffix = $count > 5 ? ' (+'.($count - 5).' more)' : '';

        return "{$count} category issue(s): ".implode(' | ', $lines).$suffix;
    }

    /**
     * Live dry-run URL probe for Admin Stores testing without writing to DB.
     *
     * @return array{
     *     url: string,
     *     strategy: string,
     *     status_code: int,
     *     duration_ms: int,
     *     page_title: ?string,
     *     error: ?string,
     *     items_found: int,
     *     sample_items: list<array<string, mixed>>
     * }
     */
    public function probeUrl(string $url, string $defaultCurrency = 'PKR'): array
    {
        $strategy = $this->resolveHttpStrategy();
        $options = $this->customClientInjected ? ['retry_delay_ms' => 0] : ['retry_delay_ms' => 150];
        $response = $strategy->get($url, $options);

        $pageTitle = null;
        if ($response->body !== '' && preg_match('/<title[^>]*>(.*?)<\/title>/is', $response->body, $m) === 1) {
            $cleanTitle = trim(preg_replace('/\s+/', ' ', strip_tags($m[1])) ?? '');
            $pageTitle = $cleanTitle !== '' ? Str::limit($cleanTitle, 140) : null;
        }

        $parsed = $response->isSuccessful() && $response->body !== ''
            ? $this->parseDryRunHtml($response->body, $url, $defaultCurrency)
            : [];

        return [
            'url' => $url,
            'strategy' => $strategy->strategyKey(),
            'status_code' => $response->statusCode,
            'duration_ms' => $response->durationMs,
            'page_title' => $pageTitle,
            'error' => $response->error,
            'items_found' => count($parsed),
            'sample_items' => array_slice($parsed, 0, 5),
        ];
    }

    /**
     * Fetch a response using the configured HTTP strategy without throwing raw exceptions.
     */
    protected function fetchResponse(string $url): HttpResponseDto
    {
        $this->applyPoliteDelay();

        $options = $this->customClientInjected ? ['retry_delay_ms' => 0] : [];

        return $this->resolveHttpStrategy()->get($url, $options);
    }

    /**
     * Fetch raw HTML from a URL via the active strategy.
     */
    protected function fetchHtml(string $url): string
    {
        $response = $this->fetchResponse($url);
        if (! $response->isSuccessful()) {
            throw new \RuntimeException($response->shortDiagnostic($url));
        }

        return $response->body;
    }

    /**
     * Fetch optional paginated HTML (page > 1), returning null if non-2xx.
     */
    protected function fetchOptionalHtml(string $url): ?string
    {
        $response = $this->fetchResponse($url);
        if (! $response->isSuccessful()) {
            return null;
        }

        return $response->body;
    }

    /**
     * Scrape a map of canonical categories -> paths across up to $maxPages pages each.
     * Isolates per-category failures so partial store catalogs succeed cleanly with diagnostics.
     *
     * @param  array<string, string|list<string>>  $categoryPaths
     * @param  callable(string, int): string  $urlBuilder
     * @param  callable(string, string): array<int, array<string, mixed>>  $pageParser
     * @return array<int, array<string, mixed>>
     */
    protected function scrapePaginatedCategories(
        array $categoryPaths,
        callable $urlBuilder,
        callable $pageParser,
        int $maxPages = 4,
    ): array {
        $this->categoryWarnings = [];
        $allItems = [];
        $failedPageOne = 0;

        foreach ($categoryPaths as $category => $paths) {
            foreach ((array) $paths as $path) {
                $seenInPath = [];

                for ($page = 1; $page <= $maxPages; $page++) {
                    $url = $urlBuilder($path, $page);
                    $response = $this->fetchResponse($url);

                    if (! $response->isSuccessful()) {
                        if ($page === 1) {
                            $failedPageOne++;
                            $this->categoryWarnings[] = [
                                'category' => (string) $category,
                                'page' => 1,
                                'url' => $url,
                                'status' => $response->statusCode,
                                'error' => $response->shortDiagnostic($url),
                            ];
                        } elseif ($response->statusCode !== 404) {
                            $this->categoryWarnings[] = [
                                'category' => (string) $category,
                                'page' => $page,
                                'url' => $url,
                                'status' => $response->statusCode,
                                'error' => $response->shortDiagnostic($url),
                            ];
                        }

                        break;
                    }

                    $pageItems = $pageParser($response->body, $category);
                    if ($pageItems === []) {
                        break;
                    }

                    $newInPage = 0;
                    foreach ($pageItems as $item) {
                        $itemUrl = $item['product_url'] ?? '';
                        if ($itemUrl !== '' && ! isset($seenInPath[$itemUrl])) {
                            $seenInPath[$itemUrl] = true;
                            $allItems[] = $item;
                            $newInPage++;
                        }
                    }

                    // Stop if the store returned duplicate page-1 items on ?page=N.
                    if ($newInPage === 0) {
                        break;
                    }
                }
            }
        }

        if ($failedPageOne > 0 && $allItems === []) {
            throw new \RuntimeException($this->formatDiagnosticsSummary() ?? 'All category scrapes failed.');
        }

        return $this->deduplicateByUrl($allItems);
    }

    /**
     * Auto-extract sample items for Dry-Run URL testing across supported storefront patterns.
     *
     * @return list<array<string, mixed>>
     */
    protected function parseDryRunHtml(string $html, string $url, string $defaultCurrency): array
    {
        $parts = parse_url($url);
        $baseUrl = isset($parts['scheme'], $parts['host'])
            ? $parts['scheme'].'://'.$parts['host']
            : $url;

        $jsonLd = $this->extractJsonLdItemListProducts($html, $baseUrl, $defaultCurrency);
        if ($jsonLd !== []) {
            return array_values($jsonLd);
        }

        $webx = $this->parseWebxProductCards($html, $baseUrl, $defaultCurrency);
        if ($webx !== []) {
            return array_values($webx);
        }

        $magento = $this->parseMagentoCards($html, $baseUrl, $defaultCurrency);
        if ($magento !== []) {
            return array_values($magento);
        }

        $woo = $this->parseWooCommerceCards(
            $html,
            $baseUrl,
            $defaultCurrency,
            '.product-grid-item, .product-small, li.product',
            '.wd-entities-title a, .woocommerce-loop-product__title, .name a',
            'a'
        );

        return array_values($woo);
    }

    private function resolveHttpStrategy(): HttpClientStrategyInterface
    {
        if ($this->httpStrategy !== null) {
            return $this->httpStrategy;
        }

        if (function_exists('app') && app()->bound(HttpClientStrategyFactory::class)) {
            $this->httpStrategy = app(HttpClientStrategyFactory::class)->forStore(null);
        } else {
            $this->httpStrategy = new StandardBrowserHttpStrategy();
        }

        return $this->httpStrategy;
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
     * @return array<int, array<string, mixed>>
     */
    protected function parseWebxProductCards(
        string $html,
        string $baseUrl,
        string $currency,
        ?string $category = null,
    ): array {
        $crawler = new Crawler($html);
        $items = [];

        $crawler->filter('.product-card-2')->each(function (Crawler $card) use (&$items, $baseUrl, $currency, $category): void {
            if ($this->isOutOfStockCard($card)) {
                return;
            }

            $titleNode = $card->filter('.product-title')->first();
            $priceNode = $card->filter('.product-price')->first();
            $imgNode = $card->filter('img.media-item')->first();

            if (! $titleNode->count() || ! $priceNode->count()) {
                return;
            }

            $title = trim($titleNode->text());
            $href = (string) $titleNode->attr('href');
            $price = $this->parsePrice($priceNode->text());
            $image = $this->extractImageUrl($imgNode);

            $items[] = [
                'raw_title' => $title,
                'category' => $category,
                'original_price' => $price,
                'currency' => $currency,
                'product_url' => $this->resolveUrl($href, $baseUrl),
                'image_url' => $image ? $this->resolveUrl($image, $baseUrl) : null,
            ];
        });

        return $items;
    }

    /**
     * Parse product cards from WooCommerce-powered storefronts (WoodMart, Flatsome, Storefront).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function parseWooCommerceCards(
        string $html,
        string $baseUrl,
        string $currency,
        string $cardSelector,
        string $titleSelector,
        string $linkSelector,
        ?string $category = null,
    ): array {
        $crawler = new Crawler($html);
        $items = [];

        $crawler->filter($cardSelector)->each(function (Crawler $card) use (
            &$items,
            $baseUrl,
            $currency,
            $titleSelector,
            $linkSelector,
            $category,
        ): void {
            if ($this->isOutOfStockCard($card)) {
                return;
            }

            $titleNode = $card->filter($titleSelector)->first();
            $linkNode = $card->filter($linkSelector)->first();

            if (! $titleNode->count() || ! $linkNode->count()) {
                return;
            }

            $title = trim($titleNode->text());
            $productUrl = $this->resolveUrl((string) $linkNode->attr('href'), $baseUrl);
            if ($title === '' || $productUrl === '') {
                return;
            }

            $priceNode = $card->filter('.price ins .woocommerce-Price-amount bdi')->first();
            if (! $priceNode->count()) {
                $priceNode = $card->filter('.price .woocommerce-Price-amount bdi')->first();
            }

            $price = $priceNode->count() ? $this->parsePrice($priceNode->text()) : 0.0;
            $image = $this->extractImageUrl($card->filter('img')->first());

            $items[] = [
                'raw_title' => $title,
                'category' => $category,
                'original_price' => $price,
                'currency' => $currency,
                'product_url' => $productUrl,
                'image_url' => $image ? $this->resolveUrl($image, $baseUrl) : null,
            ];
        });

        return $items;
    }

    /**
     * Parse product cards from Magento 2 storefronts (e.g. Paklap, Shophive).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function parseMagentoCards(
        string $html,
        string $baseUrl,
        string $currency,
        ?string $category = null,
    ): array {
        $crawler = new Crawler($html);
        $items = [];

        $crawler->filter('.product-item')->each(function (Crawler $card) use (&$items, $baseUrl, $currency, $category): void {
            if ($this->isOutOfStockCard($card)) {
                return;
            }

            $linkNode = $card->filter('.product-item-link')->first();
            if (! $linkNode->count()) {
                return;
            }

            $title = trim(preg_replace('/\s+/', ' ', $linkNode->text()) ?? '');
            $productUrl = $this->resolveUrl((string) $linkNode->attr('href'), $baseUrl);
            if ($title === '' || $productUrl === '') {
                return;
            }

            $priceNode = $card->filter('.special-price .price, .price-final_price .price, .price')->first();
            $price = $priceNode->count() ? $this->parsePrice($priceNode->text()) : 0.0;
            $image = $this->extractImageUrl($card->filter('img.product-image-photo, img')->first());

            $items[] = [
                'raw_title' => $title,
                'category' => $category,
                'original_price' => $price,
                'currency' => $currency,
                'product_url' => $productUrl,
                'image_url' => $image ? $this->resolveUrl($image, $baseUrl) : null,
            ];
        });

        return $items;
    }

    /**
     * Extract product listings from JSON-LD ItemList blocks (top-level or inside @graph).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function extractJsonLdItemListProducts(
        string $html,
        string $baseUrl,
        string $defaultCurrency,
        ?string $category = null,
    ): array {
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

                    $availability = (string) ($offers['availability'] ?? '');
                    if ($availability !== '' && preg_match('/OutOfStock|SoldOut|Discontinued/i', $availability) === 1) {
                        continue;
                    }

                    $image = $product['image'] ?? null;
                    if (is_array($image)) {
                        $image = $image[0] ?? ($image['url'] ?? null);
                    }

                    $items[] = [
                        'raw_title' => trim((string) ($product['name'] ?? '')),
                        'category' => $category,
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

    /**
     * Detect common out-of-stock classes, badges, or labels inside a product card.
     */
    protected function isOutOfStockCard(Crawler $card): bool
    {
        $cardClasses = strtolower((string) $card->attr('class'));
        if (preg_match('/\b(outofstock|out-of-stock|sold-out|oos)\b/', $cardClasses) === 1) {
            return true;
        }

        if ($card->filter('.out-of-stock, .sold-out, .stock.unavailable, .stock-out, .oos, .product-status-out-of-stock')->count() > 0) {
            return true;
        }

        return preg_match('/\b(out\s+of\s+stock|sold\s+out)\b/i', $card->text()) === 1;
    }

    /**
     * Extract a real image URL, skipping lazy-loader placeholder SVGs.
     */
    protected function extractImageUrl(Crawler $imgNode): ?string
    {
        if (! $imgNode->count()) {
            return null;
        }

        foreach (['data-src', 'data-lazy-src', 'data-original', 'src'] as $attr) {
            $candidate = trim((string) $imgNode->attr($attr));
            if (
                $candidate !== ''
                && ! str_contains($candidate, 'lazy.svg')
                && ! str_starts_with($candidate, 'data:')
            ) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Insert a polite 0.35–0.60 second delay between consecutive HTTP requests.
     */
    private function applyPoliteDelay(): void
    {
        if ($this->hasMadeRequest) {
            usleep(random_int(350000, 600000));
        }

        $this->hasMadeRequest = true;
    }
}
