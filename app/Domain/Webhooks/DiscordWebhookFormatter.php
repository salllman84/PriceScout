<?php

namespace App\Domain\Webhooks;

use App\Models\WebhookEndpoint;
use Illuminate\Support\Str;

class DiscordWebhookFormatter implements WebhookPayloadFormatterInterface
{
    public function provider(): string
    {
        return WebhookEndpoint::PROVIDER_DISCORD;
    }

    public function format(string $event, array $payload): array
    {
        $fields = [];
        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $rendered = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
            } else {
                $rendered = (string) $value;
            }

            $fields[] = [
                'name' => Str::limit((string) $key, 64),
                'value' => $rendered !== '' ? Str::limit($rendered, 500) : '—',
                'inline' => true,
            ];
        }

        $color = match (true) {
            str_contains($event, 'failed') => 15158332,
            str_contains($event, 'partial') || str_contains($event, 'low_threshold') => 15105570,
            str_contains($event, 'triggered') || str_contains($event, 'order.placed') => 3066993,
            default => 5793266,
        };

        return [
            'username' => config('app.name', 'PriceScout').' Ops Bot',
            'embeds' => [[
                'title' => 'PriceScout Event: '.$event,
                'description' => (string) ($payload['summary'] ?? 'Operational notification from PriceScout platform.'),
                'color' => $color,
                'fields' => array_slice($fields, 0, 15),
                'timestamp' => now()->toIso8601String(),
            ]],
        ];
    }
}
