<?php

namespace App\Domain\Monetization;

use App\Models\StoreListing;

/**
 * Highest-priority strategy using per-listing custom affiliate URL overrides.
 */
class PerListingAffiliateStrategy extends AbstractTemplateAffiliateStrategy
{
    public function supports(StoreListing $listing): bool
    {
        return $this->resolveHttpTemplate(
            (string) ($listing->custom_affiliate_url ?? ''),
            trim((string) $listing->product_url)
        ) !== null;
    }

    public function resolve(StoreListing $listing): string
    {
        $destination = trim((string) $listing->product_url);

        return $this->resolveHttpTemplate(
            (string) ($listing->custom_affiliate_url ?? ''),
            $destination
        ) ?? $destination;
    }

    public function channel(): string
    {
        return 'custom_affiliate';
    }
}
