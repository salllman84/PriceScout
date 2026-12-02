<?php

namespace App\Domain\Monetization;

use App\Models\StoreListing;

/**
 * Strategy contract for resolving an outbound merchant destination URL
 * and attribution channel from a store listing.
 */
interface OutboundUrlStrategyInterface
{
    public function supports(StoreListing $listing): bool;

    public function resolve(StoreListing $listing): string;

    public function channel(): string;
}
