<?php
// api/dashboard_revalidate.php
// Stale-While-Revalidate background cache refresher for pages/dashboard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if (empty($_SESSION['logged_in'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Release PHP session lock immediately so parallel requests aren't blocked
session_write_close();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/services/CacheService.php';
require_once __DIR__ . '/../app/Models/ActivityLog.php';

$cache = new CacheService();
$db    = Database::getInstance();

$changed = [
    'activities' => false,
    'storage'    => false,
    'db'         => false,
];

$freshStorage = null;
$freshDb      = null;

// 1. Revalidate recent activity logs (60s TTL)
try {
    $existingAct = $cache->getStale('dash_activity_logs_20');
    $freshLogs   = (new ActivityLog())->all(['limit' => 20]);
    $oldHash     = $existingAct ? md5(json_encode($existingAct['data'])) : '';
    $newHash     = md5(json_encode($freshLogs));
    if ($oldHash !== $newHash) {
        $changed['activities'] = true;
    }
    $cache->set('dash_activity_logs_20', $freshLogs, 60);
} catch (\Throwable $e) {
    error_log('dashboard_revalidate activities error: ' . $e->getMessage());
}

// 2. Revalidate Supabase storage metrics (180s TTL)
try {
    $existingStorage = $cache->getStale('dash_storage_metrics');
    $freshStorage    = $db->getStorageMetrics();
    $oldHash         = $existingStorage ? md5(json_encode($existingStorage['data'])) : '';
    $newHash         = md5(json_encode($freshStorage));
    if ($oldHash !== $newHash) {
        $changed['storage'] = true;
    }
    $cache->set('dash_storage_metrics', $freshStorage, 180);
} catch (\Throwable $e) {
    error_log('dashboard_revalidate storage error: ' . $e->getMessage());
}

// 3. Revalidate Supabase database health metrics (180s TTL)
try {
    $existingDb = $cache->getStale('dash_db_metrics');
    $freshDb    = $db->getDatabaseMetrics();
    $oldHash    = $existingDb ? md5(json_encode($existingDb['data'])) : '';
    $newHash    = md5(json_encode($freshDb));
    if ($oldHash !== $newHash) {
        $changed['db'] = true;
    }
    $cache->set('dash_db_metrics', $freshDb, 180);
} catch (\Throwable $e) {
    error_log('dashboard_revalidate db error: ' . $e->getMessage());
}

// 4. Revalidate DashboardService 13-table core metrics (180s TTL)
$changed['core_metrics'] = false;
try {
    require_once __DIR__ . '/../app/services/DashboardService.php';
    $existingCore = $cache->getStale('dash_core_metrics');
    $oldHash      = $existingCore ? md5(json_encode($existingCore['data'])) : '';
    $freshCore    = \App\Services\DashboardService::getInstance()->getDashboardMetrics(true);
    $newHash      = md5(json_encode($freshCore));
    if ($oldHash !== $newHash) {
        $changed['core_metrics'] = true;
    }
} catch (\Throwable $e) {
    error_log('dashboard_revalidate core_metrics error: ' . $e->getMessage());
}

echo json_encode([
    'success'     => true,
    'any_changed' => ($changed['activities'] || $changed['storage'] || $changed['db'] || $changed['core_metrics']),
    'changed'     => $changed,
    'storage'     => $freshStorage,
    'db'          => $freshDb,
]);
