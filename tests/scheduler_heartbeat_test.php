<?php
// tests/scheduler_heartbeat_test.php
// TDD Suite for Dual-Mode Background Scheduler Heartbeat:
// 1. SchedulerService::runHeartbeat() enforces 300-second cache lock throttling
// 2. Subsequent ticks within 300s return skipped=true without re-running jobs
// 3. Ticks after 300s acquire the lock and run jobs again
// 4. api/scheduler/heartbeat.php enforces authenticated session guard (HTTP 401)
// 5. assets/js/common.js schedules background heartbeat ticks for active sessions

declare(strict_types=1);

$passed = 0;
$failed = [];

function assert_true(string $name, bool $condition, string $detail = ''): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
    } else {
        $failed[] = $name . ($detail !== '' ? " ($detail)" : '');
    }
}

$rootDir = realpath(__DIR__ . '/..');
$heartbeatEndpoint = $rootDir . '/api/scheduler/heartbeat.php';
$schedulerServiceFile = $rootDir . '/app/services/SchedulerService.php';
$commonJsFile = $rootDir . '/assets/js/common.js';

assert_true(
    'api/scheduler/heartbeat.php exists',
    file_exists($heartbeatEndpoint),
    'Missing api/scheduler/heartbeat.php'
);

if (file_exists($heartbeatEndpoint)) {
    $epSrc = file_get_contents($heartbeatEndpoint) ?: '';
    assert_true(
        'api/scheduler/heartbeat.php enforces authenticated session guard returning 401',
        str_contains($epSrc, 'http_response_code(401)') && str_contains($epSrc, 'logged_in'),
        'Expected session auth check returning HTTP 401 in api/scheduler/heartbeat.php'
    );
}

$schedSrc = file_get_contents($schedulerServiceFile) ?: '';
assert_true(
    'SchedulerService defines runHeartbeat() cache-locked method',
    str_contains($schedSrc, 'function runHeartbeat('),
    'Expected runHeartbeat() method in app/services/SchedulerService.php'
);

if (str_contains($schedSrc, 'function runHeartbeat(')) {
    require_once $schedulerServiceFile;

    $tmpLockFile = sys_get_temp_dir() . '/civentral_test_heartbeat_' . uniqid('', true) . '.lock';
    @unlink($tmpLockFile);

    $runs = 0;
    $runner = static function () use (&$runs): array {
        $runs++;
        return ['executed' => true, 'jobs' => ['permit_renewals', 'surveillance_thresholds']];
    };

    $now = 1700000000;
    $first = SchedulerService::runHeartbeat(300, $tmpLockFile, $runner, $now);
    assert_true(
        'First heartbeat tick acquires lock and executes jobs',
        ($first['skipped'] ?? true) === false && $runs === 1,
        'Got: ' . json_encode($first) . " runs={$runs}"
    );

    $second = SchedulerService::runHeartbeat(300, $tmpLockFile, $runner, $now + 120);
    assert_true(
        'Second heartbeat tick within 300s is throttled and skips execution',
        ($second['skipped'] ?? false) === true && ($second['reason'] ?? '') === 'throttled' && $runs === 1,
        'Got: ' . json_encode($second) . " runs={$runs}"
    );

    $third = SchedulerService::runHeartbeat(300, $tmpLockFile, $runner, $now + 305);
    assert_true(
        'Heartbeat tick after 300s executes jobs again',
        ($third['skipped'] ?? true) === false && $runs === 2,
        'Got: ' . json_encode($third) . " runs={$runs}"
    );

    // Exception safety: lock still updates and does not stay corrupted
    $throwingRunner = static function (): array {
        throw new RuntimeException('Simulated job failure');
    };
    $fourth = SchedulerService::runHeartbeat(300, $tmpLockFile, $throwingRunner, $now + 700);
    assert_true(
        'Heartbeat handles runner exceptions gracefully and records timestamp',
        ($fourth['success'] ?? true) === false && !empty($fourth['error']) && file_exists($tmpLockFile),
        'Got: ' . json_encode($fourth)
    );

    @unlink($tmpLockFile);
}

$commonJsSrc = file_get_contents($commonJsFile) ?: '';
assert_true(
    'assets/js/common.js triggers api/scheduler/heartbeat.php on active sessions',
    str_contains($commonJsSrc, 'api/scheduler/heartbeat.php'),
    'Expected api/scheduler/heartbeat.php trigger in assets/js/common.js'
);

assert_true(
    'CLI cron runner bin/scheduler.php remains intact',
    file_exists($rootDir . '/bin/scheduler.php'),
    'Missing bin/scheduler.php'
);

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All Scheduler Heartbeat tests passed.\n";
