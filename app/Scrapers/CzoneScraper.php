<?php

namespace App\Scrapers;

/**
 * Scraper for Czone (https://www.czone.com.pk) across components, laptops, and accessories.
 */
class CzoneScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://www.czone.com.pk';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'cpus' => '/processors-pakistan-ppt.85.aspx',
        'gpus' => '/graphic-cards-pakistan-ppt.154.aspx',
        'ram' => '/memory-module-ram-pakistan-ppt.127.aspx',
        'ssds' => '/solid-state-drives-ssd-pakistan-ppt.263.aspx',
        'motherboards' => '/motherboards-pakistan-ppt.157.aspx',
        'psus' => '/power-supply-pakistan-ppt.183.aspx',
        'cases' => '/casing-pakistan-ppt.168.aspx',
        'coolers' => '/cooling-solutions-pakistan-ppt.141.aspx',
        'monitors' => '/lcd-led-monitors-pakistan-ppt.108.aspx',
        'laptops' => '/laptops-pakistan-ppt.74.aspx',
        'laptop-accessories' => '/laptop-accessories-pakistan-ppt.202.aspx',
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
            maxPages: 3,
        );
    }
}
