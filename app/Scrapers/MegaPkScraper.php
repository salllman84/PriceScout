<?php

namespace App\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

/**
 * Scraper for Mega.pk (https://www.mega.pk) across mobiles, tablets, laptops, monitors, and components.
 */
class MegaPkScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://www.mega.pk';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'mobiles' => '/mobiles/',
        'tablets' => '/multimediatablets/',
        'laptops' => '/laptop-price-pakistan/',
        'monitors' => '/lcdledmonitor/',
        'cpus' => '/desktopprocessors/',
        'gpus' => '/desktopgraphiccards/',
        'ram' => '/desktopram/',
        'cases' => '/computercasing/',
        'laptop-accessories' => '/laptopaccessories/',
        'mobile-accessories' => [
            '/powerbank/',
            '/mobilecharger/',
            '/mobilecables/',
        ],
    ];

    public function getStoreSlug(): string
    {
        return 'mega-pk';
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

        $crawler->filter('.lap_thu_box')->each(function (Crawler $card) use (&$items, $category): void {
            if ($this->isOutOfStockCard($card)) {
                return;
            }

            $linkNode = $card->filter('#lap_name_div h3 a, h3 a')->first();
            $priceNode = $card->filter('.cat_price')->first();

            if (! $linkNode->count() || ! $priceNode->count()) {
                return;
            }

            $title = trim(preg_replace('/\s+/', ' ', $linkNode->text()) ?? '');
            $productUrl = $this->resolveUrl((string) $linkNode->attr('href'), self::BASE_URL);

            // Strip any struck-through ".was" price container before extracting current PKR price.
            $cleanPriceHtml = preg_replace(
                '/<div\b[^>]*\bclass="[^"]*\bwas\b[^"]*"[^>]*>.*?<\/div>/is',
                '',
                $priceNode->html('')
            ) ?? $priceNode->text();
            $price = $this->parsePrice(strip_tags($cleanPriceHtml));

            if ($title === '' || $productUrl === '' || $price <= 0) {
                return;
            }

            $image = $this->extractImageUrl($card->filter('.image img, img')->first());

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
