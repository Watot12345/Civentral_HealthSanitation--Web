<?php
// config/database.php
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../Core/Env.php';
require_once __DIR__ . '/../app/services/StorageService.php';

class Database
{
    private static ?Database $instance = null;
    private static mixed $curlHandle = null;
    private static array $requestMemoryCache = [];
    private static ?array $tableVersions = null;

    private static array $microCacheTables = [
        'system_settings', 'settings', 'setting_categories', 'feature_flags', 'settings_versions',
        'roles', 'role_permissions', 'employees', 'technicians', 'service_types', 'barangays'
    ];

    private static function getTableVersion(string $table): int
    {
        $vFile = __DIR__ . '/../storage/cache/table_versions.json';
        if (self::$tableVersions === null) {
            if (file_exists($vFile)) {
                self::$tableVersions = @json_decode(@file_get_contents($vFile), true) ?: [];
            } else {
                self::$tableVersions = [];
            }
        }
        return self::$tableVersions[$table] ?? 1;
    }

    private static function bumpTableVersion(string $table): void
    {
        $vFile = __DIR__ . '/../storage/cache/table_versions.json';
        if (self::$tableVersions === null) {
            if (file_exists($vFile)) {
                self::$tableVersions = @json_decode(@file_get_contents($vFile), true) ?: [];
            } else {
                self::$tableVersions = [];
            }
        }
        self::$tableVersions[$table] = time();
        @file_put_contents($vFile, json_encode(self::$tableVersions), LOCK_EX);

        // Bust AI & Analytics Caches when operational tables mutate so AI never serves stale data
        $operationalTables = [
            'patients', 'consultations', 'appointments', 'triage_queue',
            'medical_records', 'prescriptions', 'permits', 'inspections',
            'renewals', 'children', 'immunization_assessments', 'septic_tanks',
            'wastewater_invoices', 'service_requests', 'surveillance_cases',
            'surveillance_alerts', 'surveillance_contacts'
        ];
        if (in_array($table, $operationalTables, true)) {
            require_once __DIR__ . '/../app/services/CacheService.php';
            $cacheService = new CacheService();
            $cacheService->clearAnalyticsCache();
            $cacheService->clearAiSummaryCache();
        }
    }

    private string $url;
    private string $anonKey;
    private string $serviceKey;

    private function __construct()
    {
        Env::load();

        $this->url        = Env::get('SUPABASE_URL');
        $this->anonKey     = Env::get('SUPABASE_KEY');
        $this->serviceKey = Env::get('SUPABASE_SERVICE_KEY');

        if (!$this->url || !$this->anonKey) {
            throw new RuntimeException('Supabase credentials are not configured.');
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Executes a request against PostgREST.
     */
    public function query(
        string $table,
        string $method = 'GET',
        ?array $data = null,
        array $filters = [],
        array $options = [],
        ?bool $useServiceKey = null
    ): array {
        $endpoint = "{$this->url}/rest/v1/{$table}";

        $queryParams = [];
        
        // Handle filters with different operators
        foreach ($filters as $key => $value) {
            if (is_array($value)) {
                if (array_keys($value) !== range(0, count($value) - 1)) {
                    foreach ($value as $operator => $operatorValue) {
                        $queryParams[] = $key . '=' . $operator . '.' . rawurlencode((string) $operatorValue);
                    }
                } elseif (!empty($value)) {
                    $encodedValues = array_map(
                        static fn($item): string => rawurlencode((string) $item),
                        $value
                    );
                    $queryParams[] = $key . '=in.(' . implode(',', $encodedValues) . ')';
                }
            } elseif (is_string($value) && preg_match('/^(eq|gt|gte|lt|lte|neq|like|ilike|in|is)\..*/', $value)) {
                $queryParams[] = $key . '=' . rawurlencode($value);
            } else {
                $queryParams[] = $key . '=eq.' . rawurlencode((string) $value);
            }
        }

        if (!empty($options['select'])) {
            $queryParams[] = 'select=' . rawurlencode($options['select']);
        }
        if (!empty($options['order'])) {
            $orderParts = explode(',', (string)$options['order']);
            $encodedParts = array_map(static fn($p) => rawurlencode(trim($p)), $orderParts);
            $queryParams[] = 'order=' . implode(',', $encodedParts);
        }
        
        // ONLY add limit and offset if they are explicitly set
        if (isset($options['limit'])) {
            $queryParams[] = 'limit=' . (int) $options['limit'];
        }
        if (isset($options['offset'])) {
            $queryParams[] = 'offset=' . (int) $options['offset'];
        }
        
        if (!empty($options['or'])) {
            $queryParams[] = 'or=' . rawurlencode($options['or']);
        }

        if (!empty($queryParams)) {
            $endpoint .= '?' . implode('&', $queryParams);
        }

        // Server-side backend operations use serviceKey by default (if set) to bypass RLS; fallback to anonKey
        $key = ($useServiceKey === false)
            ? $this->anonKey
            : (!empty($this->serviceKey) ? $this->serviceKey : $this->anonKey);

        $headers = [
            'apikey: ' . $key,
            'Authorization: Bearer ' . $key,
            'Content-Type: application/json',
        ];

        $prefer = '';
        if ($method === 'POST' || $method === 'PATCH') {
            $prefer = 'return=representation';
            if (!empty($options['upsert'])) {
                $prefer .= ', resolution=merge-duplicates';
            } elseif (!empty($options['ignore_duplicates'])) {
                $prefer .= ', resolution=ignore-duplicates';
            }
            $headers[] = 'Prefer: ' . $prefer;
        }

        // PERFORMANCE CACHING LOGIC
        $requestCacheKey = $method . ':' . $endpoint . ':' . $key;

        // 1. In-Memory Request Cache: Instant 0ms return for repeated queries in the same HTTP request
        if ($method === 'GET' && array_key_exists($requestCacheKey, self::$requestMemoryCache)) {
            return self::$requestMemoryCache[$requestCacheKey];
        }

        // Mutation guard: writes bust in-memory cache and bump persistent table version
        if ($method !== 'GET') {
            self::$requestMemoryCache = [];
            self::bumpTableVersion($table);
        }

        // 2. Persistent Micro-Cache & Settings Cache
        require_once __DIR__ . '/../app/cache/CacheManager.php';
        $cacheManager = new \App\Cache\CacheManager();
        $isMicroCached = in_array($table, self::$microCacheTables, true);
        $cacheEnabled = false;
        $cacheDuration = 300;
        $cacheKey = '';

        if ($method === 'GET') {
            if ($isMicroCached) {
                $version = self::getTableVersion($table);
                $cacheKey = "micro_{$table}_v{$version}_" . md5($endpoint . $key);
                $cachedResult = $cacheManager->get($cacheKey);
                if ($cachedResult !== null) {
                    self::$requestMemoryCache[$requestCacheKey] = $cachedResult;
                    return $cachedResult;
                }
            } else {
                // Bypass cache for system and real-time operational tables where accuracy is critical
                $skipCache = in_array($table, [
                    'audit_logs', 'system_logs', 'activity_logs', 'scheduler_logs', 'ai_analytics_logs',
                    'backup_history', 'data_deletion_requests', 'deletion_audit_logs', 'patient_consents', 'consent_logs',
                    'user_sessions', 'triage_queue',
                    'assessment', 'consultations', 'prescriptions', 'appointments', 'medical_records',
                    'patients', 'referrals', 'children', 'growth_measurements', 'nutrition_assessments',
                    'vaccine_inventory', 'vaccine_transactions', 'immunizations', 'immunization_records', 'immunization_assessments', 'immunization_referrals', 'surveillance_cases', 'surveillance_response_teams',
                    'permits', 'permit_documents', 'payments', 'inspections', 'renewals'
                ]);

                if (!$skipCache) {
                    $settingsCache = $cacheManager->get('all_settings_dictionary');
                    if ($settingsCache !== null && is_array($settingsCache)) {
                        $cacheEnabled = $settingsCache['performance.cache_enabled'] ?? false;
                        $cacheDuration = (int)($settingsCache['performance.cache_duration'] ?? 3600);
                    }

                    if ($cacheEnabled) {
                        // Generate a unique fingerprint for this specific query
                        $cacheKey = "db_query_" . md5($endpoint . json_encode($data) . $key . $prefer);
                        $cachedResult = $cacheManager->get($cacheKey);
                        if ($cachedResult !== null) {
                            self::$requestMemoryCache[$requestCacheKey] = $cachedResult;
                            return $cachedResult;
                        }
                    }
                }
            }
        }

        if (self::$curlHandle === null || (!is_resource(self::$curlHandle) && !(self::$curlHandle instanceof \CurlHandle))) {
            self::$curlHandle = curl_init();
            $timeout = (int)(Env::get('DB_CONNECTION_TIMEOUT') ?: 15);
            $idleTimeout = (int)(Env::get('DB_MAX_IDLE_TIMEOUT') ?: 120);

            curl_setopt(self::$curlHandle, CURLOPT_RETURNTRANSFER, true);
            curl_setopt(self::$curlHandle, CURLOPT_TIMEOUT, $timeout);
            curl_setopt(self::$curlHandle, CURLOPT_CONNECTTIMEOUT, min(5, $timeout));
            curl_setopt(self::$curlHandle, CURLOPT_TCP_KEEPALIVE, 1);
            curl_setopt(self::$curlHandle, CURLOPT_TCP_KEEPIDLE, $idleTimeout);
            curl_setopt(self::$curlHandle, CURLOPT_TCP_KEEPINTVL, 60);
            curl_setopt(self::$curlHandle, CURLOPT_FORBID_REUSE, false);
            curl_setopt(self::$curlHandle, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt(self::$curlHandle, CURLOPT_SSL_VERIFYHOST, 2);
        }

        $ch = self::$curlHandle;
        curl_setopt($ch, CURLOPT_URL, $endpoint);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, '');
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        if ($curlError) {
            // In case of broken connection, reset handle
            if (is_resource(self::$curlHandle) || self::$curlHandle instanceof \CurlHandle) {
                @curl_close(self::$curlHandle);
            }
            self::$curlHandle = null;
            throw new RuntimeException("Database connection error: {$curlError}");
        }

        if ($httpCode >= 400) {
            error_log("Supabase error [{$httpCode}] on {$table}: {$response}");
            $errorDetails = '';
            $decodedError = json_decode($response, true);
            if (is_array($decodedError) && !empty($decodedError['message'])) {
                $errorDetails = ': ' . $decodedError['message'];
                if (!empty($decodedError['details'])) {
                    $errorDetails .= ' (' . $decodedError['details'] . ')';
                }
            } else {
                $errorDetails = ': ' . $response;
            }
            throw new RuntimeException("Database request failed with status {$httpCode}{$errorDetails}");
        }

        $decoded = json_decode($response, true);
        $result = $decoded ?? [];

        // Save successful GET requests to memory and persistent cache
        if ($method === 'GET' && $httpCode >= 200 && $httpCode < 300) {
            self::$requestMemoryCache[$requestCacheKey] = $result;

            if ($isMicroCached && !empty($cacheKey)) {
                $cacheManager->set($cacheKey, $result, 300);
            } elseif ($cacheEnabled && !empty($cacheKey)) {
                $cacheManager->set($cacheKey, $result, $cacheDuration);
            }
        }

        return $result;
    }

    public function select(string $table, array $filters = [], array $options = [], ?bool $useServiceKey = null): array
    {
        return $this->query($table, 'GET', null, $filters, $options, $useServiceKey);
    }

    /**
     * Fetch multiple tables concurrently in a single parallel HTTP round-trip (ultra-fast)
     * Supports both indexed arrays of table names: ['patients', 'consultations']
     * and associative configs: ['patients' => ['select' => 'id,created_at', 'limit' => 1000]]
     */
    public function multiSelect(array $tables, ?bool $useServiceKey = null): array
    {
        if (empty($tables)) return [];
        $mh = curl_multi_init();
        $handles = [];
        $key = ($useServiceKey === false)
            ? $this->anonKey
            : (!empty($this->serviceKey) ? $this->serviceKey : $this->anonKey);
        $headers = [
            'apikey: ' . $key,
            'Authorization: Bearer ' . $key,
            'Content-Type: application/json',
        ];

        foreach ($tables as $keyOrTable => $config) {
            $tableName = is_array($config) ? ($config['table'] ?? (string)$keyOrTable) : (string)$config;
            $resultKey = is_string($keyOrTable) && !is_numeric($keyOrTable) ? $keyOrTable : $tableName;

            $endpoint = "{$this->url}/rest/v1/{$tableName}";
            $queryParams = [];

            if (is_array($config)) {
                // Filters
                if (!empty($config['filters']) && is_array($config['filters'])) {
                    foreach ($config['filters'] as $fKey => $fVal) {
                        if (is_array($fVal)) {
                            if (array_keys($fVal) !== range(0, count($fVal) - 1)) {
                                foreach ($fVal as $op => $opVal) {
                                    $queryParams[] = $fKey . '=' . $op . '.' . rawurlencode((string)$opVal);
                                }
                            } elseif (!empty($fVal)) {
                                $enc = array_map(static fn($i): string => rawurlencode((string)$i), $fVal);
                                $queryParams[] = $fKey . '=in.(' . implode(',', $enc) . ')';
                            }
                        } elseif (is_string($fVal) && preg_match('/^(eq|gt|gte|lt|lte|neq|like|ilike|in|is)\..*/', $fVal)) {
                            $queryParams[] = $fKey . '=' . rawurlencode($fVal);
                        } else {
                            $queryParams[] = $fKey . '=eq.' . rawurlencode((string)$fVal);
                        }
                    }
                }

                $select = $config['select'] ?? '*';
                $queryParams[] = 'select=' . rawurlencode($select);

                if (!empty($config['order'])) {
                    $orderParts = explode(',', (string)$config['order']);
                    $encodedParts = array_map(static fn($p) => rawurlencode(trim($p)), $orderParts);
                    $queryParams[] = 'order=' . implode(',', $encodedParts);
                }
                if (isset($config['limit'])) {
                    $queryParams[] = 'limit=' . (int)$config['limit'];
                }
                if (isset($config['offset'])) {
                    $queryParams[] = 'offset=' . (int)$config['offset'];
                }
            } else {
                $queryParams[] = 'select=*';
            }

            $endpoint .= '?' . implode('&', $queryParams);

            $ch = curl_init($endpoint);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_multi_add_handle($mh, $ch);
            $handles[$resultKey] = $ch;
        }

        $running = null;
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running > 0) {
                curl_multi_select($mh, 0.1);
            }
        } while ($running > 0 && $status === CURLM_OK);

        $results = [];
        foreach ($handles as $resultKey => $ch) {
            $content = curl_multi_getcontent($ch);
            $decoded = json_decode($content, true);
            $results[$resultKey] = is_array($decoded) ? $decoded : [];
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);

        return $results;
    }

    public function insert(string $table, array $data, ?bool $useServiceKey = null, array $options = []): array
    {
        return $this->query($table, 'POST', $data, [], $options, $useServiceKey);
    }

    public function upsert(string $table, array $data, ?bool $useServiceKey = null): array
    {
        return $this->insert($table, $data, $useServiceKey, ['upsert' => true]);
    }

    public function update(string $table, array $data, array $filters, ?bool $useServiceKey = null): array
    {
        return $this->query($table, 'PATCH', $data, $filters, [], $useServiceKey);
    }

    public function delete(string $table, array $filters, ?bool $useServiceKey = null): array
    {
        return $this->query($table, 'DELETE', null, $filters, [], $useServiceKey);
    }
    
    /**
     * Get count of records - removes limit/offset for accurate counting
     */
    public function count(string $table, array $filters = [], array $options = []): int
    {
        try {
            // IMPORTANT: Remove limit and offset for counting
            unset($options['limit']);
            unset($options['offset']);
            unset($options['order']);
            
            // Only select 'id' to reduce data transfer
            $options['select'] = 'id';
            
            $results = $this->select($table, $filters, $options);
            return count($results);
        } catch (\Exception $e) {
            error_log("Database count error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Uploads a file to Supabase Storage bucket and returns its public CDN URL.
     * Delegates to \App\Services\StorageService.
     */
    public function uploadStorage(string $bucket, string $remotePath, string $localFilePath, string $mimeType = 'image/jpeg'): ?string
    {
        return \App\Services\StorageService::getInstance()->upload($bucket, $remotePath, $localFilePath, $mimeType);
    }

    /**
     * Formats bytes into human-readable representation (B, KB, MB, GB, TB).
     * Delegates to \App\Services\StorageService.
     */
    public static function formatBytes(float|int $bytes, int $precision = 1): string
    {
        return \App\Services\StorageService::formatBytes($bytes, $precision);
    }

    /**
     * Lists all registered Supabase Storage buckets.
     * Delegates to \App\Services\StorageService.
     */
    public function listBuckets(): array
    {
        return \App\Services\StorageService::getInstance()->listBuckets();
    }

    /**
     * Fetches real-time Supabase Object Storage metrics across all buckets with caching.
     * Delegates to \App\Services\StorageService.
     */
    public function getStorageMetrics(bool $forceRefresh = false): array
    {
        return \App\Services\StorageService::getInstance()->getMetrics($forceRefresh);
    }

    /**
     * Measures Supabase PostgreSQL response latency and live record statistics with caching.
     * Delegates to \App\Services\SystemMetricsService.
     */
    public function getDatabaseMetrics(bool $forceRefresh = false): array
    {
        require_once __DIR__ . '/../app/services/SystemMetricsService.php';
        return \App\Services\SystemMetricsService::getInstance()->getMetrics($forceRefresh);
    }
}