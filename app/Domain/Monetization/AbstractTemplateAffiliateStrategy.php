<?php

namespace App\Domain\Monetization;

/**
 * Shared HTTP template interpolation helpers for affiliate redirect strategies.
 */
abstract class AbstractTemplateAffiliateStrategy implements OutboundUrlStrategyInterface
{
    protected function resolveHttpTemplate(string $template, string $destinationUrl): ?string
    {
        $trimmed = trim($template);
        if ($trimmed === '' || preg_match('/^https?:\/\//i', $trimmed) !== 1) {
            return null;
        }

        $resolved = strtr($trimmed, [
            '{encoded_url}' => rawurlencode($destinationUrl),
            '{url}' => $destinationUrl,
        ]);

        return preg_match('/^https?:\/\//i', $resolved) === 1 ? $resolved : null;
    }
}
