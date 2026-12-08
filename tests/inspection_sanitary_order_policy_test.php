<?php
// tests/inspection_sanitary_order_policy_test.php
// TDD Suite for Task 4: HealthPolicy::maxSanitaryOrders()
// Verifies Sanitary Order counting per permit and permit-revocation recommendation (no auto-revoke).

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
// 1. InspectionController Sanitary Order counting & threshold logic
// =====================================================================
require_once $rootDir . '/app/Controllers/InspectionController.php';

assert_true(
    'InspectionController exposes static countSanitaryOrdersByPermit(array $inspections): array',
    method_exists('InspectionController', 'countSanitaryOrdersByPermit'),
    'Expected InspectionController::countSanitaryOrdersByPermit()'
);

assert_true(
    'InspectionController exposes static evaluateRevocationRecommendation(int $count, ?int $max = null): array',
    method_exists('InspectionController', 'evaluateRevocationRecommendation'),
    'Expected InspectionController::evaluateRevocationRecommendation()'
);

if (method_exists('InspectionController', 'countSanitaryOrdersByPermit')) {
    $rows = [
        ['permit_id' => 10, 'overall_status' => 'non_compliant'],
        ['permit_id' => 10, 'overall_status' => 'compliant'],
        ['permit_id' => 10, 'overall_status' => 'non_compliant'],
        ['permit_id' => 11, 'overall_status' => 'non_compliant'],
        ['permit_id' => 11, 'overall_status' => 'partially_compliant'],
        ['permit_id' => 12, 'overall_status' => 'compliant'],
        ['permit_id' => 0,  'overall_status' => 'non_compliant'],
    ];
    $counts = InspectionController::countSanitaryOrdersByPermit($rows);
    assert_eq('Permit 10 has 2 non_compliant Sanitary Orders', $counts[10] ?? 0, 2);
    assert_eq('Permit 11 has 1 non_compliant Sanitary Order', $counts[11] ?? 0, 1);
    assert_eq('Permit 12 has 0 non_compliant Sanitary Orders', $counts[12] ?? 0, 0);
    assert_true('Invalid permit_id 0 is ignored', !isset($counts[0]));
}

if (method_exists('InspectionController', 'evaluateRevocationRecommendation')) {
    // Threshold N = 2 (default)
    $r0 = InspectionController::evaluateRevocationRecommendation(0, 2);
    assert_eq('0 orders with max 2 does not recommend revocation', $r0['recommend_revocation'] ?? null, false);
    assert_true('0 orders has null revocation_notice', array_key_exists('revocation_notice', $r0) && $r0['revocation_notice'] === null);

    $r1 = InspectionController::evaluateRevocationRecommendation(1, 2);
    assert_eq('1 order (N-1) with max 2 does not recommend revocation', $r1['recommend_revocation'] ?? null, false);
    assert_true('1 order (N-1) has null revocation_notice', array_key_exists('revocation_notice', $r1) && $r1['revocation_notice'] === null);

    $r2 = InspectionController::evaluateRevocationRecommendation(2, 2);
    assert_eq('2 orders (N) with max 2 recommends revocation', $r2['recommend_revocation'] ?? null, true);
    assert_true('2 orders notice mentions Recommend permit revocation', is_string($r2['revocation_notice'] ?? null) && str_contains($r2['revocation_notice'], 'Recommend permit revocation'));

    // Raised threshold N = 3
    $r2Max3 = InspectionController::evaluateRevocationRecommendation(2, 3);
    assert_eq('2 orders (N-1) with max 3 does not recommend revocation', $r2Max3['recommend_revocation'] ?? null, false);

    $r3Max3 = InspectionController::evaluateRevocationRecommendation(3, 3);
    assert_eq('3 orders (N) with max 3 recommends revocation', $r3Max3['recommend_revocation'] ?? null, true);
}

$inspCtrlSrc = file_get_contents($rootDir . '/app/Controllers/InspectionController.php');
assert_true(
    'InspectionController wires evaluateRevocationRecommendation into enrichInspection()',
    str_contains($inspCtrlSrc, 'self::evaluateRevocationRecommendation(') && str_contains($inspCtrlSrc, 'self::countSanitaryOrdersByPermit('),
    'Expected InspectionController to compute sanitary order counts and enrich inspections'
);

// =====================================================================
// 2. Inspections UI rendering (modules/sanitation/inspections.php)
// =====================================================================
$inspHtml = file_get_contents($rootDir . '/modules/sanitation/inspections.php');

assert_true(
    'inspections.php renders Recommend Revocation badge in table rows',
    str_contains($inspHtml, 'i.recommend_revocation') && str_contains($inspHtml, 'Recommend Revocation'),
    'Expected table row badge when i.recommend_revocation is true'
);

assert_true(
    'inspections.php renders Recommend Permit Revocation banner in view modal',
    str_contains($inspHtml, 'Recommend Permit Revocation'),
    'Expected view modal recommendation banner when i.recommend_revocation is true'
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
echo "All Inspection Sanitary Order policy tests passed.\n";
