<?php
// tests/api_auth_hardening_test.php
// TDD Suite enforcing authentication guards on sensitive API endpoints:
// 1. api/export.php requires authenticated session (HTTP 401)
// 2. api/drugs.php requires authenticated session (HTTP 401) and has no empty($_SESSION['role']) bypass
// 3. api/reports/schedule.php requires authenticated session (HTTP 401) or CLI/CRON_SECRET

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

// 1. api/export.php
$exportSrc = file_get_contents($rootDir . '/api/export.php') ?: '';
assert_true(
    'api/export.php starts session and enforces logged_in authentication returning 401',
    str_contains($exportSrc, 'session_start()')
        && str_contains($exportSrc, 'logged_in')
        && str_contains($exportSrc, 'http_response_code(401)'),
    'Expected session auth guard returning HTTP 401 in api/export.php'
);

// 2. api/drugs.php
$drugsSrc = file_get_contents($rootDir . '/api/drugs.php') ?: '';
assert_true(
    'api/drugs.php enforces logged_in authentication returning 401',
    str_contains($drugsSrc, 'logged_in')
        && str_contains($drugsSrc, 'http_response_code(401)'),
    'Expected logged_in session auth guard returning HTTP 401 in api/drugs.php'
);
assert_true(
    'api/drugs.php does not contain empty($_SESSION[\'role\']) RBAC bypass',
    !str_contains($drugsSrc, "empty(\$_SESSION['role']) ||"),
    'Found insecure empty($_SESSION[\'role\']) || bypass in api/drugs.php'
);

// 3. api/reports/schedule.php
$scheduleSrc = file_get_contents($rootDir . '/api/reports/schedule.php') ?: '';
assert_true(
    'api/reports/schedule.php enforces logged_in authentication returning 401',
    str_contains($scheduleSrc, 'logged_in')
        && str_contains($scheduleSrc, 'http_response_code(401)'),
    'Expected logged_in session auth guard returning HTTP 401 in api/reports/schedule.php'
);

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All API Auth Hardening tests passed.\n";
