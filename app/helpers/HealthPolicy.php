<?php
// app/helpers/HealthPolicy.php
//
// Single read-point for LOCAL HEALTH & SANITATION POLICY values that the
// system must NOT hardcode (they are set by the City Health Office / LGU).
//
// Every default below is RESEARCH-BASED and documented, with sources, in:
//   docs/RESEARCH_BASIS_LOCAL_POLICIES.md
//
// Values are stored in `system_settings` (via the Settings engine) and are
// editable by administrators in Management > Settings > Health Policies.
// If no DB value exists, the research-based default is used.

require_once __DIR__ . '/Settings.php';

final class HealthPolicy
{
    /** Research-based defaults (see docs/RESEARCH_BASIS_LOCAL_POLICIES.md). */
    public const DEFAULTS = [
        // R3 — Services a nurse/midwife may complete without a physician consult
        // Basis: RA 7392 (Midwifery Act), RA 9173 Sec. 28 (Nursing Act), DOH AO 2012-0029 (PhilPEN)
        'modules.health_center.nurse_midwife_services' =>
            'Prenatal Care,Postnatal Care,Immunization,Family Planning,Blood Pressure Monitoring,Nutrition Counseling',

        // R4 — Allow direct emergency referral from triage/assessment without waiting for physician consult
        'modules.health_center.allow_emergency_referral_from_assessment' => true,

        // R5 — Maintenance-medicine refills (hypertension / diabetes)
        // Basis: DOH AO 2012-0029 (PhilPEN) — stable patients followed up every 1–3 months
        'modules.health_center.refill_consult_validity_days' => 90,
        'modules.health_center.refill_max_supply_days'       => 30,

        // R7 — Doctor duty sessions & slot capacity
        // Basis: CSC MC No. 21 s. 1991 / Omnibus Rules on Book V of EO 292 (8–12, 1–5, Mon–Fri);
        //        slot count derived from existing setting consultation_duration (30 min) × 4-hour session
        'modules.health_center.session_am_start'  => '08:00',
        'modules.health_center.session_am_end'    => '12:00',
        'modules.health_center.session_pm_start'  => '13:00',
        'modules.health_center.session_pm_end'    => '17:00',
        'modules.health_center.default_duty_days' => 'Mon,Tue,Wed,Thu,Fri',
        'modules.health_center.slots_per_session' => 8,

        // R14 — Payment proof & inspection timing for sanitary permits
        // Basis: ARTA-DTI-DILG-DICT JMC No. 01 s. 2021 (one-time assessment & payment; post-issuance inspection)
        'modules.sanitation.require_or_before_release' => true,
        'modules.sanitation.inspection_timing'         => 'post_issuance', // 'post_issuance' | 'pre_issuance'

        // R16 — Sanitary Order compliance period after a failed inspection
        // Basis: PD 856 IRR (Ch. III, Food Establishments) — report/order served within 48 hours;
        //        "reasonable period" set by the health officer (no fixed statutory number of days),
        //        period inclusive of Saturdays, Sundays and holidays; second order before revocation.
        'modules.sanitation.sanitary_order_service_hours'    => 48,
        'modules.sanitation.default_compliance_period_days'  => 15,   // LGU discretionary — system starting value only
        'modules.sanitation.compliance_period_calendar_days' => true,
        'modules.sanitation.max_sanitary_orders'             => 2,
    ];

    public const VALID_DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    public const INSPECTION_TIMINGS = ['post_issuance', 'pre_issuance'];

    /** Raw value with research-based fallback. */
    public static function raw(string $key): mixed
    {
        $default = self::DEFAULTS[$key] ?? null;
        try {
            return class_exists('Settings') ? Settings::get($key, $default) : $default;
        } catch (Throwable $e) {
            return $default;
        }
    }

    public static function int(string $key, int $min = 0, ?int $max = null): int
    {
        $val = self::raw($key);
        $int = is_numeric($val) ? (int)$val : (is_bool($val) ? (int)$val : (int)(self::DEFAULTS[$key] ?? 0));
        if ($int < $min) $int = $min;
        if ($max !== null && $int > $max) $int = $max;
        return $int;
    }

    public static function bool(string $key): bool
    {
        return filter_var(self::raw($key), FILTER_VALIDATE_BOOLEAN);
    }

    /** Comma-separated list → trimmed, de-duplicated array (empty items removed). */
    public static function list(string $key): array
    {
        $val = self::raw($key);
        if (is_array($val)) {
            $items = $val;
        } else {
            $items = explode(',', (string)$val);
        }
        $items = array_values(array_unique(array_filter(array_map('trim', $items), static fn($v) => $v !== '')));
        return $items;
    }

    /** HH:MM time string, falling back to the default if malformed. */
    public static function time(string $key): string
    {
        $val = trim((string)self::raw($key));
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $val)) {
            return $val;
        }
        return (string)(self::DEFAULTS[$key] ?? '00:00');
    }

    // ------------------------------------------------------------------
    // Convenience accessors used by module code
    // ------------------------------------------------------------------

    /** R3: services a nurse/midwife may complete without a doctor consultation. */
    public static function nurseMidwifeServices(): array
    {
        return self::list('modules.health_center.nurse_midwife_services');
    }

    /** R4: allow emergency outbound referral directly from triage/assessment without waiting for a doctor consultation. */
    public static function allowEmergencyReferralFromAssessment(): bool
    {
        return self::bool('modules.health_center.allow_emergency_referral_from_assessment');
    }

    /** R5: days a consultation remains valid for maintenance-medicine refills. */
    public static function refillConsultValidityDays(): int
    {
        return self::int('modules.health_center.refill_consult_validity_days', 1, 365);
    }

    /** R5: maximum days' supply of maintenance medicine dispensed per refill. */
    public static function refillMaxSupplyDays(): int
    {
        return self::int('modules.health_center.refill_max_supply_days', 1, 180);
    }

    /** R7: default duty days (used when a doctor has no override in config/doctor_schedules.json). */
    public static function defaultDutyDays(): array
    {
        $days = array_values(array_intersect(self::VALID_DAYS, self::list('modules.health_center.default_duty_days')));
        return $days ?: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
    }

    /** R7: AM / PM consultation sessions with slot capacity. */
    public static function sessions(): array
    {
        $capacity = self::int('modules.health_center.slots_per_session', 1, 200);
        return [
            'AM' => [
                'start'    => self::time('modules.health_center.session_am_start'),
                'end'      => self::time('modules.health_center.session_am_end'),
                'capacity' => $capacity,
            ],
            'PM' => [
                'start'    => self::time('modules.health_center.session_pm_start'),
                'end'      => self::time('modules.health_center.session_pm_end'),
                'capacity' => $capacity,
            ],
        ];
    }

    /**
     * R7: per-doctor schedule overrides from config/doctor_schedules.json.
     * Returns ['duty_days' => [...], 'services' => [...]] for the given employee ID,
     * falling back to the default duty days when no override exists.
     */
    public static function doctorSchedule(string $employeeId): array
    {
        static $overrides = null;
        if ($overrides === null) {
            $overrides = [];
            $file = __DIR__ . '/../../config/doctor_schedules.json';
            if (is_readable($file)) {
                $json = json_decode((string)file_get_contents($file), true);
                if (is_array($json) && isset($json['providers']) && is_array($json['providers'])) {
                    $overrides = $json['providers'];
                }
            }
        }

        $entry = $overrides[$employeeId] ?? [];
        $days = isset($entry['duty_days']) && is_array($entry['duty_days'])
            ? array_values(array_intersect(self::VALID_DAYS, $entry['duty_days']))
            : [];

        return [
            'duty_days'   => $days ?: self::defaultDutyDays(),
            'services'    => isset($entry['services']) && is_array($entry['services']) ? array_values($entry['services']) : [],
            'is_override' => !empty($entry),
        ];
    }

    /** R14: must the Treasury Official Receipt be recorded before permit release? */
    public static function requireOfficialReceiptBeforeRelease(): bool
    {
        return self::bool('modules.sanitation.require_or_before_release');
    }

    /** R14: 'post_issuance' (JMC 01 s. 2021 default) or 'pre_issuance'. */
    public static function inspectionTiming(): string
    {
        $val = (string)self::raw('modules.sanitation.inspection_timing');
        return in_array($val, self::INSPECTION_TIMINGS, true) ? $val : 'post_issuance';
    }

    /** R16: hours within which the inspection report / Sanitary Order must be served. */
    public static function sanitaryOrderServiceHours(): int
    {
        return self::int('modules.sanitation.sanitary_order_service_hours', 1, 720);
    }

    /** R16: default compliance period (days) pre-filled on a Sanitary Order; inspector may change per order. */
    public static function defaultCompliancePeriodDays(): int
    {
        return self::int('modules.sanitation.default_compliance_period_days', 1, 365);
    }

    /** R16: compliance period counts calendar days (incl. Saturdays, Sundays, holidays). */
    public static function compliancePeriodIsCalendarDays(): bool
    {
        return self::bool('modules.sanitation.compliance_period_calendar_days');
    }

    /**
     * Compute compliance deadline date (YYYY-MM-DD) from a start date, respecting
     * whether the policy counts calendar days or working days (Monday–Friday).
     */
    public static function computeComplianceDeadline(string $startDate, ?int $days = null, ?bool $calendarDays = null): string
    {
        $n = max(1, $days ?? self::defaultCompliancePeriodDays());
        $useCalendar = $calendarDays ?? self::compliancePeriodIsCalendarDays();
        $dt = new \DateTimeImmutable($startDate);

        if ($useCalendar) {
            return $dt->modify("+{$n} days")->format('Y-m-d');
        }

        $added = 0;
        while ($added < $n) {
            $dt = $dt->modify('+1 day');
            $dow = (int)$dt->format('N'); // 1=Mon .. 5=Fri, 6=Sat, 7=Sun
            if ($dow <= 5) {
                $added++;
            }
        }
        return $dt->format('Y-m-d');
    }

    /** R16: number of Sanitary Orders issued before the case is recommended for permit revocation. */
    public static function maxSanitaryOrders(): int
    {
        return self::int('modules.sanitation.max_sanitary_orders', 1, 5);
    }
}
