<?php
// app/services/CacheService.php

require_once __DIR__ . '/../../Core/Env.php';

class CacheService
{
    private string $cacheDir;

    public function __construct(?string $cacheDir = null)
    {
        $this->cacheDir = $cacheDir ?: __DIR__ . '/../../storage/cache';
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
    }

    /**
     * Retrieve cached value if valid, or return default
     */
    public function get(string $key, $default = null)
    {
        Env::load();
        $enabled = Env::get('ENABLE_CACHE');
        if ($enabled === 'false' || $enabled === '0' || $enabled === false) {
            return $default; // Bypass cache for developers when disabled in .env
        }

        $file = $this->getFilePath($key);
        if (!file_exists($file)) {
            return $default;
        }

        $raw = @file_get_contents($file);
        if (!$raw) {
            return $default;
        }

        $payload = json_decode($raw, true);
        if (!$payload || !isset($payload['expires_at'])) {
            return $default;
        }

        if (time() > $payload['expires_at']) {
            @unlink($file); // Expired cache entry
            return $default;
        }

        return $payload['data'] ?? $default;
    }

    /**
     * Retrieve cached value even if expired (for Stale-While-Revalidate).
     * Returns ['data' => mixed, 'is_stale' => bool, 'created_at' => int] or null if missing.
     */
    public function getStale(string $key): ?array
    {
        Env::load();
        $enabled = Env::get('ENABLE_CACHE');
        if ($enabled === 'false' || $enabled === '0' || $enabled === false) {
            return null;
        }

        $file = $this->getFilePath($key);
        if (!file_exists($file)) {
            return null;
        }

        $raw = @file_get_contents($file);
        if (!$raw) {
            return null;
        }

        $payload = json_decode($raw, true);
        if (!$payload || !isset($payload['expires_at']) || !array_key_exists('data', $payload)) {
            return null;
        }

        return [
            'data'       => $payload['data'],
            'is_stale'   => time() > (int)$payload['expires_at'],
            'created_at' => (int)($payload['created_at'] ?? 0),
        ];
    }

    /**
     * Store item in cache with TTL in seconds (default: 300s = 5 mins)
     */
    public function set(string $key, $data, int $ttlSeconds = 300): bool
    {
        Env::load();
        $enabled = Env::get('ENABLE_CACHE');
        if ($enabled === 'false' || $enabled === '0' || $enabled === false) {
            return false;
        }

        $file = $this->getFilePath($key);
        $payload = [
            'key'        => $key,
            'created_at' => time(),
            'expires_at' => time() + $ttlSeconds,
            'data'       => $data
        ];

        return (bool)@file_put_contents($file, json_encode($payload, JSON_PRETTY_PRINT));
    }

    /**
     * Remember pattern: Return cached data or execute callback to generate and cache
     */
    public function remember(string $key, int $ttlSeconds, callable $callback)
    {
        $cached = $this->get($key);
        if ($cached !== null) {
            return [
                'data' => $cached,
                'hit'  => true
            ];
        }

        $fresh = $callback();
        $this->set($key, $fresh, $ttlSeconds);

        return [
            'data' => $fresh,
            'hit'  => false
        ];
    }

    /**
     * Clear all cached files
     */
    public function flush(): void
    {
        $files = glob($this->cacheDir . '/*.cache');
        if (is_array($files)) {
            foreach ($files as $f) {
                @unlink($f);
            }
        }
    }

    /**
     * Delete a specific cache key
     */
    public function delete(string $key): bool
    {
        $file = $this->getFilePath($key);
        if (file_exists($file)) {
            return @unlink($file);
        }
        return true;
    }

    /**
     * Clear only analytics cache files
     */
    public function clearAnalyticsCache(): void
    {
        $files = glob($this->cacheDir . '/analytics_*.cache');
        if (is_array($files)) {
            foreach ($files as $f) {
                @unlink($f);
            }
        }
        // Also scan and clean up any legacy analytics files
        $allCache = glob($this->cacheDir . '/*.cache');
        if (is_array($allCache)) {
            foreach ($allCache as $f) {
                $content = @file_get_contents($f);
                if ($content && str_contains($content, '"key": "analytics_')) {
                    @unlink($f);
                }
            }
        }
    }

    /**
     * Clear all cached Groq and Gemini AI natural language report summaries
     */
    public function clearAiSummaryCache(): void
    {
        $files = array_merge(
            glob($this->cacheDir . '/groq_report_summary_*.json') ?: [],
            glob($this->cacheDir . '/report_summary_*.json') ?: []
        );
        foreach ($files as $f) {
            @unlink($f);
        }
    }

    private function getFilePath(string $key): string
    {
        $prefix = str_starts_with($key, 'analytics_') ? 'analytics_' : '';
        $safeName = $prefix . md5($key) . '.cache';
        return $this->cacheDir . '/' . $safeName;
    }
}
