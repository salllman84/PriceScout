<?php

namespace App\Services;

use App\Contracts\StoreScraperInterface;
use App\Domain\Catalog\CatalogGuardrailService;
use App\Domain\Pricing\PriceHistoryRecorder;
use App\Domain\Scraping\HttpClientStrategyFactory;
use App\Domain\Webhooks\WebhookDispatcherService;
use App\Models\ScrapeLog;
use App\Models\Store;
use App\Models\StoreListing;
use App\Scrapers\BaseStoreScraper;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Coordinates isolated store scrapers, normalizes prices to PKR,
 * bulk-upserts store listings, and records scrape_logs with strict fault isolation.
 */
class ScrapeOrchestrator
{
    private const BATCH_CHUNK_SIZE = 200;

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
        private readonly PriceHistoryRecorder $historyRecorder,
        private readonly HttpClientStrategyFactory $httpStrategyFactory,
        private ?WebhookDispatcherService $webhookDispatcher = null,
        private ?CatalogGuardrailService $guardrailService = null,
    ) {}

    /**
     * Scrape all active stores (or a single store by slug) with fault isolation.
     *
     * @param  null|callable(Store): void  $onStoreStart
     * @param  null|callable(Store, ScrapeLog, float): void  $onStoreFinish
     * @return array<int, ScrapeLog>
     */
    public function run(
        ?string $storeSlug = null,
        ?callable $onStoreStart = null,
        ?callable $onStoreFinish = null,
    ): array {
        $query = Store::query()->where('is_active', true)->orderBy('id');

        if ($storeSlug !== null && $storeSlug !== '') {
            $query->where('slug', $storeSlug);
        }

        $stores = $query->get();

        if ($storeSlug !== null && $storeSlug !== '' && $stores->isEmpty()) {
            throw new InvalidArgumentException("No active store found for slug: {$storeSlug}");
        }

        $logs = [];

        foreach ($stores as $store) {
            if (($storeSlug === null || $storeSlug === '') && ! $this->supportsScraper($store->slug)) {
                continue;
            }

            if ($onStoreStart !== null) {
                $onStoreStart($store);
            }

            $t0 = microtime(true);
            $log = $this->runStore($store);
            $elapsed = microtime(true) - $t0;
            $logs[] = $log;

            if ($onStoreFinish !== null) {
                $onStoreFinish($store, $log, $elapsed);
            }
        }

        return $logs;
    }

    /**
     * Execute a single store's scraper inside a fault-isolated boundary using batched writes.
     */
    public function runStore(Store $store): ScrapeLog
    {
        $startedAt = now();
        $itemsFound = 0;
        $itemsUpdated = 0;
        $itemsFailed = 0;
        $itemsSkipped = 0;

        $guardrails = $this->guardrailService ?? app(CatalogGuardrailService::class);
        $webhooks = $this->webhookDispatcher ?? app(WebhookDispatcherService::class);

        try {
            $scraper = $this->resolveScraper($store->slug);
            if ($scraper instanceof BaseStoreScraper && ! $scraper->hasCustomClient()) {
                $scraper->useHttpStrategy($this->httpStrategyFactory->forStore($store));
            }

            $rawItems = $scraper->scrape();
            $warnings = $scraper instanceof BaseStoreScraper ? $scraper->getWarnings() : [];
            $diagnostics = $scraper instanceof BaseStoreScraper ? $scraper->formatDiagnosticsSummary() : null;
            $itemsFound = count($rawItems);

            $now = now();
            $validByUrl = [];

            foreach ($rawItems as $item) {
                $normalizedRow = $this->prepareListingRow($store, $item, $now);
                if ($normalizedRow === null) {
                    $itemsFailed++;

                    continue;
                }

                $quarantineReason = $guardrails->shouldQuarantine(
                    (string) $normalizedRow['raw_title'],
                    $normalizedRow['category'],
                    (float) $normalizedRow['normalized_price_pkr'],
                );

                if ($quarantineReason !== null) {
                    $itemsSkipped++;

                    continue;
                }

                $validByUrl[$normalizedRow['product_url']] = $normalizedRow;
            }

            $itemsUpdated = count($validByUrl);

            if ($itemsUpdated === 0 && $warnings !== []) {
                throw new \RuntimeException($diagnostics ?? 'Scraper returned 0 valid items alongside HTTP errors.');
            }

            if ($validByUrl !== []) {
                DB::transaction(function () use ($store, $validByUrl, $now): void {
                    $existingRows = StoreListing::query()
                        ->where('store_id', $store->id)
                        ->get(['id', 'product_url', 'is_active', 'product_id', 'normalized_price_pkr']);

                    $existingIdsByUrl = [];
                    $existingProductIdsById = [];
                    $existingPriceById = [];
                    $activeIds = [];

                    foreach ($existingRows as $existingRow) {
                        $rowId = (int) $existingRow->id;
                        $existingIdsByUrl[$existingRow->product_url] = $rowId;
                        $existingProductIdsById[$rowId] = $existingRow->product_id !== null
                            ? (int) $existingRow->product_id
                            : null;
                        $existingPriceById[$rowId] = (int) round((float) $existingRow->normalized_price_pkr);

                        if ((bool) $existingRow->is_active) {
                            $activeIds[] = $rowId;
                        }
                    }

                    $toUpdate = [];
                    $toInsert = [];
                    $keptIds = [];
                    $historyCandidates = [];

                    foreach ($validByUrl as $url => $row) {
                        if (isset($existingIdsByUrl[$url])) {
                            $id = $existingIdsByUrl[$url];
                            $keptIds[$id] = true;
                            $toUpdate[] = array_merge($row, [
                                'id' => $id,
                            ]);
                            $historyCandidates[] = [
                                'store_listing_id' => $id,
                                'product_id' => $existingProductIdsById[$id] ?? null,
                                'price_pkr' => (int) round((float) $row['normalized_price_pkr']),
                                'in_stock' => true,
                            ];
                        } else {
                            $toInsert[] = array_merge($row, [
                                'product_id' => null,
                                'outbound_clicks' => 0,
                                'created_at' => $now,
                            ]);
                        }
                    }

                    foreach (array_chunk($toUpdate, self::BATCH_CHUNK_SIZE) as $chunk) {
                        StoreListing::upsert(
                            $chunk,
                            ['id'],
                            [
                                'raw_title',
                                'department',
                                'category',
                                'original_price',
                                'currency',
                                'normalized_price_pkr',
                                'image_url',
                                'is_active',
                                'last_scraped_at',
                                'updated_at',
                            ]
                        );
                    }

                    foreach (array_chunk($toInsert, self::BATCH_CHUNK_SIZE) as $chunk) {
                        StoreListing::insert($chunk);
                    }

                    if ($toInsert !== []) {
                        $insertedUrls = array_column($toInsert, 'product_url');
                        $insertedIdByUrl = [];

                        foreach (array_chunk($insertedUrls, self::BATCH_CHUNK_SIZE) as $urlChunk) {
                            $insertedRows = StoreListing::query()
                                ->where('store_id', $store->id)
                                ->whereIn('product_url', $urlChunk)
                                ->get(['id', 'product_url']);

                            foreach ($insertedRows as $insertedRow) {
                                $insertedIdByUrl[$insertedRow->product_url] = (int) $insertedRow->id;
                            }
                        }

                        foreach ($toInsert as $insertRow) {
                            $newId = $insertedIdByUrl[$insertRow['product_url']] ?? null;
                            if ($newId !== null) {
                                $historyCandidates[] = [
                                    'store_listing_id' => $newId,
                                    'product_id' => null,
                                    'price_pkr' => (int) round((float) $insertRow['normalized_price_pkr']),
                                    'in_stock' => true,
                                ];
                            }
                        }
                    }

                    $staleIds = array_values(array_filter(
                        $activeIds,
                        fn (int $id): bool => !isset($keptIds[$id])
                    ));

                    foreach (array_chunk($staleIds, self::BATCH_CHUNK_SIZE) as $chunk) {
                        StoreListing::query()
                            ->whereIn('id', $chunk)
                            ->update([
                                'is_active' => false,
                                'updated_at' => $now,
                            ]);
                    }

                    foreach ($staleIds as $staleId) {
                        $historyCandidates[] = [
                            'store_listing_id' => $staleId,
                            'product_id' => $existingProductIdsById[$staleId] ?? null,
                            'price_pkr' => $existingPriceById[$staleId] ?? 0,
                            'in_stock' => false,
                        ];
                    }

                    $this->historyRecorder->recordBatch($historyCandidates, $now);
                });
            }

            $hasWarnings = $warnings !== [];

            $log = ScrapeLog::create([
                'store_id' => $store->id,
                'status' => $hasWarnings ? 'partial' : 'success',
                'items_found' => $itemsFound,
                'items_updated' => $itemsUpdated,
                'items_failed' => $itemsFailed,
                'items_skipped' => $itemsSkipped,
                'error_details' => $hasWarnings ? Str::limit((string) $diagnostics, 2000) : null,
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);

            if ($log->status === 'partial') {
                $webhooks->dispatch('scraper.partial', [
                    'store' => $store->name,
                    'store_slug' => $store->slug,
                    'items_updated' => $itemsUpdated,
                    'items_skipped' => $itemsSkipped,
                    'error' => Str::limit((string) $diagnostics, 250),
                    'summary' => "Partial scrape warning for {$store->name} ({$itemsUpdated} updated)",
                ]);
            }

            return $log;
        } catch (Throwable $e) {
            $log = ScrapeLog::create([
                'store_id' => $store->id,
                'status' => 'failed',
                'items_found' => $itemsFound,
                'items_updated' => $itemsUpdated,
                'items_failed' => $itemsFailed,
                'items_skipped' => $itemsSkipped,
                'error_details' => Str::limit($e->getMessage(), 2000),
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);

            $webhooks->dispatch('scraper.failed', [
                'store' => $store->name,
                'store_slug' => $store->slug,
                'error' => Str::limit($e->getMessage(), 250),
                'summary' => "Scraper failed for {$store->name}: ".Str::limit($e->getMessage(), 120),
            ]);

            return $log;
        }
    }

    /**
     * Validate and normalize one scraped item into an associative row ready for bulk write.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function prepareListingRow(Store $store, array $item, mixed $timestamp): ?array
    {
        $title = trim((string) ($item['raw_title'] ?? ''));
        $url = trim((string) ($item['product_url'] ?? ''));
        $originalPrice = (float) ($item['original_price'] ?? 0);
        $currency = strtoupper(trim((string) ($item['currency'] ?? $store->currency)));

        if ($title === '' || $url === '' || $originalPrice <= 0) {
            return null;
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

        return [
            'store_id' => $store->id,
            'raw_title' => Str::limit($title, 500, ''),
            'department' => is_string($department) ? $department : null,
            'category' => $category,
            'original_price' => round($originalPrice, 2),
            'currency' => $currency,
            'normalized_price_pkr' => $normalizedPkr,
            'product_url' => Str::limit($url, 1000, ''),
            'image_url' => $imageUrl,
            'is_active' => true,
            'last_scraped_at' => $timestamp,
            'updated_at' => $timestamp,
        ];
    }

    public function supportsScraper(string $slug): bool
    {
        return isset(self::SCRAPER_MAP[$slug]);
    }

    /**
     * Resolve the scraper instance for a store slug.
     */
    public function resolveScraper(string $slug): StoreScraperInterface
    {
        if (! isset(self::SCRAPER_MAP[$slug])) {
            throw new InvalidArgumentException("No scraper registered for store slug: {$slug}");
        }

        return app(self::SCRAPER_MAP[$slug]);
    }
}
