<?php
// tests/surveillance_module_test.php
// Module 3 (Health Surveillance) test-only suite: AlertService & Barangay scope

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/services/AlertService.php';
require_once __DIR__ . '/../app/Models/Barangay.php';

use App\Services\AlertService;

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

// =====================================================================
// 1. AlertService epidemiological constants & communicable disease scope
// =====================================================================
assert_eq('Minimum outbreak case floor is 3', AlertService::MINIMUM_CASE_FLOOR, 3);
assert_eq('Outbreak SD multiplier is 2.0', AlertService::SD_MULTIPLIER, 2.0);
assert_eq('Epidemiological rolling window is 12 weeks', AlertService::EPIDEMIOLOGICAL_WINDOW_WEEKS, 12);

// Task 3.2(1): Communicable diseases tracked; NCDs excluded
foreach (['Dengue', 'Measles', 'Leptospirosis', 'Acute Gastroenteritis', 'Influenza', 'Tuberculosis', 'COVID-19'] as $disease) {
    assert_true("Tracks communicable disease: {$disease}", in_array($disease, AlertService::$trackedDiseases, true));
}
assert_eq('Excludes NCD Hypertension from outbreak tracking', in_array('Hypertension', AlertService::$trackedDiseases, true), false);
assert_eq('Excludes NCD Diabetes Mellitus from outbreak tracking', in_array('Diabetes Mellitus', AlertService::$trackedDiseases, true), false);

// =====================================================================
// 2. City-wide Caloocan Zone Resolution (Zones 1-15 South, Zone 16 North)
// =====================================================================
$alertService = AlertService::getInstance();

// Numeric barangay boundaries
assert_eq('Barangay 1 -> Zone 1', $alertService->resolveZoneForBarangay('Barangay 1'), 'Zone 1');
assert_eq('Barangay 4 -> Zone 1', $alertService->resolveZoneForBarangay('Barangay 4'), 'Zone 1');
assert_eq('Barangay 5 -> Zone 2', $alertService->resolveZoneForBarangay('Barangay 5'), 'Zone 2');
assert_eq('Barangay 80 -> Zone 7', $alertService->resolveZoneForBarangay('Barangay 80'), 'Zone 7');
assert_eq('Barangay 164 -> Zone 15 (South Caloocan boundary)', $alertService->resolveZoneForBarangay('Barangay 164'), 'Zone 15');
assert_eq('Barangay 165 -> Zone 16 (North Caloocan start)', $alertService->resolveZoneForBarangay('Barangay 165'), 'Zone 16');
assert_eq('Barangay 176 -> Zone 16 (Bagong Silang)', $alertService->resolveZoneForBarangay('Barangay 176'), 'Zone 16');
assert_eq('Barangay 193 -> Zone 16 (North Caloocan end)', $alertService->resolveZoneForBarangay('Barangay 193'), 'Zone 16');

// Explicit Zone string pass-through
assert_eq('Explicit "Zone 12" resolves to Zone 12', $alertService->resolveZoneForBarangay('Zone 12'), 'Zone 12');

// Named North Caloocan subdivisions & landmarks
assert_eq('Bagong Silang resolves to Zone 16', $alertService->resolveZoneForBarangay('Bagong Silang'), 'Zone 16');
assert_eq('Camarin resolves to Zone 16', $alertService->resolveZoneForBarangay('Camarin'), 'Zone 16');
assert_eq('Tala resolves to Zone 16', $alertService->resolveZoneForBarangay('Tala'), 'Zone 16');
assert_eq('Deparo resolves to Zone 16', $alertService->resolveZoneForBarangay('Deparo'), 'Zone 16');

// Empty string fallback
assert_eq('Empty barangay falls back to Zone 1', $alertService->resolveZoneForBarangay(''), 'Zone 1');

// All 16 zones defined in $caloocanZones covering South & North Caloocan
assert_eq('Defines all 16 Caloocan zones', count(AlertService::$caloocanZones), 16);
assert_eq('Zone 16 region is North Caloocan', AlertService::$caloocanZones['Zone 16']['region'], 'North Caloocan');
assert_eq('Zone 1 region is South Caloocan', AlertService::$caloocanZones['Zone 1']['region'], 'South Caloocan');

// =====================================================================
// 3. Barangay model regions (North & South Caloocan)
// =====================================================================
$regions = Barangay::getRegions();
assert_true('Barangay::getRegions() returns non-empty array', !empty($regions));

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
echo "All Surveillance module tests passed.\n";
