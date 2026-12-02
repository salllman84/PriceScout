<?php

namespace App\Domain\Monetization;

use App\Models\StoreListing;

/**
 * Context resolver selecting the highest-priority supported outbound URL strategy.
 */
class OutboundClickResolver
{
    /**
     * @var list<OutboundUrlStrategyInterface>
     */
    private array $strategies;

    public function __construct(
        PerListingAffiliateStrategy $perListingStrategy,
        StoreTemplateAffiliateStrategy $storeTemplateStrategy,
        DefaultUtmReferralStrategy $defaultUtmStrategy,
    ) {
        $this->strategies = [
            $perListingStrategy,
            $storeTemplateStrategy,
            $defaultUtmStrategy,
        ];
    }

    /**
     * Resolve both the destination redirect URL and attribution channel.
     *
     * @return array{url: string, channel: string}
     */
    public function resolveOutcome(StoreListing $listing): array
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($listing)) {
                return [
                    'url' => $strategy->resolve($listing),
                    'channel' => $strategy->channel(),
                ];
            }
        }

        return [
            'url' => trim((string) $listing->product_url),
            'channel' => 'utm_referral',
        ];
    }
}
