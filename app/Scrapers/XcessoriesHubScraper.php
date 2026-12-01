<?php

namespace App\Scrapers;

/**
 * Scraper for XcessoriesHub (https://xcessorieshub.com) across computer & audio accessories.
 */
class XcessoriesHubScraper extends BaseStoreScraper
{
    private const BASE_URL = 'https://xcessorieshub.com';

    /** @var array<string, string|list<string>> */
    private const CATEGORY_PATHS = [
        'keyboards' => '/product-category/computer-laptop-xcessories/gaming-keyboards/',
        'mice' => '/product-category/mouse/',
        'headsets' => '/product-category/headphones/',
        'speakers' => '/product-category/mobile-xcessories/bluetooth-speakers-computer-laptop-xcessories/',
        'cables-hubs' => '/product-category/mobile-xcessories/type-c-adapters/',
        'mobile-accessories' => [
            '/product-category/mobile-xcessories/power-banks-power-case/',
            '/product-category/mobile-xcessories/chargers-power-adapters/',
        ],
        'laptop-accessories' => '/product-category/laptop-stands/',
    ];

    public function getStoreSlug(): string
    {
        return 'xcessorieshub';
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
                'li.product',
                '.woocommerce-loop-product__title',
                'a.woocommerce-LoopProduct-link',
                $category,
            ),
            maxPages: 3,
        );
    }
}
