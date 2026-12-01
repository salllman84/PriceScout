<?php

namespace App\Scrapers;

/**
 * Scraper for Czone (https://www.czone.com.pk) across computer accessory categories.
 */
class CzoneScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://www.czone.com.pk';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'keyboards' => '/keyboard-pakistan-ppt.162.aspx',
        'mice' => '/mouse-pakistan-ppt.95.aspx',
        'headsets' => '/headsets-headphones-mic-pakistan-ppt.175.aspx',
        'speakers' => '/speakers-pakistan-ppt.97.aspx',
        'mousepads' => '/peripherals-misc-mouse-pads-wrist-rests-pakistan-pt.284.aspx',
        'cables-hubs' => [
            '/peripherals-misc-adapters-converters-usb-hub-chargers-pakistan-pt.436.aspx',
            '/peripherals-misc-cables-pakistan-pt.396.aspx',
        ],
    ];

    public function getStoreSlug(): string
    {
        return 'czone';
    }

    public function scrape(): array
    {
        return $this->scrapePaginatedCategories(
            self::CATEGORY_PATHS,
            fn (string $path, int $page): string => self::BASE_URL.$path.($page > 1 ? "?page={$page}" : ''),
            fn (string $html, string $category): array => $this->parseWebxProductCards($html, self::BASE_URL, 'PKR', $category),
            maxPages: 4,
        );
    }
}
