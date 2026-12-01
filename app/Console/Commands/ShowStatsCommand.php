<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Store;
use App\Models\StoreListing;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Prints a CLI catalog & outbound referral click analytics summary across all stores.
 */
class ShowStatsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pricescout:stats';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Display PriceScout catalog totals and outbound referral click statistics per store';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $totalProducts = Product::query()
            ->whereHas('listings', fn (Builder $q) => $q->where('is_active', true))
            ->count();

        $activeListings = StoreListing::query()
            ->where('is_active', true)
            ->whereHas('store', fn (Builder $s) => $s->where('is_active', true))
            ->count();

        $multiStoreProducts = Product::query()
            ->whereRaw(
                '(SELECT COUNT(DISTINCT sl.store_id) FROM store_listings sl INNER JOIN stores st ON st.id = sl.store_id WHERE sl.product_id = products.id AND sl.is_active = 1 AND st.is_active = 1) >= 2'
            )
            ->count();

        $totalClicks = (int) StoreListing::query()->sum('outbound_clicks');

        $this->info('PriceScout Catalog & Referral Stats');
        $this->line('--------------------------------------------------');
        $this->line('Total canonical products : '.number_format($totalProducts));
        $this->line('Active store listings    : '.number_format($activeListings));
        $this->line('Multi-store products (2+): '.number_format($multiStoreProducts));
        $this->line('Total outbound clicks    : '.number_format($totalClicks));
        $this->newLine();

        $rows = Store::query()
            ->orderBy('id')
            ->withCount([
                'listings as active_listings_count' => fn (Builder $q) => $q->where('is_active', true),
            ])
            ->withSum('listings as clicks_sum', 'outbound_clicks')
            ->get()
            ->map(fn (Store $store): array => [
                $store->name,
                $store->slug,
                $store->currency,
                $store->is_active ? 'Yes' : 'No',
                number_format((int) $store->active_listings_count),
                number_format((int) ($store->clicks_sum ?? 0)),
            ])
            ->all();

        $this->table(
            ['Store', 'Slug', 'Currency', 'Active', 'Active Listings', 'Outbound Clicks'],
            $rows
        );

        return self::SUCCESS;
    }
}
