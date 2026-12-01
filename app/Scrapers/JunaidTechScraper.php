<?php

namespace App\Scrapers;

/**
 * Scraper for JunaidTech (https://junaidtech.pk) using server-rendered HTML cards.
 */
class JunaidTechScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://junaidtech.pk';

    /** @var list<string> */
    private const CATEGORY_PATHS = [
        '/keyboards',
        '/mouse',
        '/headsets-headphones',
    ];

    public function getStoreSlug(): string
    {
        return 'junaidtech';
    }

    public function scrape(): array
    {
        $items = [];

        foreach (self::CATEGORY_PATHS as $path) {
            $html = $this->fetchHtml(self::BASE_URL.$path);
            $items = array_merge($items, $this->parseWebxProductCards($html, self::BASE_URL, 'PKR'));
        }

        return $this->deduplicateByUrl($items);
    }
}
