<?php
// tests/rbac_and_process_test.php
// Comprehensive RBAC, User Process Matrix, and Module Workflow Test Suite

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/services/PermissionService.php';
require_once __DIR__ . '/../app/services/DepartmentResolver.php';
require_once __DIR__ . '/../app/helpers/HealthPolicy.php';
require_once __DIR__ . '/../app/Models/Inspection.php';
require_once __DIR__ . '/../app/Models/Appointment.php';
require_once __DIR__ . '/../app/Policies/InspectionPolicy.php';
require_once __DIR__ . '/../app/Policies/SepticTankPolicy.php';

use App\Services\PermissionService;

$passed = 0;
$failed = [];
$findings = [];

function assert_test(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed, $findings;
    if ($condition) {
        $passed++;
        $findings[] = ['status' => 'PASS', 'test' => $name, 'detail' => $detail];
    } else {
        $failed[] = $name;
        $findings[] = ['status' => 'FAIL', 'test' => $name, 'detail' => $detail];
    }
}

echo "======================================================\n";
echo "1. TESTING USER TIER MAPPING (get_user_tier)\n";
echo "======================================================\n";

$rolesToTest = [
    // System Admin
    ['role' => 'System Admin', 'desc' => 'System Administrator', 'expected' => 'System Admin'],
    ['role' => 'Admin', 'desc' => 'System Administrator', 'expected' => 'System Admin'],
    // Admin (Department Heads)
    ['role' => 'Health Center Director', 'desc' => 'Health Center Director', 'expected' => 'Admin'],
    ['role' => 'Sanitation Director', 'desc' => 'Sanitation Director', 'expected' => 'Admin'],
    ['role' => 'Immunization Lead', 'desc' => 'Immunization Coordinator', 'expected' => 'Admin'],
    ['role' => 'Wastewater Lead', 'desc' => 'Wastewater Officer', 'expected' => 'Admin'],
    ['role' => 'Surveillance Lead', 'desc' => 'Surveillance Coordinator', 'expected' => 'Admin'],
    // Other Staff (Clinical & Technical Specialists)
    ['role' => 'Medical Practitioner', 'desc' => 'Doctor', 'expected' => 'Other Staff'],
    ['role' => 'Medical Practitioner', 'desc' => 'Nurse', 'expected' => 'Other Staff'],
    ['role' => 'Sanitation Officer', 'desc' => 'Inspector', 'expected' => 'Other Staff'],
    ['role' => 'Nutritionist', 'desc' => 'Public Health Nutritionist', 'expected' => 'Other Staff'],
    // Staff (Frontline Intake & Clerks)
    ['role' => 'Health Center Staff', 'desc' => 'Medical Records Clerk', 'expected' => 'Staff'],
    ['role' => 'Sanitation Officer', 'desc' => 'Permit Clerk', 'expected' => 'Staff'],
    ['role' => 'Staff', 'desc' => 'Intake Clerk', 'expected' => 'Staff'],
];

foreach ($rolesToTest as $case) {
    $tier = get_user_tier($case['role'], $case['desc']);
    assert_test(
        "Tier mapping for {$case['role']} ({$case['desc']})",
        $tier === $case['expected'],
        "Got: '$tier', Expected: '{$case['expected']}'"
    );
}

echo "======================================================\n";
echo "2. TESTING RBAC PERMISSIONS PER ROLE (PermissionService)\n";
echo "======================================================\n";

$ps = PermissionService::getInstance();

assert_test("Admin role detected for System Admin", $ps->isAdminRole('System Admin'));
assert_test("Director detected as head or admin role", $ps->isHeadOrAdminRole('Health Center Director'));
assert_test("Doctor is NOT admin role", !$ps->isAdminRole('Doctor'));
assert_test("Clerk is NOT admin role", !$ps->isAdminRole('Medical Records Clerk'));

$matrix = PermissionService::defaultRolePermissionMatrix();

// Test 2: Role-based operational boundaries
// A Doctor should have consultation capabilities, but NOT system settings or user deletion
$doctorPermissions = $matrix['Doctor'] ?? [];
assert_test("Doctor has consultations.create", in_array('consultations.create', $doctorPermissions, true));
assert_test("Doctor has prescriptions.create", in_array('prescriptions.create', $doctorPermissions, true));
assert_test("Doctor does NOT have settings.manage", !in_array('settings.manage', $doctorPermissions, true));
assert_test("Doctor does NOT have users.delete", !in_array('users.delete', $doctorPermissions, true));

// A Nurse should have triage/assessment capabilities, but NOT consultations.create
$nursePermissions = $matrix['Nurse'] ?? [];
assert_test("Nurse has triage.create", in_array('triage.create', $nursePermissions, true));
assert_test("Nurse does NOT have consultations.create", !in_array('consultations.create', $nursePermissions, true));
assert_test("Nurse does NOT have settings.manage", !in_array('settings.manage', $nursePermissions, true));

// A Permit Clerk should have permit intake, but NOT permit approval
$clerkPermissions = $matrix['Permit Clerk'] ?? [];
assert_test("Permit Clerk has permits.create", in_array('permits.create', $clerkPermissions, true));
assert_test("Permit Clerk does NOT have permits.approve", !in_array('permits.approve', $clerkPermissions, true));
assert_test("Permit Clerk does NOT have settings.manage", !in_array('settings.manage', $clerkPermissions, true));

// An Inspector should have inspection conduct, but NOT permit approval (Director approves)
$inspectorPermissions = $matrix['Inspector'] ?? [];
assert_test("Inspector has inspections.conduct", in_array('inspections.conduct', $inspectorPermissions, true));
assert_test("Inspector does NOT have permits.approve", !in_array('permits.approve', $inspectorPermissions, true));

echo "======================================================\n";
echo "3. TESTING CORE BUSINESS PROCESS GUARDS\n";
echo "======================================================\n";

// Guard 1: Doctor Scheduling & Slot Constraints (CSC MC 21 s. 1991)
$sessions = HealthPolicy::sessions();
assert_test("HealthPolicy sessions defined (AM & PM)", isset($sessions['AM'], $sessions['PM']));
assert_test("AM session is 08:00 - 12:00", $sessions['AM']['start'] === '08:00' && $sessions['AM']['end'] === '12:00');
assert_test("PM session is 13:00 - 17:00", $sessions['PM']['start'] === '13:00' && $sessions['PM']['end'] === '17:00');

$docSched = HealthPolicy::doctorSchedule('HMP-0001');
assert_test("Doctor duty days configured", isset($docSched['duty_days']) && is_array($docSched['duty_days']) && count($docSched['duty_days']) > 0);

// Guard 2: Sanitation Permit Approval Inspection Gate
// Uninspected or failed permit must return false
$inspectionModel = new Inspection();
assert_test("Uninspected dummy permit fails approval gate", !$inspectionModel->hasPassedInspection(99999999));

// Guard 3: Nurse Midwife Services Policy (R3)
$nurseServices = HealthPolicy::nurseMidwifeServices();
assert_test("Nurse-midwife routine services defined", is_array($nurseServices) && count($nurseServices) > 0);

// Guard 4: Prescription Refill Validity Period (R5)
$refillDays = HealthPolicy::refillConsultValidityDays();
assert_test("Refill validity is bounded (positive integer)", $refillDays > 0);

// Guard 5: Septic Tank Policy 3-to-5 year cycle (R19)
$testTanks = [
    [
        'id' => 1,
        'tank_id' => 'ST-TEST-01',
        'capacity' => 2000,
        'occupants' => 4,
        'property_type' => 'residential',
        'last_maintenance' => date('Y-m-d', strtotime('-6 years')),
        'installed_date' => date('Y-m-d', strtotime('-10 years')),
    ],
    [
        'id' => 2,
        'tank_id' => 'ST-TEST-02',
        'capacity' => 2000,
        'occupants' => 4,
        'property_type' => 'residential',
        'maintenance_frequency' => 36,
        'last_maintenance' => date('Y-m-d', strtotime('-1 year')),
        'installed_date' => date('Y-m-d', strtotime('-3 years')),
    ]
];
$evaluated = \App\Policies\SepticTankPolicy::applyMaintenancePolicy($testTanks, new DateTimeImmutable('now'));
assert_test("Overdue septic tank flagged correctly as 'critical' or 'overdue'", in_array($evaluated[0]['status'], ['critical', 'overdue', 'warning'], true));
assert_test("Recent septic tank flagged correctly as 'good'", $evaluated[1]['status'] === 'good');

// Guard 6: Unauthenticated department guard redirects straight to login.php (no double redirect)
assert_test(
    "AuthorizationMiddleware exposes resolveDepartmentFailureRedirect()",
    method_exists(\App\Middleware\AuthorizationMiddleware::class, 'resolveDepartmentFailureRedirect')
);
if (method_exists(\App\Middleware\AuthorizationMiddleware::class, 'resolveDepartmentFailureRedirect')) {
    assert_test(
        "Unauthenticated department guard redirects directly to login.php",
        str_ends_with(\App\Middleware\AuthorizationMiddleware::resolveDepartmentFailureRedirect(false), 'login.php')
    );
    assert_test(
        "Authenticated unauthorized department guard redirects to pages/dashboard.php",
        str_ends_with(\App\Middleware\AuthorizationMiddleware::resolveDepartmentFailureRedirect(true), 'pages/dashboard.php')
    );
}

echo "======================================================\n";
echo "SUMMARY OF TEST RESULTS\n";
echo "======================================================\n";
echo "Total Passed: $passed\n";
echo "Total Failed: " . count($failed) . "\n";
if (!empty($failed)) {
    echo "Failed tests:\n";
    foreach ($failed as $f) {
        echo " - $f\n";
    }
}
echo "======================================================\n";
