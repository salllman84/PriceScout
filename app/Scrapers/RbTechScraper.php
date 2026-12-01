<?php

namespace App\Scrapers;

/**
 * Scraper for RB Tech & Games (https://rbtechngames.com) across components, laptops, and peripherals.
 */
class RbTechScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://rbtechngames.com';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'cpus' => '/product-category/computers/processors/',
        'gpus' => '/product-category/computers/graphics-card/',
        'ram' => '/product-category/computers/rams/',
        'ssds' => '/product-category/computers/storage/',
        'motherboards' => '/product-category/computers/motherboards/',
        'psus' => '/product-category/computers/power-supplies/',
        'cases' => '/product-category/computers/casings/',
        'coolers' => '/product-category/computers/cpu-coolers/',
        'monitors' => '/product-category/computers/monitors/',
        'laptops' => [
            '/product-category/laptops/gaming-laptops/',
            '/product-category/laptops/office-laptops/',
            '/product-category/laptops/workstation-laptops/',
        ],
        'keyboards' => [
            '/product-category/gaming-gear-peripherals/keyboards/',
            '/product-category/gaming-gear-peripherals/gaming-combos/',
        ],
        'mice' => '/product-category/gaming-gear-peripherals/mouse/',
        'headsets' => '/product-category/gaming-gear-peripherals/headset/',
        'mousepads' => '/product-category/gaming-gear-peripherals/mouse-pads/',
        'controllers' => '/product-category/gaming-gear-peripherals/game-pad-controllers/',
        'microphones' => '/product-category/accessories/webcams-microphones/',
        'speakers' => '/product-category/accessories/speakers-accessories/',
        'cables-hubs' => [
            '/product-category/accessories/type-c-hub/',
            '/product-category/accessories/cables-accessories/',
        ],
    ];

    public function getStoreSlug(): string
    {
        return 'rb-tech-games';
    }

    public function scrape(): array
    {
        return $this->scrapePaginatedCategories(
            self::CATEGORY_PATHS,
            fn (string $path, int $page): string => self::BASE_URL.$path.($page > 1 ? "page/{$page}/" : ''),
            fn (string $html, string $category): array => $this->parseWooCommerceCards(
                $html,
                self::BASE_URL,
                'PKR',
                '.product-small.box',
                '.product-title a',
                '.product-title a',
                $category,
            ),
            maxPages: 3,
        );
    }
}
