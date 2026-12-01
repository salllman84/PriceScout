<?php

namespace App\Scrapers;

/**
 * Scraper for JunaidTech (https://junaidtech.pk) across computer accessory categories.
 */
class JunaidTechScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://junaidtech.pk';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'keyboards' => ['/keyboards', '/keyboard-mouse-combos'],
        'mice' => '/mouse',
        'headsets' => '/headsets-headphones',
        'mousepads' => '/mouse-pads',
        'webcams' => '/webcams',
        'microphones' => '/microphones',
        'speakers' => '/speakers',
        'controllers' => '/controllers-wheels-joysticks',
        'cables-hubs' => ['/usb-hubs-docking-stations', '/adapters-converters', '/cables'],
    ];

    public function getStoreSlug(): string
    {
        return 'junaidtech';
    }

    public function scrape(): array
    {
        return $this->scrapePaginatedCategories(
            self::CATEGORY_PATHS,
            fn (string $path, int $page): string => self::BASE_URL.$path.($page > 1 ? "?page={$page}" : ''),
            fn (string $html, string $category): array => $this->parseWebxProductCards($html, self::BASE_URL, 'PKR', $category),
            maxPages: 5,
        );
    }
}
