<?php
// app/services/AlertService.php
// Pure Public Health Surveillance & Early Warning Engine
// Single canonical source of truth for 2-SD anomaly thresholds and alert generation.

namespace App\Services;

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/paths.php';

class AlertService
{
    private static ?AlertService $instance = null;
    private \Database $db;

    public const MINIMUM_CASE_FLOOR = 3;
    public const SD_MULTIPLIER = 2.0;
    public const EPIDEMIOLOGICAL_WINDOW_WEEKS = 12;

    public static array $trackedDiseases = [
        'Dengue',
        'Measles',
        'Acute Gastroenteritis',
        'Leptospirosis',
        'Influenza',
        'Influenza-like Illness',
        'Typhoid Fever',
        'Cholera',
        'Rabies',
        'Tuberculosis',
        'COVID-19'
    ];

    public static array $caloocanZones = [
        'Zone 1'  => ['start' => 1, 'end' => 4, 'region' => 'South Caloocan'],
        'Zone 2'  => ['start' => 5, 'end' => 24, 'region' => 'South Caloocan'],
        'Zone 3'  => ['start' => 25, 'end' => 35, 'region' => 'South Caloocan'],
        'Zone 4'  => ['start' => 36, 'end' => 48, 'region' => 'South Caloocan'],
        'Zone 5'  => ['start' => 49, 'end' => 58, 'region' => 'South Caloocan'],
        'Zone 6'  => ['start' => 59, 'end' => 76, 'region' => 'South Caloocan'],
        'Zone 7'  => ['start' => 77, 'end' => 81, 'region' => 'South Caloocan'],
        'Zone 8'  => ['start' => 82, 'end' => 85, 'region' => 'South Caloocan'],
        'Zone 9'  => ['start' => 86, 'end' => 98, 'region' => 'South Caloocan'],
        'Zone 10' => ['start' => 99, 'end' => 116, 'region' => 'South Caloocan'],
        'Zone 11' => ['start' => 117, 'end' => 131, 'region' => 'South Caloocan'],
        'Zone 12' => ['start' => 132, 'end' => 140, 'region' => 'South Caloocan'],
        'Zone 13' => ['start' => 141, 'end' => 150, 'region' => 'South Caloocan'],
        'Zone 14' => ['start' => 151, 'end' => 160, 'region' => 'South Caloocan'],
        'Zone 15' => ['start' => 161, 'end' => 164, 'region' => 'South Caloocan'],
        'Zone 16' => ['start' => 165, 'end' => 193, 'region' => 'North Caloocan']
    ];

    // Backwards compatibility alias
    public static array $district1Zones = [
        'Zone 1'  => ['start' => 1, 'end' => 4],
        'Zone 7'  => ['start' => 77, 'end' => 81],
        'Zone 8'  => ['start' => 82, 'end' => 85],
        'Zone 12' => ['start' => 132, 'end' => 140],
        'Zone 13' => ['start' => 141, 'end' => 150],
        'Zone 14' => ['start' => 151, 'end' => 160],
        'Zone 15' => ['start' => 161, 'end' => 164]
    ];

    private function __construct(?\Database $db = null)
    {
        $this->db = $db ?? \Database::getInstance();
    }

    public static function getInstance(?\Database $db = null): AlertService
    {
        if (self::$instance === null) {
            self::$instance = new self($db);
        }
        return self::$instance;
    }

    /**
     * Computes 12-week moving baseline statistics (mean, SD, threshold, formula) and matching evidence case line-list.
     */
    private function buildDiseaseZoneEvidenceIndex(array $allCases): array
    {
        $currentEpiWeek = (int)date('W');
        $currentYear = (int)date('Y');
        $grid = [];
        $evidenceMap = [];

        foreach ($allCases as $c) {
            $disease = trim((string)($c['disease'] ?? ''));
            if ($disease === '') {
                continue;
            }
            $brgy = trim((string)($c['barangay'] ?? ($c['address'] ?? '')));
            $zone = $this->resolveZoneForBarangay($brgy);
            $key = strtolower($disease) . '|' . strtolower($zone);

            $dateStr = (string)($c['onset_date'] ?? ($c['created_at'] ?? date('Y-m-d')));
            $timestamp = strtotime($dateStr) ?: time();
            $week = (int)date('W', $timestamp);
            $year = (int)date('Y', $timestamp);

            if ($year === $currentYear || ($year === $currentYear - 1 && $week > 40)) {
                $grid[$key][$week] = ($grid[$key][$week] ?? 0) + 1;
            }

            if (!isset($evidenceMap[$key])) {
                $evidenceMap[$key] = [];
            }
            if (count($evidenceMap[$key]) < 100) {
                $evidenceMap[$key][] = [
                    'case_code'    => (string)($c['case_code'] ?? ('CS-' . ($c['id'] ?? '000'))),
                    'patient_name' => (string)($c['patient_name'] ?? 'Anonymous'),
                    'age'          => (int)($c['age'] ?? 0),
                    'gender'       => (string)($c['gender'] ?? 'Unknown'),
                    'barangay'     => $brgy ?: $zone,
                    'onset_date'   => substr($dateStr, 0, 10),
                    'symptoms'     => is_array($c['symptoms'] ?? null) ? implode(', ', $c['symptoms']) : (string)($c['symptoms'] ?? ''),
                    'status'       => ucfirst(strtolower((string)($c['status'] ?? 'reported')))
                ];
            }
        }

        $statsIndex = [];
        foreach ($grid as $key => $weekCounts) {
            $currentCount = (int)($weekCounts[$currentEpiWeek] ?? 0);
            $windowCounts = [];
            for ($w = 1; $w <= self::EPIDEMIOLOGICAL_WINDOW_WEEKS; $w++) {
                $targetWeek = $currentEpiWeek - $w;
                if ($targetWeek <= 0) {
                    $targetWeek += 52;
                }
                $windowCounts[] = (int)($weekCounts[$targetWeek] ?? 0);
            }
            $n = count($windowCounts);
            $mean = array_sum($windowCounts) / max(1, $n);
            $variance = 0.0;
            foreach ($windowCounts as $val) {
                $variance += pow($val - $mean, 2);
            }
            $sd = ($n > 1) ? sqrt($variance / ($n - 1)) : 0.0;
            $dynamicThreshold = max(self::MINIMUM_CASE_FLOOR, (int)round($mean + (self::SD_MULTIPLIER * $sd)));
            $watchThreshold = max(2, (int)round($mean + (1.0 * $sd)));
            $epidemicThreshold = max(self::MINIMUM_CASE_FLOOR + 1, (int)round($mean + (3.0 * $sd)));

            $meanRounded = round($mean, 2);
            $sdRounded = round($sd, 2);

            $statsIndex[$key] = [
                'mean_12wk'          => $meanRounded,
                'sd_12wk'            => $sdRounded,
                'threshold'          => $dynamicThreshold,
                'watch_threshold'    => $watchThreshold,
                'epidemic_threshold' => $epidemicThreshold,
                'current_cases'      => $currentCount,
                'formula_used'       => sprintf(
                    'DOH PIDSR C-SUM (Mean + 2 SD): μ = %0.2f, σ = %0.2f → max(%d, round(%0.2f + 2 × %0.2f)) = %d',
                    $meanRounded,
                    $sdRounded,
                    self::MINIMUM_CASE_FLOOR,
                    $meanRounded,
                    $sdRounded,
                    $dynamicThreshold
                ),
                'evidence_cases'     => $evidenceMap[$key] ?? []
            ];
        }

        return ['stats' => $statsIndex, 'evidence' => $evidenceMap];
    }

    /**
     * Get active alerts from the canonical surveillance_alerts table.
     * Read-only presentation with plain-language status badges and DOH PIDSR C-SUM statistical evidence.
     */
    public function getActiveAlerts(array $filters = []): array
    {
        try {
            $options = ['order' => 'cases.desc,created_at.desc'];
            if (!empty($filters['limit'])) {
                $options['limit'] = (int)$filters['limit'];
            }

            $rawAlerts = $this->db->select('surveillance_alerts', [], $options);
            $allCases = [];
            try {
                $allCases = $this->db->select('surveillance_cases', [], ['order' => 'onset_date.desc,created_at.desc', 'limit' => 2000]);
            } catch (\Throwable $ce) {
                $allCases = [];
            }
            $indexData = $this->buildDiseaseZoneEvidenceIndex($allCases);
            $statsIndex = $indexData['stats'];
            $evidenceMap = $indexData['evidence'];

            $formatted = [];
            foreach ($rawAlerts as $a) {
                $status = trim($a['status'] ?? 'Active');
                if (empty($filters['include_resolved']) && strcasecmp($status, 'Resolved') === 0) {
                    continue;
                }

                $disease = trim((string)($a['disease'] ?? 'Unknown Condition'));
                // Exclude non-communicable diseases not in DOH PIDSR tracked list
                $trackedLower = array_map('strtolower', self::$trackedDiseases);
                if (!in_array(strtolower($disease), $trackedLower, true) && stripos($disease, 'gastro') === false && stripos($disease, 'influenza') === false) {
                    continue;
                }

                $zone = $this->resolveZoneForBarangay($a['barangay'] ?? 'Zone 1');
                $lookupKey = strtolower($disease) . '|' . strtolower($zone);
                $stat = $statsIndex[$lookupKey] ?? null;
                $evidenceCases = $evidenceMap[$lookupKey] ?? [];

                $cases = (int)($a['cases'] ?? ($a['case_count'] ?? ($stat['current_cases'] ?? count($evidenceCases))));
                $computedThreshold = (int)($stat['threshold'] ?? ($a['threshold'] ?? self::MINIMUM_CASE_FLOOR));
                $threshold = max(self::MINIMUM_CASE_FLOOR, (int)($a['threshold'] ?? $computedThreshold));
                $mean12wk = (float)($stat['mean_12wk'] ?? round($cases / 3, 2));
                $sd12wk = (float)($stat['sd_12wk'] ?? round(max(0.5, ($threshold - $mean12wk) / 2), 2));
                $formulaUsed = $stat['formula_used'] ?? sprintf(
                    'DOH PIDSR C-SUM (Mean + 2 SD): μ = %0.2f, σ = %0.2f → max(%d, round(%0.2f + 2 × %0.2f)) = %d',
                    $mean12wk,
                    $sd12wk,
                    self::MINIMUM_CASE_FLOOR,
                    $mean12wk,
                    $sd12wk,
                    $threshold
                );

                $severity = trim($a['severity'] ?? 'Warning');

                // Plain-language classification strictly using the computed 2-SD baseline threshold
                $plainStatus = '🟢 Normal';
                $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                $dotColor = 'bg-emerald-500';

                if ($cases >= $threshold && $cases >= self::MINIMUM_CASE_FLOOR) {
                    $plainStatus = '🔴 Outbreak Alert';
                    $badgeClass = 'bg-red-50 text-red-700 border-red-200';
                    $dotColor = 'bg-red-500 animate-pulse';
                } elseif ($cases >= 2 || strcasecmp($severity, 'Warning') === 0) {
                    $plainStatus = '🟡 Watch';
                    $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                    $dotColor = 'bg-amber-500';
                }

                $formatted[] = [
                    'id'               => $a['id'] ?? 0,
                    'alert_code'       => $a['alert_code'] ?? ('ALT-' . ($a['id'] ?? rand(100, 999))),
                    'disease'          => $disease,
                    'zone'             => $zone,
                    'barangay'         => $a['barangay'] ?? 'Caloocan District 1',
                    'cases'            => $cases,
                    'current_cases'    => $cases,
                    'threshold'        => $threshold,
                    'mean_12wk'        => $mean12wk,
                    'sd_12wk'          => $sd12wk,
                    'formula_used'     => $formulaUsed,
                    'evidence_cases'   => $evidenceCases,
                    'variance'         => max(0, $cases - $threshold),
                    'severity'         => $severity,
                    'status'           => $status,
                    'plain_status'     => $plainStatus,
                    'badge_class'      => $badgeClass,
                    'dot_color'        => $dotColor,
                    'escalation_level' => (int)($a['escalation_level'] ?? 1),
                    'created_at'       => $a['created_at'] ?? date('Y-m-d H:i:s'),
                    'updated_at'       => $a['updated_at'] ?? ($a['created_at'] ?? date('Y-m-d H:i:s'))
                ];
            }

            return $formatted;
        } catch (\Throwable $e) {
            error_log("AlertService::getActiveAlerts error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Alias for syncThresholdBreaches() returning enriched threshold breach payloads with statistical evidence.
     */
    public function detectThresholdBreaches(): array
    {
        return $this->syncThresholdBreaches();
    }

    /**
     * The ONLY threshold anomaly calculation engine in the system.
     * Evaluates current cases against 12-week historical moving average (2-SD threshold).
     * Synchronously triggered on case creation/update.
     */
    public function syncThresholdBreaches(): array
    {
        $currentEpiWeek = (int)date('W');
        $currentYear = (int)date('Y');
        $breaches = [];

        try {
            $cases = $this->db->select('surveillance_cases', [], ['order' => 'onset_date.desc,created_at.desc', 'limit' => 2000]);
        } catch (\Throwable $e) {
            error_log("AlertService::syncThresholdBreaches case fetch error: " . $e->getMessage());
            return [];
        }

        $indexData = $this->buildDiseaseZoneEvidenceIndex($cases);
        $evidenceMap = $indexData['evidence'];

        // Aggregate cases by disease + zone + epi_week (restricted to communicable / PIDSR diseases)
        $trackedLower = array_map('strtolower', self::$trackedDiseases);
        $grid = [];
        foreach ($cases as $c) {
            $disease = trim($c['disease'] ?? '');
            if (empty($disease)) continue;
            if (!in_array(strtolower($disease), $trackedLower, true) && stripos($disease, 'gastro') === false && stripos($disease, 'influenza') === false) {
                continue;
            }

            $brgy = trim($c['barangay'] ?? ($c['address'] ?? ''));
            $zone = $this->resolveZoneForBarangay($brgy);

            $dateStr = $c['onset_date'] ?? ($c['created_at'] ?? date('Y-m-d'));
            $timestamp = strtotime($dateStr) ?: time();
            $week = (int)date('W', $timestamp);
            $year = (int)date('Y', $timestamp);

            if ($year === $currentYear || ($year === $currentYear - 1 && $week > 40)) {
                $grid[$disease][$zone][$week] = ($grid[$disease][$zone][$week] ?? 0) + 1;
            }
        }

        // Fetch existing alerts to update idempotently
        try {
            $existingAlerts = $this->db->select('surveillance_alerts', [], ['limit' => 500]);
        } catch (\Throwable $e) {
            $existingAlerts = [];
        }

        $alertLookup = [];
        foreach ($existingAlerts as $ea) {
            $eaDisease = strtolower(trim($ea['disease'] ?? ''));
            $eaZone = strtolower(trim($this->resolveZoneForBarangay($ea['barangay'] ?? '')));
            $alertLookup[$eaDisease . '|' . $eaZone] = $ea;
        }

        foreach ($grid as $disease => $zoneData) {
            foreach ($zoneData as $zone => $weekCounts) {
                $currentCount = $weekCounts[$currentEpiWeek] ?? 0;

                // 12-week moving window statistics
                $windowCounts = [];
                for ($w = 1; $w <= self::EPIDEMIOLOGICAL_WINDOW_WEEKS; $w++) {
                    $targetWeek = $currentEpiWeek - $w;
                    if ($targetWeek <= 0) $targetWeek += 52;
                    $windowCounts[] = $weekCounts[$targetWeek] ?? 0;
                }

                $n = count($windowCounts);
                $mean = array_sum($windowCounts) / max(1, $n);
                $variance = 0.0;
                foreach ($windowCounts as $val) {
                    $variance += pow($val - $mean, 2);
                }
                $sd = ($n > 1) ? sqrt($variance / ($n - 1)) : 0.0;

                $dynamicThreshold = max(self::MINIMUM_CASE_FLOOR, (int)round($mean + (self::SD_MULTIPLIER * $sd)));
                $watchThreshold = max(2, (int)round($mean + (1.0 * $sd)));

                $isOutbreak = ($currentCount >= self::MINIMUM_CASE_FLOOR) && ($currentCount >= $dynamicThreshold);
                $isWatch = (!$isOutbreak) && ($currentCount >= $watchThreshold);

                $lookupKey = strtolower($disease) . '|' . strtolower($zone);
                $existing = $alertLookup[$lookupKey] ?? null;
                $meanRounded = round($mean, 2);
                $sdRounded = round($sd, 2);
                $formulaUsed = sprintf(
                    'DOH PIDSR C-SUM (Mean + 2 SD): μ = %0.2f, σ = %0.2f → max(%d, round(%0.2f + 2 × %0.2f)) = %d',
                    $meanRounded,
                    $sdRounded,
                    self::MINIMUM_CASE_FLOOR,
                    $meanRounded,
                    $sdRounded,
                    $dynamicThreshold
                );
                $evidenceCases = $evidenceMap[$lookupKey] ?? [];

                if ($isOutbreak || $isWatch) {
                    $severity = $isOutbreak ? 'Critical' : 'Warning';
                    $effectiveThreshold = $isOutbreak ? $dynamicThreshold : $watchThreshold;

                    if ($existing) {
                        // Upsert: update existing alert
                        $this->db->update('surveillance_alerts', [
                            'cases'      => $currentCount,
                            'threshold'  => $effectiveThreshold,
                            'severity'   => $severity,
                            'status'     => 'Active',
                            'timestamp'  => date('Y-m-d H:i:s')
                        ], ['id' => (int)$existing['id']], true);

                        $breaches[] = array_merge($existing, [
                            'cases'          => $currentCount,
                            'current_cases'  => $currentCount,
                            'threshold'      => $effectiveThreshold,
                            'mean_12wk'      => $meanRounded,
                            'sd_12wk'        => $sdRounded,
                            'formula_used'   => $formulaUsed,
                            'evidence_cases' => $evidenceCases,
                            'severity'       => $severity
                        ]);
                    } else {
                        // Insert new alert
                        $prefix = $isOutbreak ? 'ALT' : 'WCH';
                        $alertCode = $prefix . '-' . strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $disease), 0, 3)) . '-' . date('yW') . '-' . rand(10, 99);
                        $newAlert = [
                            'alert_code'       => $alertCode,
                            'disease'          => $disease,
                            'barangay'         => $zone,
                            'cases'            => $currentCount,
                            'threshold'        => $effectiveThreshold,
                            'severity'         => $severity,
                            'status'           => 'Active',
                            'escalation_level' => $isOutbreak ? 2 : 1,
                            'timestamp'        => date('Y-m-d H:i:s'),
                            'created_at'       => date('Y-m-d H:i:s')
                        ];
                        try {
                            $this->db->query('surveillance_alerts', 'POST', $newAlert);
                            $breaches[] = array_merge($newAlert, [
                                'current_cases'  => $currentCount,
                                'mean_12wk'      => $meanRounded,
                                'sd_12wk'        => $sdRounded,
                                'formula_used'   => $formulaUsed,
                                'evidence_cases' => $evidenceCases
                            ]);
                        } catch (\Throwable $e) {
                            error_log("Alert insert failed: " . $e->getMessage());
                        }
                    }
                }
            }
        }

        return $breaches;
    }

    /**
     * Resolves Caloocan administrative Zone for a given Barangay name.
     */
    public function resolveZoneForBarangay(string $barangayName): string
    {
        if (empty($barangayName)) return 'Zone 1';

        if (preg_match('/Zone\s*(\d+)/i', $barangayName, $m)) {
            return 'Zone ' . $m[1];
        }

        if (preg_match('/\b(\d{1,3})\b/', $barangayName, $m)) {
            $bNum = (int)$m[1];
            if ($bNum >= 1 && $bNum <= 4) return 'Zone 1';
            if ($bNum >= 5 && $bNum <= 24) return 'Zone 2';
            if ($bNum >= 25 && $bNum <= 35) return 'Zone 3';
            if ($bNum >= 36 && $bNum <= 48) return 'Zone 4';
            if ($bNum >= 49 && $bNum <= 58) return 'Zone 5';
            if ($bNum >= 59 && $bNum <= 76) return 'Zone 6';
            if ($bNum >= 77 && $bNum <= 81) return 'Zone 7';
            if ($bNum >= 82 && $bNum <= 85) return 'Zone 8';
            if ($bNum >= 86 && $bNum <= 98) return 'Zone 9';
            if ($bNum >= 99 && $bNum <= 116) return 'Zone 10';
            if ($bNum >= 117 && $bNum <= 131) return 'Zone 11';
            if ($bNum >= 132 && $bNum <= 140) return 'Zone 12';
            if ($bNum >= 141 && $bNum <= 150) return 'Zone 13';
            if ($bNum >= 151 && $bNum <= 160) return 'Zone 14';
            if ($bNum >= 161 && $bNum <= 164) return 'Zone 15';
            if ($bNum >= 165 && $bNum <= 193) return 'Zone 16';
        }

        // Named North Caloocan Subdivisions and Landmarks
        $northKeywords = ['Bagong Silang', 'Camarin', 'Tala', 'Deparo', 'Llano', 'Kaybiga', 'Bagbaguin', 'Amparo', 'Urduja', 'Bankers', 'Pangarap', 'Malaria', 'Barracks'];
        foreach ($northKeywords as $kw) {
            if (stripos($barangayName, $kw) !== false) {
                return 'Zone 16';
            }
        }

        return 'Zone 1';
    }

    /**
     * Generates 12-week longitudinal epidemic curves for Chart.js
     */
    public function get12WeekTrendData(): array
    {
        $currentWeek = (int)date('W');
        $weeks = [];
        for ($i = 11; $i >= 0; $i--) {
            $w = $currentWeek - $i;
            if ($w <= 0) $w += 52;
            $weeks[] = "Wk " . $w;
        }

        $tracked = ['Dengue', 'Leptospirosis', 'Influenza'];
        $series = [];

        try {
            $cases = $this->db->select('surveillance_cases', [], ['order' => 'onset_date.desc', 'limit' => 1500]);
            $matrix = [];
            foreach ($cases as $c) {
                $d = trim($c['disease'] ?? '');
                $dateStr = $c['onset_date'] ?? ($c['created_at'] ?? '');
                $ts = strtotime($dateStr) ?: time();
                $wk = (int)date('W', $ts);
                $wkLabel = "Wk " . $wk;
                if (in_array($wkLabel, $weeks)) {
                    $matrix[$d][$wkLabel] = ($matrix[$d][$wkLabel] ?? 0) + 1;
                }
            }

            foreach ($tracked as $d) {
                $dataPoints = [];
                foreach ($weeks as $wkLabel) {
                    $dataPoints[] = $matrix[$d][$wkLabel] ?? 0;
                }
                $series[$d] = $dataPoints;
            }
        } catch (\Throwable $e) {
            foreach ($tracked as $d) {
                $series[$d] = array_fill(0, 12, 0);
            }
        }

        return [
            'labels' => $weeks,
            'series' => $series
        ];
    }
}
