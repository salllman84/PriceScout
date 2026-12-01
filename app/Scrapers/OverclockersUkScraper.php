<?php

namespace App\Scrapers;

/**
 * Scraper for Overclockers UK (https://www.overclockers.co.uk) using JSON-LD ItemList data (GBP).
 */
class OverclockersUkScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://www.overclockers.co.uk';

    /** @var list<string> */
    private const CATEGORY_PATHS = [
        '/peripherals/keyboards',
        '/peripherals/mice',
        '/peripherals/audio/headsets',
    ];

    public function getStoreSlug(): string
    {
        return 'overclockers-uk';
    }

    public function scrape(): array
    {
        $items = [];

        foreach (self::CATEGORY_PATHS as $path) {
            $html = $this->fetchHtml(self::BASE_URL.$path);
            $items = array_merge($items, $this->extractJsonLdItemListProducts($html, self::BASE_URL, 'GBP'));
        }

        return $this->deduplicateByUrl($items);
    }
}
