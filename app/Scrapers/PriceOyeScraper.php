<?php

namespace App\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

/**
 * Scraper for PriceOye (https://priceoye.pk) across mobiles, tablets, laptops, and accessories.
 */
class PriceOyeScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://priceoye.pk';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'mobiles' => '/mobiles',
        'tablets' => '/tablets',
        'laptops' => '/laptops',
        'headsets' => '/wireless-earbuds',
        'speakers' => '/bluetooth-speakers',
        'mobile-accessories' => [
            '/power-banks',
            '/mobile-chargers',
        ],
    ];

    public function getStoreSlug(): string
    {
        return 'priceoye';
    }

    public function scrape(): array
    {
        return $this->scrapePaginatedCategories(
            self::CATEGORY_PATHS,
            fn (string $path, int $page): string => self::BASE_URL.$path.($page > 1 ? "?page={$page}" : ''),
            fn (string $html, string $category): array => $this->parseCards($html, $category),
            maxPages: 3,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseCards(string $html, string $category): array
    {
        $crawler = new Crawler($html);
        $items = [];

        $crawler->filter('.productBox')->each(function (Crawler $card) use (&$items, $category): void {
            if ($this->isOutOfStockCard($card)) {
                return;
            }

            $titleNode = $card->filter('.p-title')->first();
            $linkNode = $card->filter('a')->first();
            $priceNode = $card->filter('.price-box')->first();

            if (! $titleNode->count() || ! $linkNode->count() || ! $priceNode->count()) {
                return;
            }

            $title = trim(preg_replace('/\s+/', ' ', $titleNode->text()) ?? '');
            $productUrl = $this->resolveUrl((string) $linkNode->attr('href'), self::BASE_URL);
            $price = $this->parsePrice($priceNode->text());

            if ($title === '' || $productUrl === '' || $price <= 0) {
                return;
            }

            $image = $this->extractImageUrl($card->filter('img.product-thumbnail, img')->first());

            $items[] = [
                'raw_title' => $title,
                'category' => $category,
                'original_price' => $price,
                'currency' => 'PKR',
                'product_url' => $productUrl,
                'image_url' => $image ? $this->resolveUrl($image, self::BASE_URL) : null,
            ];
        });

        return $items;
    }
}
