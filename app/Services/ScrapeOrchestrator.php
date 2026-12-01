<?php

namespace App\Services;

use App\Contracts\StoreScraperInterface;
use App\Models\ScrapeLog;
use App\Models\Store;
use App\Models\StoreListing;
use App\Scrapers\CzoneScraper;
use App\Scrapers\EezePcScraper;
use App\Scrapers\JunaidTechScraper;
use App\Scrapers\MegaPkScraper;
use App\Scrapers\OverclockersUkScraper;
use App\Scrapers\PaklapScraper;
use App\Scrapers\PriceOyeScraper;
use App\Scrapers\RbTechScraper;
use App\Scrapers\ShophiveScraper;
use App\Scrapers\TechArcScraper;
use App\Scrapers\XcessoriesHubScraper;
use App\Scrapers\ZahComputersScraper;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Coordinates isolated store scrapers, normalizes prices to PKR,
 * upserts store listings, and records scrape_logs with strict fault isolation.
 */
class ScrapeOrchestrator
{
    /**
     * Map of store slugs to their dedicated scraper classes.
     *
     * @var array<string, class-string<StoreScraperInterface>>
     */
    private const SCRAPER_MAP = [
        'czone' => CzoneScraper::class,
        'zah-computers' => ZahComputersScraper::class,
        'junaidtech' => JunaidTechScraper::class,
        'rb-tech-games' => RbTechScraper::class,
        'overclockers-uk' => OverclockersUkScraper::class,
        'techarc' => TechArcScraper::class,
        'eezepc' => EezePcScraper::class,
        'xcessorieshub' => XcessoriesHubScraper::class,
        'priceoye' => PriceOyeScraper::class,
        'mega-pk' => MegaPkScraper::class,
        'paklap' => PaklapScraper::class,
        'shophive' => ShophiveScraper::class,
    ];

    public function __construct(
        private readonly CurrencyNormalizer $currencyNormalizer,
    ) {}

    /**
     * Scrape all active stores (or a single store by slug) with fault isolation.
     *
     * @return array<int, ScrapeLog>
     */
    public function run(?string $storeSlug = null): array
    {
        $query = Store::query()->where('is_active', true);

        if ($storeSlug !== null && $storeSlug !== '') {
            $query->where('slug', $storeSlug);
        }

        $stores = $query->get();

        if ($storeSlug !== null && $storeSlug !== '' && $stores->isEmpty()) {
            throw new InvalidArgumentException("No active store found for slug: {$storeSlug}");
        }

        $logs = [];

        foreach ($stores as $store) {
            $logs[] = $this->runStore($store);
        }

        return $logs;
    }

    /**
     * Execute a single store's scraper inside a fault-isolated boundary.
     */
    public function runStore(Store $store): ScrapeLog
    {
        $startedAt = now();
        $itemsFound = 0;
        $itemsUpdated = 0;
        $itemsFailed = 0;

        try {
            $scraper = $this->resolveScraper($store->slug);
            $rawItems = $scraper->scrape();
            $itemsFound = count($rawItems);

            foreach ($rawItems as $item) {
                if ($this->upsertListing($store, $item)) {
                    $itemsUpdated++;
                } else {
                    $itemsFailed++;
                }
            }

            if ($itemsUpdated > 0) {
                StoreListing::query()
                    ->where('store_id', $store->id)
                    ->where('is_active', true)
                    ->where('last_scraped_at', '<', $startedAt)
                    ->update(['is_active' => false]);
            }

            return ScrapeLog::create([
                'store_id' => $store->id,
                'status' => 'success',
                'items_found' => $itemsFound,
                'items_updated' => $itemsUpdated,
                'items_failed' => $itemsFailed,
                'error_details' => null,
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            return ScrapeLog::create([
                'store_id' => $store->id,
                'status' => 'failed',
                'items_found' => $itemsFound,
                'items_updated' => $itemsUpdated,
                'items_failed' => $itemsFailed,
                'error_details' => Str::limit($e->getMessage(), 2000),
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);
        }
    }

    /**
     * Validate, normalize currency, and upsert a single scraped listing.
     *
     * @param  array<string, mixed>  $item
     */
    private function upsertListing(Store $store, array $item): bool
    {
        $title = trim((string) ($item['raw_title'] ?? ''));
        $url = trim((string) ($item['product_url'] ?? ''));
        $originalPrice = (float) ($item['original_price'] ?? 0);
        $currency = strtoupper(trim((string) ($item['currency'] ?? $store->currency)));

        if ($title === '' || $url === '' || $originalPrice <= 0) {
            return false;
        }

        $normalizedPkr = $this->currencyNormalizer->normalize($originalPrice, $currency);
        $category = isset($item['category']) && is_string($item['category']) && $item['category'] !== ''
            ? Str::limit(trim($item['category']), 50, '')
            : null;
        $department = $category !== null
            ? config("categories.items.{$category}.department")
            : null;
        $imageUrl = isset($item['image_url']) && is_string($item['image_url']) && $item['image_url'] !== ''
            ? Str::limit(trim($item['image_url']), 1000, '')
            : null;

        StoreListing::updateOrCreate(
            [
                'store_id' => $store->id,
                'product_url' => Str::limit($url, 1000, ''),
            ],
            [
                'raw_title' => Str::limit($title, 500, ''),
                'department' => is_string($department) ? $department : null,
                'category' => $category,
                'original_price' => round($originalPrice, 2),
                'currency' => $currency,
                'normalized_price_pkr' => $normalizedPkr,
                'image_url' => $imageUrl,
                'is_active' => true,
                'last_scraped_at' => now(),
            ]
        );

        return true;
    }

    /**
     * Resolve the scraper instance for a store slug.
     */
    private function resolveScraper(string $slug): StoreScraperInterface
    {
        if (! isset(self::SCRAPER_MAP[$slug])) {
            throw new InvalidArgumentException("No scraper registered for store slug: {$slug}");
        }

        return app(self::SCRAPER_MAP[$slug]);
    }
}
