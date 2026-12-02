<?php

namespace App\Domain\Scraping;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\TransferException;
use Throwable;

/**
 * Realistic desktop browser HTTP strategy featuring rotating User-Agent / Sec-Fetch-* profiles,
 * configurable timeouts, and exponential-backoff retries on 429/5xx or connection timeouts.
 */
class StandardBrowserHttpStrategy implements HttpClientStrategyInterface
{
    private const MAX_ATTEMPTS = 3;

    /**
     * @var list<array<string, string>>
     */
    private const BROWSER_PROFILES = [
        [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            'Sec-CH-UA' => '"Google Chrome";v="131", "Chromium";v="131", "Not_A Brand";v="24"',
            'Sec-CH-UA-Mobile' => '?0',
            'Sec-CH-UA-Platform' => '"Windows"',
        ],
        [
            'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
            'Sec-CH-UA' => '"Chromium";v="130", "Google Chrome";v="130", "Not?A_Brand";v="99"',
            'Sec-CH-UA-Mobile' => '?0',
            'Sec-CH-UA-Platform' => '"macOS"',
        ],
        [
            'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64; rv:132.0) Gecko/20100101 Firefox/132.0',
        ],
    ];

    private int $profileCursor = 0;

    public function __construct(
        private readonly ?Client $client = null,
        private readonly int $defaultTimeoutSeconds = 20,
        private readonly int $defaultConnectTimeoutSeconds = 10,
    ) {}

    public function strategyKey(): string
    {
        return 'standard_browser';
    }

    public function get(string $url, array $options = []): HttpResponseDto
    {
        $client = $this->client ?? $this->createDefaultClient();
        $baseRetryDelayMs = (int) ($options['retry_delay_ms'] ?? 350);
        unset($options['retry_delay_ms']);

        $attempt = 0;
        $lastStatus = 0;
        $lastBody = '';
        $lastHeaders = [];
        $lastError = null;
        $totalMs = 0;

        while ($attempt < self::MAX_ATTEMPTS) {
            $attempt++;
            $startedAt = microtime(true);

            try {
                $requestOptions = array_replace_recursive([
                    'http_errors' => false,
                    'timeout' => $this->defaultTimeoutSeconds,
                    'connect_timeout' => $this->defaultConnectTimeoutSeconds,
                    'allow_redirects' => true,
                    'headers' => $this->nextBrowserHeaders($url),
                ], $this->strategyTransportOptions(), $options);

                $response = $client->get($url, $requestOptions);
                $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
                $totalMs += $elapsedMs;

                $lastStatus = $response->getStatusCode();
                $lastBody = (string) $response->getBody();
                $lastHeaders = $response->getHeaders();
                $lastError = $lastStatus >= 400
                    ? $this->summarizeHttpFailure($lastStatus, $lastHeaders, $lastBody)
                    : null;

                if ($this->shouldRetryStatus($lastStatus) && $attempt < self::MAX_ATTEMPTS) {
                    $this->backoffSleep($attempt, $baseRetryDelayMs);
                    continue;
                }

                return new HttpResponseDto(
                    statusCode: $lastStatus,
                    body: $lastBody,
                    headers: $lastHeaders,
                    durationMs: $totalMs,
                    error: $lastError,
                    fromProxy: $this->usesProxy(),
                    attempts: $attempt,
                );
            } catch (TransferException $e) {
                $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
                $totalMs += $elapsedMs;
                $lastStatus = 0;
                $lastError = mb_substr($e->getMessage(), 0, 300);

                if ($attempt < self::MAX_ATTEMPTS) {
                    $this->backoffSleep($attempt, $baseRetryDelayMs);
                    continue;
                }
            } catch (Throwable $e) {
                $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
                $totalMs += $elapsedMs;
                $lastStatus = 0;
                $lastError = mb_substr($e->getMessage(), 0, 300);
                break;
            }
        }

        return new HttpResponseDto(
            statusCode: $lastStatus,
            body: $lastBody,
            headers: $lastHeaders,
            durationMs: $totalMs,
            error: $lastError ?? 'HTTP transport error',
            fromProxy: $this->usesProxy(),
            attempts: $attempt,
        );
    }

    /**
     * Hook allowing subclasses (like ProxyHttpStrategy) to inject transport options cleanly.
     *
     * @return array<string, mixed>
     */
    protected function strategyTransportOptions(): array
    {
        return [];
    }

    protected function usesProxy(): bool
    {
        return false;
    }

    private function createDefaultClient(): Client
    {
        return new Client([
            'timeout' => $this->defaultTimeoutSeconds,
            'connect_timeout' => $this->defaultConnectTimeoutSeconds,
            'allow_redirects' => true,
            'cookies' => true,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function nextBrowserHeaders(string $url): array
    {
        $profile = self::BROWSER_PROFILES[$this->profileCursor % count(self::BROWSER_PROFILES)];
        $this->profileCursor++;

        $parsed = parse_url($url);
        $origin = isset($parsed['scheme'], $parsed['host'])
            ? $parsed['scheme'].'://'.$parsed['host']
            : null;

        $headers = array_merge($profile, [
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9',
            'Cache-Control' => 'no-cache',
            'Upgrade-Insecure-Requests' => '1',
            'Sec-Fetch-Dest' => 'document',
            'Sec-Fetch-Mode' => 'navigate',
            'Sec-Fetch-Site' => 'none',
            'Sec-Fetch-User' => '?1',
        ]);

        if ($origin !== null) {
            $headers['Referer'] = $origin.'/';
        }

        return $headers;
    }

    private function shouldRetryStatus(int $status): bool
    {
        return $status === 429 || ($status >= 500 && $status < 600);
    }

    private function backoffSleep(int $attempt, int $baseDelayMs): void
    {
        if ($baseDelayMs <= 0) {
            return;
        }

        $delayMs = (int) min(4000, $baseDelayMs * (2 ** max(0, $attempt - 1)));
        usleep($delayMs * 1000);
    }

    /**
     * @param  array<string, list<string>|string>  $headers
     */
    private function summarizeHttpFailure(int $status, array $headers, string $body): string
    {
        $cfMitigated = $headers['Cf-Mitigated'][0] ?? ($headers['cf-mitigated'][0] ?? null);
        if (is_string($cfMitigated) && $cfMitigated !== '') {
            return "Cloudflare {$cfMitigated} (HTTP {$status})";
        }

        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $body, $m) === 1) {
            $title = trim(preg_replace('/\s+/', ' ', strip_tags($m[1])) ?? '');
            if ($title !== '') {
                return mb_substr($title, 0, 180);
            }
        }

        return "Unexpected HTTP {$status} response";
    }
}
