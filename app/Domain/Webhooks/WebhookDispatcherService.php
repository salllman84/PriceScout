<?php

namespace App\Domain\Webhooks;

use App\Models\WebhookEndpoint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Fault-isolated outbound event dispatcher applying provider formatters and HMAC-SHA256 signing.
 * HTTP timeouts or remote failures never propagate back to scrapers or public user requests.
 */
class WebhookDispatcherService
{
    private const HTTP_TIMEOUT_SECONDS = 5;

    /**
     * Dispatch an operational event to all matching active webhook subscribers.
     *
     * @param  array<string, mixed>  $payload
     */
    public function dispatch(string $event, array $payload): int
    {
        try {
            if (! Schema::hasTable('webhook_endpoints')) {
                return 0;
            }

            $endpoints = WebhookEndpoint::query()
                ->where('is_active', true)
                ->get();

            $sent = 0;
            foreach ($endpoints as $endpoint) {
                $subscribedEvents = is_array($endpoint->events) ? $endpoint->events : [];
                if ($event !== 'webhook.ping' && ! in_array($event, $subscribedEvents, true)) {
                    continue;
                }

                $this->dispatchSingle($endpoint, $event, $payload);
                $sent++;
            }

            return $sent;
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Format, sign, send, and record delivery status for one specific webhook endpoint.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, status_code: int|null, error: string|null}
     */
    public function dispatchSingle(WebhookEndpoint $endpoint, string $event, array $payload): array
    {
        $now = now();

        try {
            $formatter = WebhookFormatterFactory::make((string) $endpoint->provider);
            $formatted = $formatter->format($event, $payload);
            $jsonBody = json_encode($formatted, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            $headers = [
                'X-PriceScout-Event' => $event,
                'Content-Type' => 'application/json',
            ];

            if (! empty($endpoint->secret)) {
                $headers['X-PriceScout-Signature'] = 'sha256='.hash_hmac('sha256', $jsonBody, (string) $endpoint->secret);
            }

            $response = Http::timeout(self::HTTP_TIMEOUT_SECONDS)
                ->withHeaders($headers)
                ->withBody($jsonBody, 'application/json')
                ->post((string) $endpoint->url);

            $statusCode = $response->status();
            $ok = $response->successful();
            $error = $ok ? null : Str::limit("HTTP {$statusCode}: ".$response->body(), 500);

            $endpoint->update([
                'last_triggered_at' => $now,
                'last_status_code' => $statusCode,
                'last_error' => $error,
            ]);

            return [
                'ok' => $ok,
                'status_code' => $statusCode,
                'error' => $error,
            ];
        } catch (Throwable $e) {
            $errMsg = Str::limit($e->getMessage(), 500);

            try {
                $endpoint->update([
                    'last_triggered_at' => $now,
                    'last_status_code' => 0,
                    'last_error' => $errMsg,
                ]);
            } catch (Throwable) {
                // Swallow secondary persistence errors under strict fault isolation.
            }

            return [
                'ok' => false,
                'status_code' => 0,
                'error' => $errMsg,
            ];
        }
    }
}
