<?php

namespace App\Scrapers;

/**
 * Scraper for TechArc (https://techarc.pk) using WoodMart WooCommerce product cards.
 */
class TechArcScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://techarc.pk';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'cpus' => '/cpu-processors/',
        'gpus' => '/graphics-cards/',
        'ram' => '/ram-memory-modules/',
        'ssds' => [
            '/storage/solid-state-drives/m-2-nvmes/',
            '/storage/solid-state-drives/sata-ssds/',
        ],
        'motherboards' => '/motherboards/',
        'psus' => '/power-supplies/',
        'cases' => '/cases/',
        'coolers' => [
            '/cpu-coolers/air-coolers/',
            '/cpu-coolers/aio-liquid-coolers/',
        ],
        'monitors' => '/monitors/',
        'keyboards' => '/keyboards/',
        'mice' => '/mouse/',
        'headsets' => '/audio-video-devices/headsets/',
        'mousepads' => '/mouse-pads-mats/',
        'webcams' => '/webcams/',
        'microphones' => '/audio-video-devices/microphones/',
        'speakers' => '/audio-video-devices/speakers/',
        'controllers' => '/controllers/',
    ];

    public function getStoreSlug(): string
    {
        return 'techarc';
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
