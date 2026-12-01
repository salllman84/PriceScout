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
        'cpus' => '/category/processors',
        'gpus' => '/category/graphics-cards',
        'ram' => '/category/memory-module-ram',
        'ssds' => '/category/sata-ssd',
        'motherboards' => '/category/motherboard-chipset',
        'psus' => '/category/power-supplies',
        'cases' => '/category/casing',
        'coolers' => '/category/cooling-solutions',
        'monitors' => '/category/monitors',
        'laptops' => '/category/laptop/new-laptop',
        'laptop-accessories' => [
            '/category/laptop/laptop-coolers',
            '/category/laptop-bags',
        ],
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
            maxPages: 3,
        );
    }
}
