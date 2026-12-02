<?php

namespace App\Domain\Scraping;

/**
 * Strategy contract for store HTTP fetching (standard rotating browser profiles vs. optional proxy).
 */
interface HttpClientStrategyInterface
{
    public function strategyKey(): string;

    /**
     * Perform an HTTP GET request cleanly without throwing unhandled Guzzle transport exceptions.
     *
     * @param  array<string, mixed>  $options
     */
    public function get(string $url, array $options = []): HttpResponseDto;
}
