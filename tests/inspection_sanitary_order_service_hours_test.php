<?php
// tests/inspection_sanitary_order_service_hours_test.php
// TDD Suite for Task 5: HealthPolicy::sanitaryOrderServiceHours()
// Verifies Serve Sanitary Order By computation (Asia/Manila) and UI wiring.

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
// 1. InspectionController::computeSanitaryOrderServeBy() unit behavior
// =====================================================================
require_once $rootDir . '/app/Controllers/InspectionController.php';

assert_true(
    'InspectionController exposes static computeSanitaryOrderServeBy()',
    method_exists('InspectionController', 'computeSanitaryOrderServeBy'),
    'Expected InspectionController::computeSanitaryOrderServeBy()'
);

if (method_exists('InspectionController', 'computeSanitaryOrderServeBy')) {
    $resBefore = InspectionController::computeSanitaryOrderServeBy(
        '2026-12-01 09:00:00+08:00',
        'non_compliant',
        48,
        '2026-12-02 12:00:00+08:00'
    );
    assert_eq('48h window sets serve_by ISO to 2026-12-03T09:00:00+08:00', $resBefore['sanitary_order_serve_by'] ?? null, '2026-12-03T09:00:00+08:00');
    assert_eq('48h window display string is Dec 03, 2026 09:00 AM', $resBefore['sanitary_order_serve_by_display'] ?? null, 'Dec 03, 2026 09:00 AM');
    assert_eq('Not overdue before serve-by deadline', $resBefore['sanitary_order_service_overdue'] ?? null, false);
    assert_eq('Returns configured service hours (48)', $resBefore['sanitary_order_service_hours'] ?? null, 48);

    $resAfter = InspectionController::computeSanitaryOrderServeBy(
        '2026-12-01 09:00:00+08:00',
        'non_compliant',
        48,
        '2026-12-03 10:00:00+08:00'
    );
    assert_eq('Overdue after serve-by deadline passes', $resAfter['sanitary_order_service_overdue'] ?? null, true);

    $res24h = InspectionController::computeSanitaryOrderServeBy(
        '2026-12-01 09:00:00+08:00',
        'non_compliant',
        24,
        '2026-12-02 08:00:00+08:00'
    );
    assert_eq('Custom 24h window sets serve_by ISO to 2026-12-02T09:00:00+08:00', $res24h['sanitary_order_serve_by'] ?? null, '2026-12-02T09:00:00+08:00');
    assert_eq('Custom 24h window not overdue at 08:00', $res24h['sanitary_order_service_overdue'] ?? null, false);

    $resCompliant = InspectionController::computeSanitaryOrderServeBy(
        '2026-12-01 09:00:00+08:00',
        'compliant',
        48,
        '2026-12-05 09:00:00+08:00'
    );
    assert_true('Compliant inspection has null serve_by', array_key_exists('sanitary_order_serve_by', $resCompliant) && $resCompliant['sanitary_order_serve_by'] === null);
    assert_eq('Compliant inspection is never overdue', $resCompliant['sanitary_order_service_overdue'] ?? null, false);
}

$inspCtrlSrc = file_get_contents($rootDir . '/app/Controllers/InspectionController.php');
assert_true(
    'InspectionController::enrichInspection() merges computeSanitaryOrderServeBy()',
    str_contains($inspCtrlSrc, 'self::computeSanitaryOrderServeBy('),
    'Expected InspectionController::enrichInspection() to call self::computeSanitaryOrderServeBy()'
);

// =====================================================================
// 2. Inspections UI wiring (modules/sanitation/inspections.php)
// =====================================================================
$inspHtml = file_get_contents($rootDir . '/modules/sanitation/inspections.php');

assert_true(
    'inspections.php reads HealthPolicy::sanitaryOrderServiceHours()',
    str_contains($inspHtml, 'HealthPolicy::sanitaryOrderServiceHours()'),
    'Expected inspections.php to load $sanitaryOrderServiceHours from HealthPolicy'
);

assert_true(
    'inspections.php displays Sanitary Order service-hours policy note in rejection section',
    str_contains($inspHtml, 'Sanitary Order must be served within'),
    'Expected Sanitary Order service-hours note in #verdictRejectionSection'
);

assert_true(
    'inspections.php renders Serve Sanitary Order By card in View modal',
    str_contains($inspHtml, 'sanitary_order_serve_by_display') && str_contains($inspHtml, 'Serve Sanitary Order By'),
    'Expected Serve Sanitary Order By display in View Inspection modal'
);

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
echo "All Inspection Sanitary Order service-hours policy tests passed.\n";
