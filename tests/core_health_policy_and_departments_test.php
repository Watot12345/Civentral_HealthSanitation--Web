<?php
// tests/core_health_policy_and_departments_test.php
// Core / Main Parts tests: HealthPolicy (R3, R4, R5, R7, R14, R16) & DepartmentResolver

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers/HealthPolicy.php';
require_once __DIR__ . '/../app/services/DepartmentResolver.php';

use App\Services\DepartmentResolver;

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
// 1. HealthPolicy (R3, R4, R5, R7, R14, R16)
// =====================================================================

// R3: nurse/midwife services list is non-empty and contains expected core services
$nmServices = HealthPolicy::nurseMidwifeServices();
assert_true('R3 nurseMidwifeServices returns non-empty array', !empty($nmServices));
assert_true('R3 includes Prenatal Care', in_array('Prenatal Care', $nmServices, true));
assert_true('R3 includes Immunization', in_array('Immunization', $nmServices, true));

// R4: emergency referral boolean
assert_true('R4 allowEmergencyReferralFromAssessment returns bool', is_bool(HealthPolicy::allowEmergencyReferralFromAssessment()));

// R5: refill validity & max supply within documented safe bounds
$refillValidDays = HealthPolicy::refillConsultValidityDays();
$refillMaxSupply = HealthPolicy::refillMaxSupplyDays();
assert_true('R5 refillConsultValidityDays within 1..365', $refillValidDays >= 1 && $refillValidDays <= 365, (string)$refillValidDays);
assert_true('R5 refillMaxSupplyDays within 1..180', $refillMaxSupply >= 1 && $refillMaxSupply <= 180, (string)$refillMaxSupply);

// R7: sessions structure & valid HH:MM times + positive capacity
$sessions = HealthPolicy::sessions();
assert_true('R7 sessions defines AM and PM', isset($sessions['AM'], $sessions['PM']));
assert_true('R7 AM start is valid HH:MM', (bool)preg_match('/^\d{2}:\d{2}$/', $sessions['AM']['start']));
assert_true('R7 AM end > AM start', $sessions['AM']['end'] > $sessions['AM']['start']);
assert_true('R7 PM end > PM start', $sessions['PM']['end'] > $sessions['PM']['start']);
assert_true('R7 AM capacity >= 1', $sessions['AM']['capacity'] >= 1);

// R7: doctorSchedule overrides from config/doctor_schedules.json + fallback
$hmp1 = HealthPolicy::doctorSchedule('HMP-0001');
assert_eq('R7 HMP-0001 is_override true', $hmp1['is_override'], true);
assert_eq('R7 HMP-0001 duty_days Mon/Wed/Fri', $hmp1['duty_days'], ['Mon', 'Wed', 'Fri']);
assert_eq('R7 HMP-0001 services General Consultation', $hmp1['services'], ['General Consultation']);

$hmp3 = HealthPolicy::doctorSchedule('HMP-0003');
assert_eq('R7 HMP-0003 is_override true', $hmp3['is_override'], true);
assert_eq('R7 HMP-0003 duty_days Tue/Thu', $hmp3['duty_days'], ['Tue', 'Thu']);
assert_eq('R7 HMP-0003 services Dental Consultation', $hmp3['services'], ['Dental Consultation']);

$unknown = HealthPolicy::doctorSchedule('HMP-UNKNOWN-999');
assert_eq('R7 unknown doctor is_override false', $unknown['is_override'], false);
assert_eq('R7 unknown doctor falls back to defaultDutyDays', $unknown['duty_days'], HealthPolicy::defaultDutyDays());
assert_eq('R7 unknown doctor services fallback empty', $unknown['services'], []);

// R14 & R16: Sanitation policy bounds
assert_true('R14 inspectionTiming is valid enum', in_array(HealthPolicy::inspectionTiming(), HealthPolicy::INSPECTION_TIMINGS, true));
assert_true('R16 sanitaryOrderServiceHours within 1..720', HealthPolicy::sanitaryOrderServiceHours() >= 1 && HealthPolicy::sanitaryOrderServiceHours() <= 720);
assert_true('R16 defaultCompliancePeriodDays within 1..365', HealthPolicy::defaultCompliancePeriodDays() >= 1 && HealthPolicy::defaultCompliancePeriodDays() <= 365);
assert_true('R16 maxSanitaryOrders within 1..5', HealthPolicy::maxSanitaryOrders() >= 1 && HealthPolicy::maxSanitaryOrders() <= 5);

// =====================================================================
// 2. DepartmentResolver (5-module department normalization & isolation)
// =====================================================================
$resolver = DepartmentResolver::getInstance();

// Canonical department normalization
assert_eq('Normalizes health_center alias', $resolver->normalizeDepartmentName('health_center'), 'health center services');
assert_eq('Normalizes sanitation alias', $resolver->normalizeDepartmentName('Sanitation'), 'sanitation permits');
assert_eq('Normalizes nutrition alias', $resolver->normalizeDepartmentName('nutrition'), 'immunization & nutrition');
assert_eq('Normalizes wastewater alias', $resolver->normalizeDepartmentName('Wastewater'), 'wastewater services');
assert_eq('Normalizes surveillance alias', $resolver->normalizeDepartmentName('surveillance'), 'health surveillance');
assert_eq('Normalizes admin alias', $resolver->normalizeDepartmentName('Admin'), 'administration');

// Cross-department role isolation
assert_eq('Doctor belongs to Health Center Services', $resolver->isRoleInDepartment('Doctor', 'Health Center Services'), true);
assert_eq('Doctor does NOT belong to Sanitation Permits', $resolver->isRoleInDepartment('Doctor', 'Sanitation Permits'), false);
assert_eq('Inspector belongs to Sanitation Permits', $resolver->isRoleInDepartment('Inspector', 'Sanitation Permits'), true);
assert_eq('Inspector does NOT belong to Health Surveillance', $resolver->isRoleInDepartment('Inspector', 'Health Surveillance'), false);
assert_eq('Nutritionist belongs to Immunization & Nutrition', $resolver->isRoleInDepartment('Nutritionist', 'Immunization & Nutrition'), true);

// Filtering users by department
$sampleUsers = [
    ['id' => 1, 'role_description' => 'Doctor', 'department' => 'Health Center Services'],
    ['id' => 2, 'role_description' => 'Inspector', 'department' => 'Sanitation Permits'],
    ['id' => 3, 'role_description' => 'Nurse', 'department' => ''],
];
$hcUsers = $resolver->filterUsersForDepartment($sampleUsers, 'Health Center Services');
assert_eq('filterUsersForDepartment returns Doctor + Nurse (2 users) for Health Center', count($hcUsers), 2);
$sanUsers = $resolver->filterUsersForDepartment($sampleUsers, 'Sanitation Permits');
assert_eq('filterUsersForDepartment returns only Inspector (1 user) for Sanitation', count($sanUsers), 1);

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
echo "All Core HealthPolicy & DepartmentResolver tests passed.\n";
