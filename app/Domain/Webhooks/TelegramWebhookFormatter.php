<?php

namespace App\Domain\Webhooks;

use App\Models\WebhookEndpoint;
use Illuminate\Support\Str;

class TelegramWebhookFormatter implements WebhookPayloadFormatterInterface
{
    public function provider(): string
    {
        return WebhookEndpoint::PROVIDER_TELEGRAM;
    }

    public function format(string $event, array $payload): array
    {
        $lines = ['<b>PriceScout Alert: '.e($event).'</b>'];
        foreach ($payload as $key => $value) {
            $val = is_array($value)
                ? (json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '')
                : (string) $value;
            $lines[] = '<b>'.e((string) $key).':</b> '.e(Str::limit($val !== '' ? $val : '—', 300));
        }

        return [
            'text' => implode("\n", $lines),
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];
    }
}
