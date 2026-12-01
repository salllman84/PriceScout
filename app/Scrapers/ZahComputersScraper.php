<?php

namespace App\Scrapers;

/**
 * Scraper for ZAH Computers (https://zahcomputers.pk) using JSON-LD ItemList data.
 */
class ZahComputersScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://zahcomputers.pk';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'keyboards' => '/category/keyboards',
        'mice' => '/category/mouse',
        'headsets' => '/category/headphones-earphones',
        'mousepads' => '/category/mouse-pad',
        'speakers' => ['/category/speakers', '/category/portable-bluetooth-speakers'],
        'microphones' => '/category/microphone',
        'controllers' => '/category/gaming-controllers',
        'cables-hubs' => '/category/cables',
    ];

    public function getStoreSlug(): string
    {
        return 'zah-computers';
    }

    public function scrape(): array
    {
        return $this->scrapePaginatedCategories(
            self::CATEGORY_PATHS,
            fn (string $path, int $page): string => self::BASE_URL.$path.($page > 1 ? "/page/{$page}/" : ''),
            fn (string $html, string $category): array => $this->extractJsonLdItemListProducts($html, self::BASE_URL, 'PKR', $category),
            maxPages: 4,
        );
    }
}
