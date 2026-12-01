<?php

namespace App\Console\Commands;

use App\Services\ProductMatcherService;
use App\Services\ScrapeOrchestrator;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Artisan command to run all active store scrapers or a single store by slug.
 */
class ScrapeStoresCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pricescout:scrape
        {--store= : Optional store slug to scrape a single store}
        {--no-match : Skip automatic product matching after scraping}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scrape product listings from active stores, record scrape logs, and match products';

    /**
     * Execute the console command.
     */
    public function handle(ScrapeOrchestrator $orchestrator, ProductMatcherService $matcher): int
    {
        $storeSlug = $this->option('store');

        try {
            $logs = $orchestrator->run($storeSlug ? (string) $storeSlug : null);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $hasFailure = false;

        foreach ($logs as $log) {
            $storeName = $log->store?->name ?? "Store #{$log->store_id}";

            if ($log->status === 'success') {
                $this->info("[{$storeName}] OK — found: {$log->items_found}, saved: {$log->items_updated}, skipped: {$log->items_failed}");
            } else {
                $hasFailure = true;
                $this->error("[{$storeName}] FAILED — {$log->error_details}");
            }
        }

        if (! $this->option('no-match')) {
            $summary = $matcher->matchAll();
            $this->info("Matching complete — {$summary['total_products']} products ({$summary['multi_store_products']} multi-store).");
        }

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }
}
