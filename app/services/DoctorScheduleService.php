<?php
// app/services/DoctorScheduleService.php
//
// Centralized doctor schedule & session-slot availability logic (Task 1.2(2) / R7).
// Reads session windows, slot capacity, and per-provider overrides from HealthPolicy.
// Research basis: docs/RESEARCH_BASIS_LOCAL_POLICIES.md (CSC MC No. 21 s. 1991).

declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/../helpers/HealthPolicy.php';

use HealthPolicy;

final class DoctorScheduleService
{
    /**
     * Resolve an explicit session code ('AM'/'PM') or HH:MM(:SS) time string
     * into 'AM', 'PM', or null if outside configured clinic session hours.
     *
     * @param string     $timeOrSession 'AM', 'PM', '09:30', '14:00:00', etc.
     * @param array|null $sessions      Optional override of HealthPolicy::sessions().
     */
    public static function resolveSession(string $timeOrSession, ?array $sessions = null): ?string
    {
        $trimmed = trim($timeOrSession);
        if ($trimmed === '') {
            return null;
        }

        $upper = strtoupper($trimmed);
        if ($upper === 'AM' || $upper === 'PM') {
            return $upper;
        }

        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $trimmed, $m)) {
            return null;
        }

        $hhmm = $m[1] . ':' . $m[2];
        $sessions = $sessions ?? HealthPolicy::sessions();

        foreach (['AM', 'PM'] as $code) {
            if (!isset($sessions[$code]['start'], $sessions[$code]['end'])) {
                continue;
            }
            if ($hhmm >= $sessions[$code]['start'] && $hhmm <= $sessions[$code]['end']) {
                return $code;
            }
        }

        return null;
    }

    /**
     * Check whether a doctor is available for a given date, session/time,
     * optional service type, and current booked count for that session.
     *
     * @return array{
     *   available: bool,
     *   code: string,
     *   reason: ?string,
     *   day_of_week: ?string,
     *   session: ?string,
     *   booked: int,
     *   capacity: int,
     *   remaining_slots: int
     * }
     */
    public static function checkAvailability(
        string $employeeId,
        string $date,
        string $sessionOrTime,
        ?string $serviceType = null,
        int $bookedCount = 0,
        ?array $sessions = null,
        ?array $doctorSchedule = null
    ): array {
        $booked = max(0, $bookedCount);
        $sessions = $sessions ?? HealthPolicy::sessions();

        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($date));
        if ($dt === false || $dt->format('Y-m-d') !== trim($date)) {
            return self::buildAvailabilityResult(
                false,
                'invalid_date',
                'Invalid appointment date format (expected YYYY-MM-DD).',
                null,
                null,
                $booked,
                0
            );
        }

        $dayOfWeek = $dt->format('D');
        $session = self::resolveSession($sessionOrTime, $sessions);
        if ($session === null || !isset($sessions[$session])) {
            $am = $sessions['AM'] ?? ['start' => '08:00', 'end' => '12:00'];
            $pm = $sessions['PM'] ?? ['start' => '13:00', 'end' => '17:00'];
            $msg = sprintf(
                'Time/session must fall within clinic hours (AM: %s–%s, PM: %s–%s).',
                $am['start'],
                $am['end'],
                $pm['start'],
                $pm['end']
            );
            return self::buildAvailabilityResult(false, 'invalid_session', $msg, $dayOfWeek, null, $booked, 0);
        }

        $capacity = max(0, (int)($sessions[$session]['capacity'] ?? 0));
        $schedule = $doctorSchedule ?? HealthPolicy::doctorSchedule($employeeId);

        $dutyDays = $schedule['duty_days'] ?? [];
        if (!empty($dutyDays) && !in_array($dayOfWeek, $dutyDays, true)) {
            return self::buildAvailabilityResult(
                false,
                'off_duty',
                "Not scheduled on {$dayOfWeek}",
                $dayOfWeek,
                $session,
                $booked,
                $capacity
            );
        }

        $services = $schedule['services'] ?? [];
        $trimmedService = trim((string)$serviceType);
        if ($trimmedService !== '' && !empty($services)) {
            $normalizedAllowed = array_map(
                static fn($s) => strtolower(trim((string)$s)),
                $services
            );
            if (!in_array(strtolower($trimmedService), $normalizedAllowed, true)) {
                return self::buildAvailabilityResult(
                    false,
                    'service_mismatch',
                    "Does not handle {$trimmedService}",
                    $dayOfWeek,
                    $session,
                    $booked,
                    $capacity
                );
            }
        }

        if ($booked >= $capacity) {
            return self::buildAvailabilityResult(
                false,
                'session_full',
                "Session full ({$booked}/{$capacity})",
                $dayOfWeek,
                $session,
                $booked,
                $capacity
            );
        }

        return self::buildAvailabilityResult(true, 'ok', null, $dayOfWeek, $session, $booked, $capacity);
    }

    /**
     * @return array{
     *   available: bool,
     *   code: string,
     *   reason: ?string,
     *   day_of_week: ?string,
     *   session: ?string,
     *   booked: int,
     *   capacity: int,
     *   remaining_slots: int
     * }
     */
    private static function buildAvailabilityResult(
        bool $available,
        string $code,
        ?string $reason,
        ?string $dayOfWeek,
        ?string $session,
        int $booked,
        int $capacity
    ): array {
        return [
            'available'       => $available,
            'code'            => $code,
            'reason'          => $reason,
            'day_of_week'     => $dayOfWeek,
            'session'         => $session,
            'booked'          => $booked,
            'capacity'        => $capacity,
            'remaining_slots' => max(0, $capacity - $booked),
        ];
    }

    /** Statuses that do not consume a doctor's session slot. */
    private const INACTIVE_STATUSES = ['cancelled', 'canceled', 'no_show'];

    /**
     * Count active (non-cancelled / non-no_show) appointments for a doctor
     * in a specific date and session ('AM' or 'PM').
     *
     * @param array<int, array<string, mixed>> $appointments
     * @param array<int, int|string>           $doctorIdentifiers Numeric ID and/or employee_id string
     */
    public static function countBookedForSession(
        array $appointments,
        array $doctorIdentifiers,
        string $date,
        string $session,
        ?array $sessions = null
    ): int {
        $targetSession = self::resolveSession($session, $sessions);
        if ($targetSession === null) {
            return 0;
        }

        $targetIds = [];
        foreach ($doctorIdentifiers as $id) {
            $normalized = trim((string)$id);
            if ($normalized !== '') {
                $targetIds[$normalized] = true;
            }
        }
        if (empty($targetIds)) {
            return 0;
        }

        $targetDate = substr(trim($date), 0, 10);
        $count = 0;

        foreach ($appointments as $appt) {
            if (!is_array($appt)) {
                continue;
            }

            $status = strtolower(trim((string)($appt['status'] ?? '')));
            if (in_array($status, self::INACTIVE_STATUSES, true)) {
                continue;
            }

            $apptDate = substr(trim((string)($appt['appointment_date'] ?? '')), 0, 10);
            if ($apptDate !== $targetDate) {
                continue;
            }

            $apptDocIds = [
                trim((string)($appt['employee_id'] ?? '')),
                trim((string)($appt['doctor_id'] ?? '')),
            ];
            $matchesDoctor = false;
            foreach ($apptDocIds as $candidate) {
                if ($candidate !== '' && isset($targetIds[$candidate])) {
                    $matchesDoctor = true;
                    break;
                }
            }
            if (!$matchesDoctor) {
                continue;
            }

            $apptSession = self::resolveSession(
                (string)($appt['session'] ?? $appt['appointment_time'] ?? ''),
                $sessions
            );
            if ($apptSession === $targetSession) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Evaluate a list of doctor records for dropdown rendering in appointments.php and triage.php.
     *
     * @param array<int, array<string, mixed>> $doctors
     * @param array<int, array<string, mixed>> $appointments
     * @return array<int, array<string, mixed>>
     */
    public static function evaluateDoctors(
        array $doctors,
        string $date,
        string $sessionOrTime,
        ?string $serviceType = null,
        array $appointments = [],
        ?array $sessions = null
    ): array {
        $sessions = $sessions ?? HealthPolicy::sessions();
        $resolvedSession = self::resolveSession($sessionOrTime, $sessions);
        $results = [];

        foreach ($doctors as $doc) {
            $employeeCode = trim((string)($doc['employee_id'] ?? ''));
            $numericId = $doc['id'] ?? null;
            $lookupKey = $employeeCode !== '' ? $employeeCode : (string)$numericId;
            $name = trim((string)($doc['name'] ?? $doc['full_name'] ?? $lookupKey));

            $identifiers = array_values(array_filter(
                [$numericId, $employeeCode],
                static fn($v) => $v !== null && trim((string)$v) !== ''
            ));

            $booked = $resolvedSession !== null
                ? self::countBookedForSession($appointments, $identifiers, $date, $resolvedSession, $sessions)
                : 0;

            $check = self::checkAvailability(
                $lookupKey,
                $date,
                $sessionOrTime,
                $serviceType,
                $booked,
                $sessions
            );

            $optionLabel = $check['available']
                ? sprintf('%s (%d/%d slots left)', $name, $check['remaining_slots'], $check['capacity'])
                : sprintf('%s — %s', $name, (string)$check['reason']);

            $results[] = array_merge($check, [
                'id'           => $numericId,
                'employee_id'  => $employeeCode,
                'name'         => $name,
                'disabled'     => !$check['available'],
                'option_label' => $optionLabel,
            ]);
        }

        return $results;
    }
}
