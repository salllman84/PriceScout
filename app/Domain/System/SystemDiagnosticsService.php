<?php

namespace App\Domain\System;

use App\Domain\Catalog\CatalogGuardrailService;
use App\Domain\Currency\CurrencyRateService;
use App\Domain\Pricing\CompetitorMatrixService;
use App\Domain\Search\SearchSynonymService;
use App\Domain\Trust\StoreReliabilityScorer;
use App\Services\CatalogNavigationService;
use App\Services\SiteSettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use Throwable;

/**
 * Collects runtime diagnostics, row counts across core tables,
 * and granular cache status/flushing controls for /admin/system.
 */
class SystemDiagnosticsService
{
    /**
     * @return array<string, array{label: string, description: string, keys: list<string>}>
     */
    public function cacheScopes(): array
    {
        return [
            'navigation' => [
                'label' => 'Department Navigation Menu',
                'description' => '5-department header menu and subcategory/brand counts',
                'keys' => [CatalogNavigationService::CACHE_KEY_MENU],
            ],
            'homepage' => [
                'label' => 'Homepage Showcase Cards',
                'description' => 'Hero counters, department grids, and price-drop strips',
                'keys' => [CatalogNavigationService::CACHE_KEY_HOME],
            ],
            'settings' => [
                'label' => 'Marketing & Site Settings',
                'description' => 'Announcement bar, GA4 ID, and AdSense configuration',
                'keys' => [SiteSettingsService::CACHE_KEY],
            ],
            'competitor_matrix' => [
                'label' => 'Competitor Price-Gap Matrix',
                'description' => 'Store win rates and multi-store delta aggregations',
                'keys' => [CompetitorMatrixService::CACHE_KEY],
            ],
            'store_reliability' => [
                'label' => 'Store Reliability Scores',
                'description' => 'Cached 0.0-5.0 star reliability badges across all stores',
                'keys' => [StoreReliabilityScorer::CACHE_KEY],
            ],
            'search_synonyms' => [
                'label' => 'Search Synonym Dictionary',
                'description' => 'Approved query expansion & typo alias map',
                'keys' => [SearchSynonymService::CACHE_KEY],
            ],
            'currency_rates' => [
                'label' => 'Multi-Currency FX Rates',
                'description' => 'Effective PKR conversion multipliers and spreads',
                'keys' => [CurrencyRateService::CACHE_KEY],
            ],
            'catalog_guardrails' => [
                'label' => 'Brand Aliases & Quarantine Rules',
                'description' => 'Dynamic scraper quarantine rules & brand normalization map',
                'keys' => [CatalogGuardrailService::CACHE_KEY],
            ],
        ];
    }

    /**
     * @return list<string> Flushed cache key identifiers
     */
    public function flushCacheScope(string $scope): array
    {
        $scopes = $this->cacheScopes();

        if ($scope === 'all') {
            CatalogNavigationService::clearCache();
            $flushed = [];
            foreach ($scopes as $meta) {
                foreach ($meta['keys'] as $key) {
                    Cache::forget($key);
                    $flushed[] = $key;
                }
            }

            return array_values(array_unique($flushed));
        }

        if (! isset($scopes[$scope])) {
            return [];
        }

        if ($scope === 'currency_rates') {
            CurrencyRateService::clearCache();
        } elseif ($scope === 'catalog_guardrails') {
            CatalogGuardrailService::clearCache();
        }

        $flushed = [];
        foreach ($scopes[$scope]['keys'] as $key) {
            Cache::forget($key);
            $flushed[] = $key;
        }

        return $flushed;
    }

    /**
     * Collect runtime environment, database TLS, OPcache, Git commit, cache presence, and table counts.
     *
     * @return array<string, mixed>
     */
    public function gather(): array
    {
        $opcacheEnabled = false;
        $opcacheUsedMb = null;
        if (function_exists('opcache_get_status')) {
            try {
                $status = @opcache_get_status(false);
                if (is_array($status) && ! empty($status['opcache_enabled'])) {
                    $opcacheEnabled = true;
                    $usedBytes = (float) ($status['memory_usage']['used_memory'] ?? 0);
                    $opcacheUsedMb = round($usedBytes / (1024 * 1024), 2);
                }
            } catch (Throwable) {
                $opcacheEnabled = false;
            }
        }

        $connectionName = (string) config('database.default');
        $dbDriver = DB::connection()->getDriverName();
        $mysqlOptions = (array) config("database.connections.{$connectionName}.options", []);
        $dbTls = isset($mysqlOptions[PDO::MYSQL_ATTR_SSL_CA])
            || ! empty(env('MYSQL_ATTR_SSL_CA'))
            || ! empty(env('DB_SSL_CA'));

        $tableNames = [
            'stores',
            'products',
            'store_listings',
            'price_histories',
            'outbound_click_events',
            'search_logs',
            'audit_logs',
            'price_alerts',
        ];

        $tableCounts = [];
        $totalTrackedRows = 0;
        foreach ($tableNames as $table) {
            try {
                $count = Schema::hasTable($table) ? (int) DB::table($table)->count() : 0;
            } catch (Throwable) {
                $count = 0;
            }
            $tableCounts[$table] = $count;
            $totalTrackedRows += $count;
        }

        $cacheStatuses = [];
        foreach ($this->cacheScopes() as $key => $meta) {
            $warm = false;
            foreach ($meta['keys'] as $cacheKey) {
                try {
                    if (Cache::has($cacheKey)) {
                        $warm = true;
                        break;
                    }
                } catch (Throwable) {
                    // Ignore transient cache backend checks
                }
            }
            $cacheStatuses[$key] = array_merge($meta, ['warm' => $warm]);
        }

        return [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'app_env' => (string) config('app.env'),
            'opcache_enabled' => $opcacheEnabled,
            'opcache_used_mb' => $opcacheUsedMb,
            'db_driver' => $dbDriver,
            'db_tls_enabled' => $dbTls,
            'cache_driver' => (string) config('cache.default'),
            'session_driver' => (string) config('session.driver'),
            'git_sha' => $this->resolveGitSha(),
            'table_counts' => $tableCounts,
            'total_tracked_rows' => $totalTrackedRows,
            'cache_scopes' => $cacheStatuses,
        ];
    }

    private function resolveGitSha(): string
    {
        foreach (['RAILWAY_GIT_COMMIT_SHA', 'GITHUB_SHA', 'GIT_COMMIT_SHA'] as $envKey) {
            $val = env($envKey);
            if (is_string($val) && trim($val) !== '') {
                return substr(trim($val), 0, 8);
            }
        }

        $headPath = base_path('.git/HEAD');
        if (is_readable($headPath)) {
            $head = trim((string) @file_get_contents($headPath));
            if (str_starts_with($head, 'ref: ')) {
                $refRel = trim(substr($head, 5));
                $refPath = base_path('.git/'.$refRel);
                if (is_readable($refPath)) {
                    $sha = trim((string) @file_get_contents($refPath));
                    if ($sha !== '') {
                        return substr($sha, 0, 8);
                    }
                }
            } elseif (preg_match('/^[0-9a-f]{7,40}$/i', $head) === 1) {
                return substr($head, 0, 8);
            }
        }

        return 'local';
    }
}
