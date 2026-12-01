<?php

namespace App\Scrapers;

/**
 * Scraper for ZAH Computers (https://zahcomputers.pk) using JSON-LD ItemList data.
 */
class ZahComputersScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://zahcomputers.pk';

    /** @var list<string> */
    private const CATEGORY_PATHS = [
        '/category/keyboards',
        '/category/mouse',
        '/category/headphones-earphones',
    ];

    public function getStoreSlug(): string
    {
        return 'zah-computers';
    }

    public function scrape(): array
    {
        $items = [];

        foreach (self::CATEGORY_PATHS as $path) {
            $html = $this->fetchHtml(self::BASE_URL.$path);
            $items = array_merge($items, $this->extractJsonLdItemListProducts($html, self::BASE_URL, 'PKR'));
        }

        return $this->deduplicateByUrl($items);
    }
}
