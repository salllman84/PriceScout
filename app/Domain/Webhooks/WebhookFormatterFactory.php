<?php

namespace App\Domain\Webhooks;

use App\Models\WebhookEndpoint;
use InvalidArgumentException;

/**
 * Resolves the concrete payload formatting strategy for a registered webhook provider.
 */
class WebhookFormatterFactory
{
    public static function make(string $provider): WebhookPayloadFormatterInterface
    {
        return match (strtolower(trim($provider))) {
            WebhookEndpoint::PROVIDER_GENERIC_JSON => new GenericJsonWebhookFormatter(),
            WebhookEndpoint::PROVIDER_DISCORD => new DiscordWebhookFormatter(),
            WebhookEndpoint::PROVIDER_SLACK => new SlackWebhookFormatter(),
            WebhookEndpoint::PROVIDER_TELEGRAM => new TelegramWebhookFormatter(),
            default => throw new InvalidArgumentException("Unsupported webhook provider: {$provider}"),
        };
    }
}
