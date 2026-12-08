<?php
// tests/notification_and_patient_bugfixes_test.php
// TDD Suite for:
// 1. NotificationService URL integrity (no 404 routes like child_registry.php)
// 2. PatientController::generateNextPatientId() collision-free ID generation

$passed = 0;
$failed = [];

function assert_eq(string $name, mixed $actual, mixed $expected): void
{
    global $passed, $failed;
    if ($actual === $expected) {
        $passed++;
    } else {
        $failed[] = sprintf(
            "%s\n  expected: %s\n  actual:   %s",
            $name,
            var_export($expected, true),
            var_export($actual, true)
        );
    }
}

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

// =====================================================================
// 1. NotificationService URL Integrity (No 404 Module Targets)
// =====================================================================
$notifServiceSrc = file_get_contents($rootDir . '/app/services/NotificationService.php');

assert_true(
    'NotificationService does not reference non-existent child_registry.php',
    !str_contains($notifServiceSrc, 'child_registry.php'),
    'Found broken reference to modules/immunization/child_registry.php'
);

assert_true(
    'NotificationService links child notifications to modules/immunization/child_records.php',
    str_contains($notifServiceSrc, "site_url('modules/immunization/child_records.php')"),
    'Expected child notifications to link to modules/immunization/child_records.php'
);

preg_match_all("/site_url\(['\"]([^'\"]+)['\"]\)/", $notifServiceSrc, $urlMatches);
$notifPaths = array_unique($urlMatches[1] ?? []);
assert_true(
    'NotificationService defines at least 5 module URLs',
    count($notifPaths) >= 5,
    'Found only ' . count($notifPaths) . ' URLs'
);

foreach ($notifPaths as $relPath) {
    $cleanPath = parse_url($relPath, PHP_URL_PATH);
    $fullPath = $rootDir . '/' . ltrim($cleanPath, '/');
    assert_true(
        "NotificationService target exists on disk: {$cleanPath}",
        file_exists($fullPath),
        "Missing file: {$fullPath}"
    );
}

// =====================================================================
// 2. PatientController Collision-Free Patient ID Generation
// =====================================================================
$patientCtrlSrc = file_get_contents($rootDir . '/app/Controllers/PatientController.php');

assert_true(
    'PatientController no longer hardcodes P-2024- prefix in store/import',
    !str_contains($patientCtrlSrc, "'P-2024-'"),
    'Found hardcoded P-2024- ID generation that causes 409 duplicate key errors'
);

require_once $rootDir . '/app/Controllers/PatientController.php';

assert_true(
    'PatientController exposes static generateNextPatientId(array $existingPatients, ?string $year = null)',
    method_exists('PatientController', 'generateNextPatientId'),
    'Expected PatientController::generateNextPatientId() helper'
);

if (method_exists('PatientController', 'generateNextPatientId')) {
    // Exact production failure scenario: older P-2024-001 exists, latest row is P-1094
    $mixedPatients = [
        ['id' => 1, 'patient_id' => 'P-2024-001'],
        ['id' => 2, 'patient_id' => 'P-2024-002'],
        ['id' => 94, 'patient_id' => 'P-1094'],
    ];
    $next2026 = PatientController::generateNextPatientId($mixedPatients, '2026');
    assert_eq('Generates P-2026-001 when no 2026 IDs exist yet (never collides with P-2024-001)', $next2026, 'P-2026-001');

    // Even if called for 2024 with latest row P-1094, must NOT collide with P-2024-001 or P-2024-002
    $next2024 = PatientController::generateNextPatientId($mixedPatients, '2024');
    assert_eq('Generates P-2024-003 even when latest row has non-matching format P-1094', $next2024, 'P-2024-003');

    // Out-of-order and gaps for current year
    $gapped = [
        ['id' => 10, 'patient_id' => 'P-2026-005'],
        ['id' => 11, 'patient_id' => 'P-2026-002'],
        ['id' => 12, 'patient_id' => 'P-1095'],
    ];
    assert_eq('Finds max sequence across all rows regardless of order', PatientController::generateNextPatientId($gapped, '2026'), 'P-2026-006');

    // Empty database starts cleanly at 001
    assert_eq('Empty patient list starts at P-2026-001', PatientController::generateNextPatientId([], '2026'), 'P-2026-001');
}

// =====================================================================
// Summary
// =====================================================================
echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All Notification & Patient bugfix tests passed.\n";
