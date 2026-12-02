<?php

namespace App\Domain\Webhooks;

use App\Models\WebhookEndpoint;
use Illuminate\Support\Str;

class SlackWebhookFormatter implements WebhookPayloadFormatterInterface
{
    public function provider(): string
    {
        return WebhookEndpoint::PROVIDER_SLACK;
    }

    public function format(string $event, array $payload): array
    {
        $summary = (string) ($payload['summary'] ?? "Event `{$event}` triggered");
        $lines = [];
        foreach ($payload as $key => $value) {
            $val = is_array($value)
                ? (json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '')
                : (string) $value;
            $lines[] = '*'.$key.':* '.Str::limit($val !== '' ? $val : '—', 250);
        }

        return [
            'text' => "[PriceScout] {$event}: {$summary}",
            'blocks' => [
                [
                    'type' => 'header',
                    'text' => [
                        'type' => 'plain_text',
                        'text' => Str::limit("PriceScout · {$event}", 150),
                    ],
                ],
                [
                    'type' => 'section',
                    'text' => [
                        'type' => 'mrkdwn',
                        'text' => $lines !== [] ? implode("\n", array_slice($lines, 0, 15)) : $summary,
                    ],
                ],
            ],
        ];
    }
}
