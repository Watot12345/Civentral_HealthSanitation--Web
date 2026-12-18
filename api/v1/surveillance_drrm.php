<?php
// api/v1/surveillance_drrm.php
// Read-Only, RA 10173-Compliant Anonymized Health Surveillance API for
// City Disaster Risk Reduction & Management (CDRRMO / DRRM).
// Authentication: X-API-Key header (or Authorization: Bearer <key>) matching DRRM_API_KEY in .env

declare(strict_types=1);
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../../Core/Env.php';
Env::load();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method Not Allowed. This DRRM feed is strictly read-only (GET).',
    ]);
    exit;
}

require_once __DIR__ . '/../../app/services/RateLimiterService.php';
require_once __DIR__ . '/../../app/services/DrrmSurveillanceFeedService.php';

// 1. Rate Limit (60 requests / minute per client IP)
$limiter = new RateLimiterService();
$ipKey = 'drrm_api_' . hash('sha256', $limiter->getClientIp());
$rateStatus = $limiter->hit($ipKey, 60, 60);
if (empty($rateStatus['allowed'])) {
    http_response_code(429);
    echo json_encode([
        'status' => 'error',
        'message' => 'Rate limit exceeded. Maximum 60 requests per minute.',
    ]);
    exit;
}

// 2. Verify X-API-Key / Bearer Token against DRRM_API_KEY
$providedKey = trim((string)($_SERVER['HTTP_X_API_KEY'] ?? ''));
if ($providedKey === '' && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
    if (preg_match('/^Bearer\s+(.+)$/i', trim((string)$_SERVER['HTTP_AUTHORIZATION']), $m)) {
        $providedKey = trim($m[1]);
    }
}

$configuredKey = (string)Env::get('DRRM_API_KEY', '');
$appEnv = (string)Env::get('APP_ENV', 'production');
$auth = DrrmSurveillanceFeedService::verifyApiKey($providedKey, $configuredKey, $appEnv);
if (!$auth['ok']) {
    http_response_code($auth['http_code']);
    echo json_encode([
        'status' => 'error',
        'message' => $auth['message'],
    ]);
    exit;
}

// 3. Gather & strictly anonymize surveillance cases + active outbreak alerts
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/services/SurveillanceService.php';
require_once __DIR__ . '/../../app/services/AlertService.php';
require_once __DIR__ . '/../../app/Models/ActivityLog.php';

$from = trim((string)($_GET['from'] ?? date('Y-m-d', strtotime('-30 days'))));
$to = trim((string)($_GET['to'] ?? date('Y-m-d')));
$barangay = trim((string)($_GET['barangay'] ?? ''));
$disease = trim((string)($_GET['disease'] ?? ''));

try {
    $survService = new SurveillanceService();
    $cases = $survService->getAllUnifiedCases($from ?: null, $to ?: null, $barangay ?: null);

    $alerts = [];
    try {
        $alertService = new AlertService();
        if (method_exists($alertService, 'getActiveAlerts')) {
            $alerts = $alertService->getActiveAlerts();
        }
    } catch (\Throwable $alertErr) {
        error_log('api/v1/surveillance_drrm.php alert fetch notice: ' . $alertErr->getMessage());
    }

    $feed = DrrmSurveillanceFeedService::buildAnonymizedFeed($cases, is_array($alerts) ? $alerts : [], [
        'from' => $from,
        'to' => $to,
        'barangay' => $barangay,
        'disease' => $disease,
    ]);

    // Audit log external DRRM data access (RA 10173 traceability)
    try {
        $log = new ActivityLog();
        $log->log('DRRM Surveillance Feed Accessed', [
            'user_name' => 'DRRM External API Client',
            'role' => 'Inter-Department Integration',
            'module' => 'Health Surveillance',
            'details' => sprintf(
                'Served anonymized barangay feed (%d cases, %d barangays) from=%s to=%s',
                (int)($feed['summary']['total_cases'] ?? 0),
                (int)($feed['summary']['affected_barangays'] ?? 0),
                $from,
                $to
            ),
            'status' => 'Success',
        ]);
    } catch (\Throwable $ignored) {
    }

    http_response_code(200);
    echo json_encode($feed, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $e) {
    error_log('api/v1/surveillance_drrm.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Unable to compile surveillance feed right now.',
    ]);
}
