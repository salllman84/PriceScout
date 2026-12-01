<?php

namespace App\Console\Commands;

use App\Models\ScrapeLog;
use App\Models\Store;
use App\Services\ProductMatcherService;
use App\Services\ScrapeOrchestrator;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Artisan command to run all active store scrapers or a single store by slug
 * with real-time flushed console progress for CI/CD logs.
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
        $hasFailure = false;

        try {
            $orchestrator->run(
                storeSlug: $storeSlug ? (string) $storeSlug : null,
                onStoreStart: function (Store $store): void {
                    $this->line("[{$store->name}] Scraping ({$store->slug})...");
                    $this->flushOutput();
                },
                onStoreFinish: function (Store $store, ScrapeLog $log, float $elapsed) use (&$hasFailure): void {
                    $duration = number_format($elapsed, 1).'s';

                    if ($log->status === 'success') {
                        $this->info("[{$store->name}] OK — found: {$log->items_found}, saved: {$log->items_updated}, skipped: {$log->items_failed} ({$duration})");
                    } else {
                        $hasFailure = true;
                        $this->error("[{$store->name}] FAILED ({$duration}) — {$log->error_details}");
                    }

                    $this->flushOutput();
                },
            );
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (! $this->option('no-match')) {
            $this->line('Matching products across stores...');
            $this->flushOutput();

            $t0 = microtime(true);
            $summary = $matcher->matchAll();
            $matchDuration = number_format(microtime(true) - $t0, 1).'s';

            $this->info("Matching complete — {$summary['total_products']} products ({$summary['multi_store_products']} multi-store) in {$matchDuration}.");
            $this->flushOutput();
        }

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }

    private function flushOutput(): void
    {
        if (function_exists('fflush') && defined('STDOUT')) {
            @fflush(STDOUT);
        }
    }
}
