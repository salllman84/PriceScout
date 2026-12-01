<?php

namespace App\Scrapers;

/**
 * Scraper for EezePC (https://eezepc.com) using WoodMart WooCommerce product cards.
 */
class EezePcScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://eezepc.com';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'cpus' => '/product-category/pc-and-network-accessories/processors/',
        'gpus' => '/product-category/pc-and-network-accessories/graphics-cards/',
        'ram' => '/product-category/pc-and-network-accessories/memory-sticks/',
        'ssds' => '/product-category/computers-accessories/storage-devices/solid-state-drives-ssds/',
        'motherboards' => '/product-category/pc-and-network-accessories/motherboards/',
        'psus' => '/product-category/pc-and-network-accessories/powersupplies/',
        'cases' => '/product-category/pc-and-network-accessories/casings/',
        'coolers' => '/product-category/pc-and-network-accessories/cpu-cooler-solution/',
        'monitors' => '/product-category/computers-accessories/gaming-monitors/',
        'laptops' => '/product-category/computers-accessories/laptops/',
        'mobiles' => '/product-category/mobile-phones-tablets/mobile-phones/',
        'tablets' => '/product-category/mobile-phones-tablets/tablets/',
        'mobile-accessories' => [
            '/product-category/mobile-phones-tablets/mobile-accessories/chargers-cables/',
            '/product-category/mobile-phones-tablets/mobile-accessories/power-bank/',
        ],
        'keyboards' => '/product-category/computers-accessories/computer-peripherals/keyboards/',
        'mice' => '/product-category/computers-accessories/computer-peripherals/mouse/',
        'headsets' => '/product-category/computers-accessories/computer-peripherals/headsets/',
        'mousepads' => '/product-category/computers-accessories/computer-peripherals/mousepads/',
        'webcams' => '/product-category/computers-accessories/computer-peripherals/webcams/',
        'microphones' => '/product-category/computers-accessories/computer-peripherals/microphones/',
        'speakers' => '/product-category/computers-accessories/computer-peripherals/speakers/',
        'controllers' => '/product-category/consoles-games/gaming-controllers/',
        'cables-hubs' => '/product-category/computers-accessories/computer-peripherals/usb-hubs-cables/',
    ];

    public function getStoreSlug(): string
    {
        return 'eezepc';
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
                '.wd-product',
                '.wd-entities-title a',
                '.wd-entities-title a',
                $category,
            ),
            maxPages: 3,
        );
    }
}
