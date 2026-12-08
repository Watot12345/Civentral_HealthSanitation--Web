<?php
// tests/permit_inspection_timing_policy_test.php
// TDD Suite for Task 6: HealthPolicy::inspectionTiming() (pre_issuance vs post_issuance)
// Verifies PermitRecordsController::evaluateApprovalGate() and wiring across permit controllers & UI.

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
// 1. PermitRecordsController::evaluateApprovalGate() unit behavior
// =====================================================================
require_once $rootDir . '/app/Controllers/PermitRecordsController.php';

assert_true(
    'PermitRecordsController exposes static evaluateApprovalGate(bool $isPaid, bool $hasPassedInspection, ?string $inspectionTiming = null): array',
    method_exists('PermitRecordsController', 'evaluateApprovalGate'),
    'Expected PermitRecordsController::evaluateApprovalGate()'
);

if (method_exists('PermitRecordsController', 'evaluateApprovalGate')) {
    // Unpaid permit rejected in both modes
    $unpaidPre = PermitRecordsController::evaluateApprovalGate(false, true, 'pre_issuance');
    assert_eq('Unpaid permit rejected in pre_issuance', $unpaidPre['allowed'] ?? null, false);

    $unpaidPost = PermitRecordsController::evaluateApprovalGate(false, true, 'post_issuance');
    assert_eq('Unpaid permit rejected in post_issuance', $unpaidPost['allowed'] ?? null, false);

    // Pre-issuance: requires passed inspection
    $preNoInsp = PermitRecordsController::evaluateApprovalGate(true, false, 'pre_issuance');
    assert_eq('Paid + no inspection rejected in pre_issuance', $preNoInsp['allowed'] ?? null, false);
    assert_true('Pre-issuance rejection mentions inspection', str_contains((string)($preNoInsp['message'] ?? ''), 'Inspection required'));

    $preWithInsp = PermitRecordsController::evaluateApprovalGate(true, true, 'pre_issuance');
    assert_eq('Paid + passed inspection allowed in pre_issuance', $preWithInsp['allowed'] ?? null, true);
    assert_eq('Paid + passed inspection has inspection_pending=false in pre_issuance', $preWithInsp['inspection_pending'] ?? null, false);

    // Post-issuance (JMC 01 s. 2021 default): allows approval after payment, flags inspection_pending
    $postNoInsp = PermitRecordsController::evaluateApprovalGate(true, false, 'post_issuance');
    assert_eq('Paid + no inspection allowed in post_issuance', $postNoInsp['allowed'] ?? null, true);
    assert_eq('Paid + no inspection flags inspection_pending=true in post_issuance', $postNoInsp['inspection_pending'] ?? null, true);
    assert_eq('Post-issuance mode echoed in inspection_timing', $postNoInsp['inspection_timing'] ?? null, 'post_issuance');

    $postWithInsp = PermitRecordsController::evaluateApprovalGate(true, true, 'post_issuance');
    assert_eq('Paid + passed inspection allowed in post_issuance', $postWithInsp['allowed'] ?? null, true);
    assert_eq('Paid + passed inspection has inspection_pending=false in post_issuance', $postWithInsp['inspection_pending'] ?? null, false);
}

// =====================================================================
// 2. Controller & UI wiring checks
// =====================================================================
$permitRecCtrlSrc = file_get_contents($rootDir . '/app/Controllers/PermitRecordsController.php');
assert_true(
    'PermitRecordsController::update() uses evaluateApprovalGate()',
    str_contains($permitRecCtrlSrc, 'self::evaluateApprovalGate('),
    'Expected PermitRecordsController::update() to call self::evaluateApprovalGate()'
);

$permitCtrlSrc = file_get_contents($rootDir . '/app/Controllers/PermitController.php');
assert_true(
    'PermitController enforces HealthPolicy::inspectionTiming() / evaluateApprovalGate()',
    str_contains($permitCtrlSrc, 'PermitRecordsController::evaluateApprovalGate('),
    'Expected PermitController::updateStatus() to call PermitRecordsController::evaluateApprovalGate()'
);

$appsHtml = file_get_contents($rootDir . '/modules/sanitation/permit_applications.php');
assert_true(
    'permit_applications.php reads HealthPolicy::inspectionTiming() and exposes INSPECTION_TIMING',
    str_contains($appsHtml, 'HealthPolicy::inspectionTiming()') && str_contains($appsHtml, 'const INSPECTION_TIMING'),
    'Expected permit_applications.php to load and expose inspectionTiming'
);

$recordsHtml = file_get_contents($rootDir . '/modules/sanitation/permit_records.php');
assert_true(
    'permit_records.php reads HealthPolicy::inspectionTiming() and renders Inspection Pending badge',
    str_contains($recordsHtml, 'HealthPolicy::inspectionTiming()')
        && str_contains($recordsHtml, 'const INSPECTION_TIMING')
        && str_contains($recordsHtml, 'Inspection Pending'),
    'Expected permit_records.php to load inspectionTiming and render Inspection Pending badge'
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
echo "All Permit inspection-timing policy tests passed.\n";
