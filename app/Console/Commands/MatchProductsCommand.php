<?php

namespace App\Console\Commands;

use App\Services\CatalogNavigationService;
use App\Services\ProductMatcherService;
use Illuminate\Console\Command;

/**
 * Artisan command to normalize titles, extract brand/model numbers,
 * and group active store listings into canonical products.
 */
class MatchProductsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pricescout:match {--unmatched : Only process listings with no product_id yet}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Group active store listings into canonical products by brand and model number';

    /**
     * Execute the console command.
     */
    public function handle(ProductMatcherService $matcher): int
    {
        $onlyUnmatched = (bool) $this->option('unmatched');
        $summary = $matcher->matchAll($onlyUnmatched);
        CatalogNavigationService::clearCache();

        $this->info("Processed listings: {$summary['processed']}");
        $this->info("Grouped by brand + model: {$summary['matched_by_model']}");
        $this->info("Standalone fallback listings: {$summary['standalone']}");
        $this->info("Total canonical products: {$summary['total_products']}");
        $this->info("Multi-store products (2+ stores): {$summary['multi_store_products']}");

        return self::SUCCESS;
    }
}
