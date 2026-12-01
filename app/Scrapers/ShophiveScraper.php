<?php

namespace App\Scrapers;

/**
 * Scraper for Shophive (https://www.shophive.com) using Magento 2 product cards.
 */
class ShophiveScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://www.shophive.com';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'mobiles' => [
            '/apple/iphone',
            '/mobile-phones',
        ],
        'tablets' => [
            '/apple/ipad',
            '/tablets',
        ],
        'laptops' => [
            '/laptops-computers/laptops',
            '/apple/mac',
        ],
        'laptop-accessories' => '/laptops-computers/laptop-accessories',
        'mobile-accessories' => '/more/mobile-accessories',
    ];

    public function getStoreSlug(): string
    {
        return 'shophive';
    }

    public function scrape(): array
    {
        return $this->scrapePaginatedCategories(
            self::CATEGORY_PATHS,
            fn (string $path, int $page): string => self::BASE_URL.$path.($page > 1 ? "?p={$page}" : ''),
            fn (string $html, string $category): array => $this->parseMagentoCards($html, self::BASE_URL, 'PKR', $category),
            maxPages: 3,
        );
    }
}
