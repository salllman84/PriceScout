<?php

namespace App\Domain\Scraping;

/**
 * Immutable transport response returned by every HttpClientStrategyInterface implementation.
 */
final readonly class HttpResponseDto
{
    /**
     * @param  array<string, list<string>|string>  $headers
     */
    public function __construct(
        public int $statusCode,
        public string $body,
        public array $headers = [],
        public int $durationMs = 0,
        public ?string $error = null,
        public bool $fromProxy = false,
        public int $attempts = 1,
    ) {}

    public function isSuccessful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    public function shortDiagnostic(string $url): string
    {
        $prefix = $this->fromProxy ? '[Proxy] ' : '';
        if ($this->error !== null && $this->error !== '') {
            return "{$prefix}URL {$url} failed (HTTP {$this->statusCode}, {$this->attempts} attempts): {$this->error}";
        }

        return "{$prefix}HTTP {$this->statusCode} on {$url} ({$this->durationMs}ms, {$this->attempts} attempts)";
    }
}
