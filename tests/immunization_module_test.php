<?php
// tests/immunization_module_test.php
// Module 2 (Immunization & Nutrition) test-only suite

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/VaccineInventory.php';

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

// =====================================================================
// VaccineInventory::computeStatus() boundary tests
// Rules:
//   qty <= 0           -> out_of_stock
//   qty <= min / 2     -> critical
//   qty <= min         -> low_stock
//   qty > min          -> in_stock
// =====================================================================

// Zero and negative quantities -> out_of_stock
assert_eq('Quantity 0 is out_of_stock', VaccineInventory::computeStatus(0, 100), 'out_of_stock');
assert_eq('Negative quantity -5 is out_of_stock', VaccineInventory::computeStatus(-5, 100), 'out_of_stock');

// Critical threshold (<= half of min)
assert_eq('Quantity 1 (min=100) is critical', VaccineInventory::computeStatus(1, 100), 'critical');
assert_eq('Quantity 50 (exact half of min=100) is critical', VaccineInventory::computeStatus(50, 100), 'critical');

// Low stock threshold (> half of min, <= min)
assert_eq('Quantity 51 (min=100) is low_stock', VaccineInventory::computeStatus(51, 100), 'low_stock');
assert_eq('Quantity 100 (exact min=100) is low_stock', VaccineInventory::computeStatus(100, 100), 'low_stock');

// In stock (> min)
assert_eq('Quantity 101 (min=100) is in_stock', VaccineInventory::computeStatus(101, 100), 'in_stock');

// Odd minimum stock boundary (min=15 -> half=7.5 -> 7 is critical, 8 is low_stock)
assert_eq('Quantity 7 (min=15) is critical', VaccineInventory::computeStatus(7, 15), 'critical');
assert_eq('Quantity 8 (min=15) is low_stock', VaccineInventory::computeStatus(8, 15), 'low_stock');
assert_eq('Quantity 16 (min=15) is in_stock', VaccineInventory::computeStatus(16, 15), 'in_stock');

// Fallback to global threshold when min is null or 0
assert_eq('Quantity 0 with null min is out_of_stock', VaccineInventory::computeStatus(0, null), 'out_of_stock');
assert_eq('Quantity 10000 with null min is in_stock', VaccineInventory::computeStatus(10000, null), 'in_stock');
assert_eq('Quantity 10000 with 0 min falls back to global threshold -> in_stock', VaccineInventory::computeStatus(10000, 0), 'in_stock');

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
echo "All Immunization module tests passed.\n";
