<?php

namespace App\Scrapers;

/**
 * Scraper for Overclockers UK (https://www.overclockers.co.uk) using JSON-LD ItemList data (GBP).
 */
class OverclockersUkScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://www.overclockers.co.uk';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'cpus' => '/pc-components/processors',
        'gpus' => '/pc-components/graphics-cards',
        'ram' => '/pc-components/memory',
        'ssds' => '/pc-components/storage',
        'motherboards' => '/pc-components/motherboards',
        'psus' => '/pc-components/power-supplies',
        'cases' => '/cases-and-modding/pc-cases',
        'coolers' => ['/air-cooling', '/water-cooling'],
        'monitors' => '/monitors',
        'laptops' => '/laptops',
        'laptop-accessories' => '/laptops/laptop-accessories',
        'keyboards' => '/peripherals/keyboards',
        'mice' => '/peripherals/mice',
        'headsets' => '/peripherals/audio/headsets',
        'mousepads' => '/peripherals/mouse-mats',
        'microphones' => '/peripherals/audio/microphones',
        'controllers' => '/peripherals/gamepads-game-controllers',
    ];

    public function getStoreSlug(): string
    {
        return 'overclockers-uk';
    }

    public function scrape(): array
    {
        return $this->scrapePaginatedCategories(
            self::CATEGORY_PATHS,
            fn (string $path, int $page): string => self::BASE_URL.$path.($page > 1 ? "?page={$page}" : ''),
            fn (string $html, string $category): array => $this->extractJsonLdItemListProducts($html, self::BASE_URL, 'GBP', $category),
            maxPages: 2,
        );
    }
}
