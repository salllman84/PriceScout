<?php

namespace App\Domain\Monetization;

use App\Models\StoreListing;

/**
 * Second-priority strategy applying a store-wide affiliate URL template.
 */
class StoreTemplateAffiliateStrategy extends AbstractTemplateAffiliateStrategy
{
    public function supports(StoreListing $listing): bool
    {
        $listing->loadMissing('store:id,slug,name,affiliate_url_template');

        return $this->resolveHttpTemplate(
            (string) ($listing->store?->affiliate_url_template ?? ''),
            trim((string) $listing->product_url)
        ) !== null;
    }

    public function resolve(StoreListing $listing): string
    {
        $listing->loadMissing('store:id,slug,name,affiliate_url_template');
        $destination = trim((string) $listing->product_url);

        return $this->resolveHttpTemplate(
            (string) ($listing->store?->affiliate_url_template ?? ''),
            $destination
        ) ?? $destination;
    }

    public function channel(): string
    {
        return 'store_affiliate';
    }
}
