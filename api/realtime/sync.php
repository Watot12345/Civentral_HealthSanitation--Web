<?php
// api/realtime/sync.php
// Session-authenticated delta-sync endpoint for hybrid real-time updates.
// Safely detects both staff ERP writes and Citizen App Edge Function writes
// even when Supabase anon RLS policies are locked down.

declare(strict_types=1);

require_once __DIR__ . '/../../Core/Env.php';
Env::load();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (empty($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required.',
    ]);
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/services/RealtimeSyncService.php';
require_once __DIR__ . '/../../app/services/NotificationService.php';

$since = trim((string)($_GET['since'] ?? ''));
if ($since === '') {
    $since = date('c', time() - 30);
}

$modulesParam = trim((string)($_GET['modules'] ?? ''));
$requestedModules = null;
if ($modulesParam !== '') {
    $requestedModules = array_values(array_filter(array_map('trim', explode(',', $modulesParam))));
}

$role = (string)($_SESSION['role'] ?? $_SESSION['user_role'] ?? '');
$department = (string)($_SESSION['department'] ?? $_SESSION['user_department'] ?? '');

try {
    $syncService = new RealtimeSyncService();
    $payload = $syncService->getDeltaSince($since, $role, $department, $requestedModules);

    // Include unread notification count for live top-bar bell refresh
    $unreadCount = 0;
    try {
        $notifService = new NotificationService();
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $items = $notifService->getNotifications(15);
        $readIds = $userId > 0 ? $notifService->getUserReadIds($userId) : [];
        foreach ($items as $item) {
            $nid = (string)($item['id'] ?? '');
            if ($nid !== '' && !in_array($nid, $readIds, true)) {
                $unreadCount++;
            }
        }
    } catch (\Throwable $ignored) {
        // Non-blocking: delta payload still succeeds
    }

    $payload['unread_notifications'] = $unreadCount;
    echo json_encode($payload);
} catch (\Throwable $e) {
    error_log('api/realtime/sync.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Realtime sync temporarily unavailable.',
    ]);
}
