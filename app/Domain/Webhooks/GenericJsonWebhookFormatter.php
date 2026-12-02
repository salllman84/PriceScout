<?php

namespace App\Domain\Webhooks;

use App\Models\WebhookEndpoint;

class GenericJsonWebhookFormatter implements WebhookPayloadFormatterInterface
{
    public function provider(): string
    {
        return WebhookEndpoint::PROVIDER_GENERIC_JSON;
    }

    public function format(string $event, array $payload): array
    {
        return [
            'event' => $event,
            'timestamp' => now()->toIso8601String(),
            'app' => (string) config('app.name', 'PriceScout'),
            'data' => $payload,
        ];
    }
}
