<?php

namespace App\Contracts;

/**
 * Contract implemented by every isolated per-store scraper.
 */
interface StoreScraperInterface
{
    /**
     * Return the unique store slug matching the `stores.slug` column.
     */
    public function getStoreSlug(): string;

    /**
     * Scrape product listings from the store.
     *
     * @return array<int, array{
     *     raw_title: string,
     *     original_price: float,
     *     currency: string,
     *     product_url: string,
     *     image_url: ?string
     * }>
     */
    public function scrape(): array;
}
