<?php
// tests/inspection_compliance_deadline_test.php
// TDD Suite for Task 3: HealthPolicy::compliancePeriodIsCalendarDays()
// Verifies calendar-day vs working-day compliance deadline computation in HealthPolicy & inspections.php.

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
// 1. HealthPolicy::computeComplianceDeadline() unit behavior
// =====================================================================
require_once $rootDir . '/app/helpers/HealthPolicy.php';

assert_true(
    'HealthPolicy exposes static computeComplianceDeadline(string $startDate, ?int $days = null, ?bool $calendarDays = null): string',
    method_exists('HealthPolicy', 'computeComplianceDeadline'),
    'Expected HealthPolicy::computeComplianceDeadline() helper'
);

if (method_exists('HealthPolicy', 'computeComplianceDeadline')) {
    // 2026-12-04 is a Friday
    assert_eq('Calendar days: Fri 2026-12-04 + 5 calendar days = Wed 2026-12-09', HealthPolicy::computeComplianceDeadline('2026-12-04', 5, true), '2026-12-09');
    assert_eq('Calendar days: Fri 2026-12-04 + 15 calendar days = Sat 2026-12-19', HealthPolicy::computeComplianceDeadline('2026-12-04', 15, true), '2026-12-19');

    // Working days skip Saturday (6) and Sunday (0)
    assert_eq('Working days: Fri 2026-12-04 + 1 working day = Mon 2026-12-07', HealthPolicy::computeComplianceDeadline('2026-12-04', 1, false), '2026-12-07');
    assert_eq('Working days: Fri 2026-12-04 + 5 working days = Fri 2026-12-11', HealthPolicy::computeComplianceDeadline('2026-12-04', 5, false), '2026-12-11');
    assert_eq('Working days: Fri 2026-12-04 + 15 working days = Fri 2026-12-25', HealthPolicy::computeComplianceDeadline('2026-12-04', 15, false), '2026-12-25');
}

// =====================================================================
// 2. Inspections Module UI & JS wiring (modules/sanitation/inspections.php)
// =====================================================================
$inspHtml = file_get_contents($rootDir . '/modules/sanitation/inspections.php');

assert_true(
    'inspections.php reads HealthPolicy::compliancePeriodIsCalendarDays()',
    str_contains($inspHtml, 'HealthPolicy::compliancePeriodIsCalendarDays()'),
    'Expected inspections.php to load $compliancePeriodIsCalendarDays from HealthPolicy'
);

assert_true(
    'inspections.php removes dead method_exists reinspectionDeadlineDays check',
    !str_contains($inspHtml, "method_exists('HealthPolicy', 'reinspectionDeadlineDays')"),
    'Expected dead reinspectionDeadlineDays fallback check to be cleaned up'
);

assert_true(
    'inspections.php exposes COMPLIANCE_PERIOD_CALENDAR_DAYS to JS',
    str_contains($inspHtml, 'const COMPLIANCE_PERIOD_CALENDAR_DAYS'),
    'Expected COMPLIANCE_PERIOD_CALENDAR_DAYS JS constant'
);

assert_true(
    'inspections.php labels dynamically show calendar days or working days',
    str_contains($inspHtml, "'calendar days'") && str_contains($inspHtml, "'working days'"),
    'Expected dynamic calendar days / working days label wording'
);

assert_true(
    'computeComplianceDeadlineDate() skips Saturday and Sunday when working days mode is active',
    str_contains($inspHtml, 'COMPLIANCE_PERIOD_CALENDAR_DAYS') && str_contains($inspHtml, 'getDay()'),
    'Expected computeComplianceDeadlineDate() to check getDay() for weekend skipping'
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
echo "All Inspection compliance deadline policy tests passed.\n";
