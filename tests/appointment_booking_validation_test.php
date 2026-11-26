<?php
// tests/appointment_booking_validation_test.php
// TDD tests for AppointmentController::validateDoctorScheduleForBooking()
// Covers the 4 schedule/capacity bugs previously present in AppointmentController::store().

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Controllers/AppointmentController.php';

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

$controller = new AppointmentController();

// Seed doctor record matching config/doctor_schedules.json:
// HMP-0001 -> Mon, Wed, Fri | General Consultation
$doctorHmp1 = [
    'id'          => 1,
    'employee_id' => 'HMP-0001',
    'full_name'   => 'Dr. Juan Dela Cruz',
];

// ---------------------------------------------------------------------
// Bug 1: Numeric DB id (1) vs employee_id ('HMP-0001') lookup
// 2026-11-24 is Tuesday -> HMP-0001 is off-duty (Mon/Wed/Fri only)
// ---------------------------------------------------------------------
$offDutyErr = $controller->validateDoctorScheduleForBooking(
    [
        'employee_id'      => 1,
        'appointment_date' => '2026-11-24',
        'appointment_time' => '09:00',
        'service_type'     => 'General Consultation',
    ],
    $doctorHmp1,
    []
);
assert_true('Rejects HMP-0001 on Tue even when booking passes numeric id=1', is_array($offDutyErr));
assert_eq('Off-duty rejection has success=false', $offDutyErr['success'] ?? null, false);
assert_eq('Off-duty rejection returns HTTP 422', $offDutyErr['code'] ?? null, 422);
assert_true('Off-duty message mentions Tue', str_contains((string)($offDutyErr['message'] ?? ''), 'Tue'), (string)($offDutyErr['message'] ?? ''));

// ---------------------------------------------------------------------
// Bug 2: Hardcoded 08:00-12:00 / 13:00-17:00 instead of HealthPolicy::sessions()
// Custom AM session ends at 11:30 -> 11:45 must be rejected
// ---------------------------------------------------------------------
$customSessions = [
    'AM' => ['start' => '07:30', 'end' => '11:30', 'capacity' => 8],
    'PM' => ['start' => '13:30', 'end' => '16:30', 'capacity' => 8],
];
$customHoursErr = $controller->validateDoctorScheduleForBooking(
    [
        'employee_id'      => 1,
        'appointment_date' => '2026-11-23', // Mon
        'appointment_time' => '11:45',
        'service_type'     => 'General Consultation',
    ],
    $doctorHmp1,
    [],
    $customSessions
);
assert_true('Rejects 11:45 when custom AM session ends at 11:30', is_array($customHoursErr));
assert_eq('Custom hours rejection returns HTTP 422', $customHoursErr['code'] ?? null, 422);

// ---------------------------------------------------------------------
// Bug 3: Hardcoded daily cap of 40 instead of 8 slots/session (ignoring cancelled)
// ---------------------------------------------------------------------
$eightActiveAm = [];
for ($i = 0; $i < 8; $i++) {
    $eightActiveAm[] = [
        'employee_id'      => 1,
        'appointment_date' => '2026-11-23',
        'appointment_time' => '09:00',
        'status'           => 'approved',
    ];
}

// 9th AM booking must be rejected (8/8 full)
$fullAmErr = $controller->validateDoctorScheduleForBooking(
    [
        'employee_id'      => 1,
        'appointment_date' => '2026-11-23',
        'appointment_time' => '10:00',
        'service_type'     => 'General Consultation',
    ],
    $doctorHmp1,
    $eightActiveAm
);
assert_true('Rejects 9th AM booking when session capacity is 8', is_array($fullAmErr));
assert_eq('Session full rejection returns HTTP 422', $fullAmErr['code'] ?? null, 422);
assert_true('Session full message mentions 8/8', str_contains((string)($fullAmErr['message'] ?? ''), '8/8'), (string)($fullAmErr['message'] ?? ''));

// Same day PM session is still open (0/8) even though AM is full
$pmAllowed = $controller->validateDoctorScheduleForBooking(
    [
        'employee_id'      => 1,
        'appointment_date' => '2026-11-23',
        'appointment_time' => '14:00',
        'service_type'     => 'General Consultation',
    ],
    $doctorHmp1,
    $eightActiveAm
);
assert_eq('Allows PM booking when only AM session is full', $pmAllowed, null);

// Cancelled & no_show appointments do NOT consume slots (7 active + 2 cancelled = 7/8 -> allowed)
$sevenActiveTwoInactive = array_slice($eightActiveAm, 0, 7);
$sevenActiveTwoInactive[] = [
    'employee_id'      => 1,
    'appointment_date' => '2026-11-23',
    'appointment_time' => '09:30',
    'status'           => 'cancelled',
];
$sevenActiveTwoInactive[] = [
    'employee_id'      => 1,
    'appointment_date' => '2026-11-23',
    'appointment_time' => '09:45',
    'status'           => 'no_show',
];
$withCancelledAllowed = $controller->validateDoctorScheduleForBooking(
    [
        'employee_id'      => 1,
        'appointment_date' => '2026-11-23',
        'appointment_time' => '10:30',
        'service_type'     => 'General Consultation',
    ],
    $doctorHmp1,
    $sevenActiveTwoInactive
);
assert_eq('Allows 8th active AM booking when 2 others are cancelled/no_show', $withCancelledAllowed, null);

// ---------------------------------------------------------------------
// Bug 4: Missing service_type check (HMP-0001 only handles General Consultation)
// ---------------------------------------------------------------------
$wrongServiceErr = $controller->validateDoctorScheduleForBooking(
    [
        'employee_id'      => 1,
        'appointment_date' => '2026-11-23', // Mon (on duty)
        'appointment_time' => '09:00',
        'service_type'     => 'Dental Consultation',
    ],
    $doctorHmp1,
    []
);
assert_true('Rejects Dental Consultation for General Consultation doctor HMP-0001', is_array($wrongServiceErr));
assert_eq('Service mismatch returns HTTP 422', $wrongServiceErr['code'] ?? null, 422);

// ---------------------------------------------------------------------
// Happy path: On-duty, right service, within session hours, under capacity
// ---------------------------------------------------------------------
$validResult = $controller->validateDoctorScheduleForBooking(
    [
        'employee_id'      => 1,
        'appointment_date' => '2026-11-23',
        'appointment_time' => '09:30',
        'service_type'     => 'General Consultation',
    ],
    $doctorHmp1,
    array_slice($eightActiveAm, 0, 2)
);
assert_eq('Valid Mon AM booking returns null (no error)', $validResult, null);

// ---------------------------------------------------------------------
// Summary
// ---------------------------------------------------------------------
echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All AppointmentController booking validation tests passed.\n";
