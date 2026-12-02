<?php

namespace App\Domain\Billing;

use App\Models\Store;
use Illuminate\Support\Carbon;

/**
 * Immutable B2B billing statement payload for one store over a selected period.
 */
final readonly class PartnerStatementDto
{
    /**
     * @param  list<array{
     *     listing_id: int,
     *     title: string,
     *     product_url: string,
     *     billable_clicks: int,
     *     filtered_clicks: int,
     *     line_total_pkr: float
     * }>  $topSkus
     */
    public function __construct(
        public Store $store,
        public string $range,
        public ?Carbon $periodStart,
        public Carbon $periodEnd,
        public int $validBillableClicks,
        public int $filteredClicks,
        public float $cpcRatePkr,
        public float $estimatedTotalPkr,
        public array $topSkus,
        public Carbon $generatedAt,
    ) {}
}
