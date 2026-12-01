<?php

namespace App\Scrapers;

/**
 * Scraper for Czone (https://www.czone.com.pk) using server-rendered HTML cards.
 */
class CzoneScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://www.czone.com.pk';

    /** @var list<string> */
    private const CATEGORY_PATHS = [
        '/keyboard-pakistan-ppt.162.aspx',
        '/mouse-pakistan-ppt.95.aspx',
        '/headsets-headphones-mic-pakistan-ppt.175.aspx',
    ];

    public function getStoreSlug(): string
    {
        return 'czone';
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
