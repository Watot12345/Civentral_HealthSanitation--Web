<?php
// tests/doctor_schedule_service_test.php
// TDD test suite for App\Services\DoctorScheduleService (Task 1.2(2) / G.4)

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers/HealthPolicy.php';
require_once __DIR__ . '/../app/services/DoctorScheduleService.php';

use App\Services\DoctorScheduleService;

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
// 1. Session resolution (AM / PM windows from HealthPolicy::sessions())
// =====================================================================

// Catches broken case-insensitive AM/PM pass-through
assert_eq('Resolves explicit AM session', DoctorScheduleService::resolveSession('AM'), 'AM');
assert_eq('Resolves lowercase pm session', DoctorScheduleService::resolveSession('pm'), 'PM');

// Catches wrong boundary comparisons (< vs <=) on default 08:00-12:00 / 13:00-17:00 windows
assert_eq('Resolves 08:00 as AM start boundary', DoctorScheduleService::resolveSession('08:00'), 'AM');
assert_eq('Resolves 10:30 as AM', DoctorScheduleService::resolveSession('10:30'), 'AM');
assert_eq('Resolves 12:00 as AM end boundary', DoctorScheduleService::resolveSession('12:00'), 'AM');
assert_eq('Resolves 13:00 as PM start boundary', DoctorScheduleService::resolveSession('13:00'), 'PM');
assert_eq('Resolves 14:30:00 (with seconds) as PM', DoctorScheduleService::resolveSession('14:30:00'), 'PM');
assert_eq('Resolves 17:00 as PM end boundary', DoctorScheduleService::resolveSession('17:00'), 'PM');

// Catches missing out-of-hours rejection (lunch break, before open, after close, malformed)
assert_eq('Rejects 12:30 lunch break as null', DoctorScheduleService::resolveSession('12:30'), null);
assert_eq('Rejects 07:59 before clinic hours as null', DoctorScheduleService::resolveSession('07:59'), null);
assert_eq('Rejects 17:01 after clinic hours as null', DoctorScheduleService::resolveSession('17:01'), null);
assert_eq('Rejects empty string as null', DoctorScheduleService::resolveSession(''), null);
assert_eq('Rejects garbage string as null', DoctorScheduleService::resolveSession('not-a-time'), null);

// Catches hardcoded 08:00-12:00 / 13:00-17:00 instead of respecting configured sessions
$customSessions = [
    'AM' => ['start' => '07:30', 'end' => '11:30', 'capacity' => 6],
    'PM' => ['start' => '13:30', 'end' => '16:30', 'capacity' => 6],
];
assert_eq('Respects custom AM start 07:30', DoctorScheduleService::resolveSession('07:45', $customSessions), 'AM');
assert_eq('Rejects 11:45 under custom AM end 11:30', DoctorScheduleService::resolveSession('11:45', $customSessions), null);
assert_eq('Rejects 16:45 under custom PM end 16:30', DoctorScheduleService::resolveSession('16:45', $customSessions), null);

// =====================================================================
// 2. Doctor availability check (duty day, service match, session slots)
//    Dates: 2026-11-23 = Mon, 2026-11-24 = Tue, 2026-11-28 = Sat
//    Seed config/doctor_schedules.json:
//      HMP-0001 -> Mon, Wed, Fri | General Consultation
//      HMP-0003 -> Tue, Thu      | Dental Consultation
// =====================================================================

// Catches broken happy path or wrong remaining slot arithmetic
$avail = DoctorScheduleService::checkAvailability('HMP-0001', '2026-11-23', 'AM', 'General Consultation', 3);
assert_eq('HMP-0001 available on Mon AM for General Consultation', $avail['available'], true);
assert_eq('HMP-0001 happy path code is ok', $avail['code'], 'ok');
assert_eq('HMP-0001 happy path reason is null', $avail['reason'], null);
assert_eq('HMP-0001 happy path day_of_week is Mon', $avail['day_of_week'], 'Mon');
assert_eq('HMP-0001 happy path session is AM', $avail['session'], 'AM');
assert_eq('HMP-0001 happy path remaining_slots = 5 (8 - 3)', $avail['remaining_slots'], 5);
assert_eq('HMP-0001 happy path capacity = 8', $avail['capacity'], 8);

// Catches missing off-duty weekday rejection (HMP-0001 does not work Tue)
$offDuty = DoctorScheduleService::checkAvailability('HMP-0001', '2026-11-24', 'AM', 'General Consultation', 0);
assert_eq('HMP-0001 unavailable on Tue (off-duty)', $offDuty['available'], false);
assert_eq('HMP-0001 off-duty code', $offDuty['code'], 'off_duty');
assert_true('HMP-0001 off-duty reason mentions Tue', str_contains((string)$offDuty['reason'], 'Tue'), (string)$offDuty['reason']);

// Catches missing service-type check (HMP-0001 only handles General Consultation)
$wrongSvc = DoctorScheduleService::checkAvailability('HMP-0001', '2026-11-23', 'PM', 'Dental Consultation', 0);
assert_eq('HMP-0001 unavailable for Dental Consultation', $wrongSvc['available'], false);
assert_eq('HMP-0001 service mismatch code', $wrongSvc['code'], 'service_mismatch');

// Catches case-sensitivity bug in service matching
$caseSvc = DoctorScheduleService::checkAvailability('HMP-0003', '2026-11-24', '14:00', 'dental consultation', 1);
assert_eq('HMP-0003 matches service case-insensitively on Tue PM', $caseSvc['available'], true);
assert_eq('HMP-0003 resolves 14:00 to PM', $caseSvc['session'], 'PM');
assert_eq('HMP-0003 remaining slots = 7', $caseSvc['remaining_slots'], 7);

// Catches broken default schedule fallback for doctors without JSON override
$defaultWeekday = DoctorScheduleService::checkAvailability('HMP-9999', '2026-11-24', 'AM', 'Pediatric Consultation', 0);
assert_eq('Unlisted doctor falls back to Mon-Fri and any service', $defaultWeekday['available'], true);

$defaultWeekend = DoctorScheduleService::checkAvailability('HMP-9999', '2026-11-28', 'AM', 'General Consultation', 0);
assert_eq('Unlisted doctor is off-duty on Saturday', $defaultWeekend['available'], false);
assert_eq('Unlisted doctor Saturday code is off_duty', $defaultWeekend['code'], 'off_duty');

// Catches off-by-one capacity check (booked == capacity must be rejected)
$full = DoctorScheduleService::checkAvailability('HMP-0001', '2026-11-23', 'AM', 'General Consultation', 8);
assert_eq('Session at 8/8 capacity is unavailable', $full['available'], false);
assert_eq('Session full code', $full['code'], 'session_full');
assert_eq('Session full remaining_slots is 0', $full['remaining_slots'], 0);
assert_true('Session full reason shows 8/8', str_contains((string)$full['reason'], '8/8'), (string)$full['reason']);

// Catches negative remaining_slots when overbooked (booked > capacity)
$over = DoctorScheduleService::checkAvailability('HMP-0001', '2026-11-23', 'AM', 'General Consultation', 10);
assert_eq('Overbooked session is unavailable', $over['available'], false);
assert_eq('Overbooked remaining_slots clamped to 0', $over['remaining_slots'], 0);

// Catches missing invalid session/time rejection
$badTime = DoctorScheduleService::checkAvailability('HMP-0001', '2026-11-23', '12:30', 'General Consultation', 0);
assert_eq('Lunch-hour time 12:30 rejected', $badTime['available'], false);
assert_eq('Lunch-hour code is invalid_session', $badTime['code'], 'invalid_session');

// Catches missing invalid date rejection
$badDate = DoctorScheduleService::checkAvailability('HMP-0001', 'not-a-date', 'AM', 'General Consultation', 0);
assert_eq('Malformed date rejected', $badDate['available'], false);
assert_eq('Malformed date code is invalid_date', $badDate['code'], 'invalid_date');

// =====================================================================
// 3. Counting session bookings & evaluating doctor dropdown options
// =====================================================================

$sampleAppointments = [
    // Counted: HMP-0001 (id 10), Mon AM, scheduled
    ['employee_id' => 10, 'appointment_date' => '2026-11-23', 'appointment_time' => '08:30:00', 'status' => 'scheduled'],
    // Counted: HMP-0001 matched by employee code string, Mon AM, approved
    ['employee_id' => 'HMP-0001', 'appointment_date' => '2026-11-23', 'appointment_time' => '11:00', 'status' => 'approved'],
    // Ignored: cancelled
    ['employee_id' => 10, 'appointment_date' => '2026-11-23', 'appointment_time' => '09:00', 'status' => 'cancelled'],
    // Ignored: no_show (mixed case)
    ['employee_id' => 10, 'appointment_date' => '2026-11-23', 'appointment_time' => '09:30', 'status' => 'No_Show'],
    // Ignored: PM session (not AM)
    ['employee_id' => 10, 'appointment_date' => '2026-11-23', 'appointment_time' => '14:00', 'status' => 'scheduled'],
    // Ignored: different date
    ['employee_id' => 10, 'appointment_date' => '2026-11-25', 'appointment_time' => '09:00', 'status' => 'scheduled'],
    // Ignored: different doctor
    ['employee_id' => 20, 'appointment_date' => '2026-11-23', 'appointment_time' => '09:00', 'status' => 'scheduled'],
];

// Catches counting cancelled/no_show, wrong session, wrong date, or failing to match numeric id + employee code
$bookedAm = DoctorScheduleService::countBookedForSession($sampleAppointments, [10, 'HMP-0001'], '2026-11-23', 'AM');
assert_eq('Counts exactly 2 active AM bookings for HMP-0001 on 2026-11-23', $bookedAm, 2);

$bookedPm = DoctorScheduleService::countBookedForSession($sampleAppointments, [10, 'HMP-0001'], '2026-11-23', 'PM');
assert_eq('Counts exactly 1 active PM booking for HMP-0001 on 2026-11-23', $bookedPm, 1);

// Catches broken dropdown evaluation across multiple doctors (available vs off-duty vs service mismatch)
$doctors = [
    ['id' => 10, 'employee_id' => 'HMP-0001', 'name' => 'Dr. Juan Dela Cruz'],
    ['id' => 20, 'employee_id' => 'HMP-0003', 'name' => 'Dr. Carlo Ramos'],
];

$evaluated = DoctorScheduleService::evaluateDoctors($doctors, '2026-11-23', 'AM', 'General Consultation', $sampleAppointments);
assert_eq('Evaluates both doctors', count($evaluated), 2);

// Doctor 1: HMP-0001 is on-duty Mon, handles General Consultation, 2 booked -> 6 left
assert_eq('HMP-0001 is enabled on Mon AM', $evaluated[0]['disabled'], false);
assert_eq('HMP-0001 booked count is 2', $evaluated[0]['booked'], 2);
assert_eq('HMP-0001 remaining slots is 6', $evaluated[0]['remaining_slots'], 6);
assert_true('HMP-0001 label shows remaining slots', str_contains($evaluated[0]['option_label'], '6/8'), $evaluated[0]['option_label']);

// Doctor 2: HMP-0003 is off-duty Mon (Tue/Thu only) -> disabled with reason
assert_eq('HMP-0003 is disabled on Mon AM', $evaluated[1]['disabled'], true);
assert_eq('HMP-0003 code is off_duty', $evaluated[1]['code'], 'off_duty');
assert_true('HMP-0003 label includes reason', str_contains($evaluated[1]['option_label'], 'Not scheduled on Mon'), $evaluated[1]['option_label']);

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
echo "All DoctorScheduleService tests passed.\n";
