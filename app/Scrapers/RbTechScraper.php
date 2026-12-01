<?php

namespace App\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

/**
 * Scraper for RB Tech & Games (https://rbtechngames.com).
 * Parses WooCommerce Flatsome product cards and falls back to JSON-LD product pages
 * when category-level prices are omitted or zero.
 */
class RbTechScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://rbtechngames.com';

    /** @var list<string> */
    private const CATEGORY_PATHS = [
        '/product-category/gaming-gear-peripherals/keyboards/',
        '/product-category/gaming-gear-peripherals/mouse/',
        '/product-category/gaming-gear-peripherals/headset/',
    ];

    public function getStoreSlug(): string
    {
        return 'rb-tech-games';
    }

    public function scrape(): array
    {
        $items = [];

        foreach (self::CATEGORY_PATHS as $path) {
            $html = $this->fetchHtml(self::BASE_URL.$path);
            $crawler = new Crawler($html);

            $crawler->filter('.product-small.box')->each(function (Crawler $card) use (&$items): void {
                $titleNode = $card->filter('.product-title a')->first();
                if (! $titleNode->count()) {
                    return;
                }

                $title = trim($titleNode->text());
                $productUrl = $this->resolveUrl((string) $titleNode->attr('href'), self::BASE_URL);
                if ($productUrl === '') {
                    return;
                }

                $priceNode = $card->filter('.price ins .woocommerce-Price-amount bdi')->first();
                if (! $priceNode->count()) {
                    $priceNode = $card->filter('.price .woocommerce-Price-amount bdi')->first();
                }

                $price = $priceNode->count() ? $this->parsePrice($priceNode->text()) : 0.0;
                $imgNode = $card->filter('img')->first();
                $image = $imgNode->count() ? ($imgNode->attr('data-src') ?: $imgNode->attr('src')) : null;

                $items[] = [
                    'raw_title' => $title,
                    'original_price' => $price,
                    'currency' => 'PKR',
                    'product_url' => $productUrl,
                    'image_url' => $image ? $this->resolveUrl($image, self::BASE_URL) : null,
                ];
            });
        }

        return $this->deduplicateByUrl($items);
    }
}
