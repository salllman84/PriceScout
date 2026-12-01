<?php

namespace App\Scrapers;

/**
 * Scraper for Paklap (https://www.paklap.pk) using Magento 2 product cards.
 */
class PaklapScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://www.paklap.pk';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'laptops' => [
            '/laptops-prices.html',
            '/apple-products/apple-macbooks.html',
        ],
        'tablets' => [
            '/tablets.html',
            '/apple-products/apple-ipad.html',
        ],
        'gpus' => '/accessories/computer-accessories/graphic-cards.html',
        'motherboards' => '/accessories/computer-accessories/mother-boards.html',
        'cases' => '/accessories/computer-accessories/pc-casing.html',
        'coolers' => '/accessories/computer-accessories/desktop-cooling-solutions.html',
        'webcams' => '/accessories/computer-accessories/web-cams.html',
        'mousepads' => '/accessories/mouse-pad.html',
        'ssds' => '/accessories/laptop-accessories/laptop-ssd.html',
        'ram' => '/accessories/laptop-accessories/laptop-rams.html',
        'laptop-accessories' => '/accessories/laptop-accessories.html',
    ];

    public function getStoreSlug(): string
    {
        return 'paklap';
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
