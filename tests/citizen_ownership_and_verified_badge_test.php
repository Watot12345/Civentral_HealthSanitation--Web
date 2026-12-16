<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$helperPath = $root . '/app/Helpers/CitizenOwnershipHelper.php';

if (!file_exists($helperPath)) {
    fwrite(STDERR, "FAIL: Missing {$helperPath}\n");
    exit(1);
}

require_once $helperPath;

function assertSameValue($expected, $actual, string $label): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL: {$label}\n  Expected: " . var_export($expected, true) . "\n  Actual:   " . var_export($actual, true) . "\n");
        exit(1);
    }
}

// 1. Walk-in patient (no citizen_user_id)
assertSameValue(null, CitizenOwnershipHelper::extractCitizenUserId(['id' => 1, 'first_name' => 'Walkin']), 'walk-in extractCitizenUserId is null');
assertSameValue(false, CitizenOwnershipHelper::isVerifiedCitizenRecord(['id' => 1]), 'walk-in isVerifiedCitizenRecord is false');
assertSameValue(false, CitizenOwnershipHelper::isVerifiedCitizenRecord(['citizen_user_id' => 0]), 'zero citizen_user_id is false');

// 2. Verified Citizen App user
assertSameValue(102, CitizenOwnershipHelper::extractCitizenUserId(['citizen_user_id' => '102']), 'string numeric citizen_user_id parses to int 102');
assertSameValue(true, CitizenOwnershipHelper::isVerifiedCitizenRecord(['citizen_user_id' => 102]), 'positive citizen_user_id is verified');

// 3. Create inherits citizen_user_id from parent patient when verified; keeps null for walk-in
$inherited = CitizenOwnershipHelper::propagateCitizenUserId(
    ['patient_id' => 5, 'service_type' => 'Follow-up'],
    ['id' => 5, 'citizen_user_id' => 102],
    false
);
assertSameValue(102, $inherited['citizen_user_id'] ?? null, 'create inherits patient citizen_user_id');

$walkinCreate = CitizenOwnershipHelper::propagateCitizenUserId(
    ['patient_id' => 6, 'service_type' => 'Walk-in'],
    ['id' => 6, 'citizen_user_id' => null],
    false
);
assertSameValue(false, array_key_exists('citizen_user_id', $walkinCreate), 'walk-in create does not stamp citizen_user_id');

// 4. Update NEVER overwrites or clears citizen_user_id
$updateAttempt = CitizenOwnershipHelper::propagateCitizenUserId(
    ['service_type' => 'Updated', 'citizen_user_id' => 999],
    ['id' => 5, 'citizen_user_id' => 102],
    true
);
assertSameValue(false, array_key_exists('citizen_user_id', $updateAttempt), 'update strips citizen_user_id to prevent tampering or clearing');

// 5. attachVerifiedCitizenFlags sets both citizen_user_id and is_verified_citizen
$flagged = CitizenOwnershipHelper::attachVerifiedCitizenFlags(
    ['id' => 10, 'patient_name' => 'Joshua Suruiz'],
    ['id' => 10, 'citizen_user_id' => null],
    ['id' => 5, 'citizen_user_id' => 102]
);
assertSameValue(102, $flagged['citizen_user_id'], 'attachVerifiedCitizenFlags falls back to parent patient citizen_user_id');
assertSameValue(true, $flagged['is_verified_citizen'], 'attachVerifiedCitizenFlags sets is_verified_citizen true');

$flaggedWalkin = CitizenOwnershipHelper::attachVerifiedCitizenFlags(
    ['id' => 11, 'patient_name' => 'Walk-in Patient'],
    ['id' => 11]
);
assertSameValue(null, $flaggedWalkin['citizen_user_id'], 'walk-in payload citizen_user_id is null');
assertSameValue(false, $flaggedWalkin['is_verified_citizen'], 'walk-in payload is_verified_citizen is false');

// 6. Controller wiring checks
$patientCtrl = file_get_contents($root . '/app/Controllers/PatientController.php');
$apptCtrl = file_get_contents($root . '/app/Controllers/AppointmentController.php');
$childCtrl = file_get_contents($root . '/app/Controllers/ChildController.php');
assertSameValue(true, str_contains((string)$patientCtrl, 'CitizenOwnershipHelper'), 'PatientController uses CitizenOwnershipHelper');
assertSameValue(true, str_contains((string)$apptCtrl, 'CitizenOwnershipHelper'), 'AppointmentController uses CitizenOwnershipHelper');
assertSameValue(true, str_contains((string)$childCtrl, 'CitizenOwnershipHelper'), 'ChildController uses CitizenOwnershipHelper');

// 7. View Details modals render Verified Citizen badge
$patientsView = file_get_contents($root . '/modules/healthservices/patients.php');
$apptsView = file_get_contents($root . '/modules/healthservices/appointments.php');
assertSameValue(true, str_contains((string)$patientsView, 'Verified Citizen'), 'patients.php detail view renders Verified Citizen badge');
assertSameValue(true, str_contains((string)$apptsView, 'Verified Citizen'), 'appointments.php detail view renders Verified Citizen badge');

echo "PASS: citizen_ownership_and_verified_badge_test.php\n";
