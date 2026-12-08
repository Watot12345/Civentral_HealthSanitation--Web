<?php
// tests/prescription_supply_policy_test.php
// TDD Suite for Task 2: HealthPolicy::refillMaxSupplyDays() enforcement
// Covers PrescriptionController server-side validation and prescriptions.php UI cap.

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
// 1. PrescriptionController duration parsing & supply cap validation
// =====================================================================
require_once $rootDir . '/app/Controllers/PrescriptionController.php';

assert_true(
    'PrescriptionController exposes static parseDurationDays(mixed $duration): ?int',
    method_exists('PrescriptionController', 'parseDurationDays'),
    'Expected PrescriptionController::parseDurationDays()'
);

assert_true(
    'PrescriptionController exposes static validateSupplyDuration(array $medications, ?int $maxSupplyDays = null): ?string',
    method_exists('PrescriptionController', 'validateSupplyDuration'),
    'Expected PrescriptionController::validateSupplyDuration()'
);

if (method_exists('PrescriptionController', 'parseDurationDays')) {
    assert_eq('Parses "30 days" to 30', PrescriptionController::parseDurationDays('30 days'), 30);
    assert_eq('Parses "60 days" to 60', PrescriptionController::parseDurationDays('60 days'), 60);
    assert_eq('Parses "7 days" to 7', PrescriptionController::parseDurationDays('7 days'), 7);
    assert_eq('Parses integer 14 to 14', PrescriptionController::parseDurationDays(14), 14);
    assert_eq('Returns null for non-numeric "As needed"', PrescriptionController::parseDurationDays('As needed'), null);
    assert_eq('Returns null for empty string', PrescriptionController::parseDurationDays(''), null);
}

if (method_exists('PrescriptionController', 'validateSupplyDuration')) {
    $valid30 = [
        ['name' => 'Amlodipine', 'duration' => '30 days'],
        ['name' => 'Amoxicillin', 'duration' => '7 days'],
    ];
    assert_eq('Allows durations <= 30 when cap is 30', PrescriptionController::validateSupplyDuration($valid30, 30), null);

    $over60 = [
        ['name' => 'Amlodipine', 'duration' => '60 days'],
    ];
    $err60 = PrescriptionController::validateSupplyDuration($over60, 30);
    assert_true('Rejects 60 days when cap is 30', is_string($err60) && str_contains($err60, '30'), 'Expected error mentioning 30-day cap');

    $over90 = [
        ['name' => 'Metformin', 'duration' => '90 days'],
    ];
    $err90 = PrescriptionController::validateSupplyDuration($over90, 30);
    assert_true('Rejects 90 days when cap is 30', is_string($err90) && str_contains($err90, '90'), 'Expected error mentioning 90 days');

    assert_eq('Allows 60 days when admin raises cap to 60', PrescriptionController::validateSupplyDuration($over60, 60), null);
    $err90Cap60 = PrescriptionController::validateSupplyDuration($over90, 60);
    assert_true('Still rejects 90 days when cap is 60', is_string($err90Cap60) && str_contains($err90Cap60, '60'), 'Expected error mentioning 60-day cap');
}

$rxCtrlSrc = file_get_contents($rootDir . '/app/Controllers/PrescriptionController.php');
assert_true(
    'PrescriptionController::store() enforces validateSupplyDuration()',
    str_contains($rxCtrlSrc, 'self::validateSupplyDuration('),
    'Expected PrescriptionController to call self::validateSupplyDuration() in store()'
);

// =====================================================================
// 2. Frontend UI & JS Guards in modules/healthservices/prescriptions.php
// =====================================================================
$rxHtml = file_get_contents($rootDir . '/modules/healthservices/prescriptions.php');

assert_true(
    'prescriptions.php reads HealthPolicy::refillMaxSupplyDays()',
    str_contains($rxHtml, 'HealthPolicy::refillMaxSupplyDays()'),
    'Expected prescriptions.php to load $refillMaxSupplyDays from HealthPolicy'
);

assert_true(
    'prescriptions.php exposes REFILL_MAX_SUPPLY_DAYS to JS',
    str_contains($rxHtml, 'const REFILL_MAX_SUPPLY_DAYS'),
    'Expected REFILL_MAX_SUPPLY_DAYS JS constant'
);

assert_true(
    'prescriptions.php displays Maximum supply per refill policy note',
    str_contains($rxHtml, 'Maximum supply per refill:'),
    'Expected policy note under #rx_duration'
);

assert_true(
    'prescriptions.php guards medication duration against REFILL_MAX_SUPPLY_DAYS in JS',
    substr_count($rxHtml, 'REFILL_MAX_SUPPLY_DAYS') >= 4,
    'Expected REFILL_MAX_SUPPLY_DAYS to be declared and enforced in both add paths and calculateQuantity'
);

assert_true(
    'Stale "30 days default" comment on refillConsultValidityDays is fixed',
    !str_contains($rxHtml, '30 days default per PhilPEN'),
    'Found stale 30-day comment on refillConsultValidityDays (default is 90 days)'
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
echo "All Prescription max-supply policy tests passed.\n";
