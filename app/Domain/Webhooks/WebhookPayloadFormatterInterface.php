<?php

namespace App\Domain\Webhooks;

/**
 * Strategy contract formatting internal PriceScout events for provider-specific webhook targets.
 */
interface WebhookPayloadFormatterInterface
{
    public function provider(): string;

    /**
     * Format an event and associative data payload into the provider's JSON body array.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function format(string $event, array $payload): array;
}
