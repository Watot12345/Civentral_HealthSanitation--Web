<?php
// api/scheduler/heartbeat.php
// Session-authenticated background scheduler heartbeat endpoint.
// Runs due background jobs at most once every 5 minutes via cache lock,
// enabling full automation even on XAMPP / environments without OS crontab.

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

// Release session lock immediately so other staff tabs are never blocked
session_write_close();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/services/SchedulerService.php';

$result = SchedulerService::runHeartbeat(300);
echo json_encode($result);
