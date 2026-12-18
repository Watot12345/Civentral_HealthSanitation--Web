<?php
// app/services/DrrmSurveillanceFeedService.php
// Builds strictly anonymized, barangay-level epidemiological summaries for the
// City Disaster Risk Reduction & Management Office (CDRRMO / DRRM) API.
// Compliant with Republic Act No. 10173 (Philippine Data Privacy Act of 2012):
// Zero patient names, contact numbers, emails, street addresses, or IDs are ever emitted.

declare(strict_types=1);

class DrrmSurveillanceFeedService
{
    /** Diseases directly relevant to flood, evacuation, and disaster response. */
    private const DISASTER_DISEASE_KEYWORDS = [
        'dengue',
        'leptospirosis',
        'cholera',
        'diarrhea',
        'watery',
        'gastroenteritis',
        'measles',
        'typhoid',
        'hepatitis',
        'influenza',
        'respiratory',
        'pneumonia',
        'covid',
        'rabies',
        'tetanus',
    ];

    /**
     * Timing-safe API key verification for external DRRM integration.
     * Fails closed in production (503) if DRRM_API_KEY is not configured.
     *
     * @return array{ok: bool, http_code: int, message: string}
     */
    public static function verifyApiKey(string $providedKey, string $configuredKey, string $appEnv = 'production'): array
    {
        $configured = trim($configuredKey);
        $provided = trim($providedKey);
        $env = strtolower(trim($appEnv));

        if ($configured === '') {
            if ($env === 'production') {
                return [
                    'ok' => false,
                    'http_code' => 503,
                    'message' => 'DRRM API key is not configured on the server.',
                ];
            }
            // In non-production dev mode, still require a non-empty key if provided check is desired,
            // or allow local testing only when explicitly in development.
            return [
                'ok' => true,
                'http_code' => 200,
                'message' => 'Development mode access granted.',
            ];
        }

        if ($provided === '' || !hash_equals($configured, $provided)) {
            return [
                'ok' => false,
                'http_code' => 401,
                'message' => 'Unauthorized: Missing or invalid X-API-Key.',
            ];
        }

        return [
            'ok' => true,
            'http_code' => 200,
            'message' => 'Authorized.',
        ];
    }

    /**
     * Transform raw surveillance cases and alerts into a strictly anonymized
     * barangay-level DRRM epidemiological feed (zero PII).
     *
     * @param array<int, array<string, mixed>> $cases
     * @param array<int, array<string, mixed>> $alerts
     * @param array<string, string>            $filters Optional ['barangay', 'disease', 'from', 'to']
     * @return array<string, mixed>
     */
    public static function buildAnonymizedFeed(array $cases, array $alerts = [], array $filters = []): array
    {
        $filterBarangay = strtolower(trim((string)($filters['barangay'] ?? '')));
        $filterDisease = strtolower(trim((string)($filters['disease'] ?? '')));
        $filterFrom = trim((string)($filters['from'] ?? ''));
        $filterTo = trim((string)($filters['to'] ?? ''));

        $barangayMap = [];
        $diseaseTotals = [];
        $totalCases = 0;
        $disasterRelevantCases = 0;

        foreach ($cases as $c) {
            if (!is_array($c)) {
                continue;
            }
            $barangay = trim((string)($c['barangay'] ?? 'Unspecified'));
            if ($barangay === '') {
                $barangay = 'Unspecified';
            }
            $disease = ucwords(strtolower(trim((string)($c['disease'] ?? 'Unspecified'))));
            if ($disease === '') {
                $disease = 'Unspecified';
            }
            $severity = ucfirst(strtolower(trim((string)($c['severity'] ?? 'Moderate'))));
            $caseDate = substr(trim((string)($c['case_date'] ?? $c['onset_date'] ?? '')), 0, 10);

            if ($filterBarangay !== '' && !str_contains(strtolower($barangay), $filterBarangay)) {
                continue;
            }
            if ($filterDisease !== '' && !str_contains(strtolower($disease), $filterDisease)) {
                continue;
            }
            if ($filterFrom !== '' && $caseDate !== '' && $caseDate < $filterFrom) {
                continue;
            }
            if ($filterTo !== '' && $caseDate !== '' && $caseDate > $filterTo) {
                continue;
            }

            $totalCases++;
            $diseaseTotals[$disease] = ($diseaseTotals[$disease] ?? 0) + 1;

            if (self::isDisasterRelevantDisease($disease)) {
                $disasterRelevantCases++;
            }

            if (!isset($barangayMap[$barangay])) {
                $barangayMap[$barangay] = [
                    'barangay' => $barangay,
                    'total_cases' => 0,
                    'disaster_relevant_cases' => 0,
                    'diseases' => [],
                    'severity_counts' => [
                        'Critical' => 0,
                        'Severe' => 0,
                        'Moderate' => 0,
                        'Mild' => 0,
                    ],
                    'latest_onset_date' => $caseDate !== '' ? $caseDate : null,
                ];
            }

            $barangayMap[$barangay]['total_cases']++;
            if (self::isDisasterRelevantDisease($disease)) {
                $barangayMap[$barangay]['disaster_relevant_cases']++;
            }
            $barangayMap[$barangay]['diseases'][$disease] = ($barangayMap[$barangay]['diseases'][$disease] ?? 0) + 1;

            if (isset($barangayMap[$barangay]['severity_counts'][$severity])) {
                $barangayMap[$barangay]['severity_counts'][$severity]++;
            } else {
                $barangayMap[$barangay]['severity_counts']['Moderate']++;
            }

            if (
                $caseDate !== ''
                && ($barangayMap[$barangay]['latest_onset_date'] === null || $caseDate > $barangayMap[$barangay]['latest_onset_date'])
            ) {
                $barangayMap[$barangay]['latest_onset_date'] = $caseDate;
            }
        }

        // Anonymize alerts (strip every non-whitelisted field)
        $cleanAlerts = [];
        $activeOutbreaks = 0;
        $activeWatches = 0;
        $alertZones = [];

        foreach ($alerts as $a) {
            if (!is_array($a)) {
                continue;
            }
            $zone = trim((string)($a['zone'] ?? $a['barangay'] ?? 'Unspecified'));
            $disease = ucwords(strtolower(trim((string)($a['disease'] ?? 'Unspecified'))));
            $plainStatus = trim((string)($a['plain_status'] ?? $a['status'] ?? 'Watch'));
            $severity = ucfirst(strtolower(trim((string)($a['severity'] ?? 'Moderate'))));
            $count = (int)($a['case_count'] ?? $a['cases'] ?? 0);

            if ($filterBarangay !== '' && !str_contains(strtolower($zone), $filterBarangay)) {
                continue;
            }
            if ($filterDisease !== '' && !str_contains(strtolower($disease), $filterDisease)) {
                continue;
            }

            $isOutbreak = stripos($plainStatus, 'outbreak') !== false || strtolower($severity) === 'critical';
            $isWatch = !$isOutbreak && stripos($plainStatus, 'watch') !== false;

            if ($isOutbreak) {
                $activeOutbreaks++;
                $alertZones[$zone] = 'Critical';
            } elseif ($isWatch) {
                $activeWatches++;
                if (!isset($alertZones[$zone])) {
                    $alertZones[$zone] = 'High';
                }
            }

            $cleanAlerts[] = [
                'barangay' => $zone,
                'disease' => $disease,
                'alert_status' => $isOutbreak ? 'Outbreak Alert' : ($isWatch ? 'Watch' : 'Normal'),
                'severity' => $severity,
                'case_count' => $count,
            ];
        }

        // Compute risk level per barangay and sort highest-risk / highest-volume first
        $matrix = array_values($barangayMap);
        foreach ($matrix as &$entry) {
            $bName = $entry['barangay'];
            $crit = (int)$entry['severity_counts']['Critical'];
            $tot = (int)$entry['total_cases'];
            if (($alertZones[$bName] ?? '') === 'Critical' || $crit > 0 || $tot >= 10) {
                $entry['risk_level'] = 'Critical';
            } elseif (($alertZones[$bName] ?? '') === 'High' || $tot >= 5) {
                $entry['risk_level'] = 'High';
            } elseif ($tot >= 2) {
                $entry['risk_level'] = 'Moderate';
            } else {
                $entry['risk_level'] = 'Low';
            }
            arsort($entry['diseases']);
        }
        unset($entry);

        usort($matrix, static function (array $a, array $b): int {
            return $b['total_cases'] <=> $a['total_cases'];
        });

        arsort($diseaseTotals);

        return [
            'status' => 'success',
            'source_department' => 'City Health Department - Health Surveillance',
            'privacy_compliance' => 'RA 10173 - Anonymized Barangay-Level Aggregates Only (Zero PII)',
            'generated_at' => date('c'),
            'filters' => [
                'barangay' => $filterBarangay !== '' ? $filterBarangay : null,
                'disease' => $filterDisease !== '' ? $filterDisease : null,
                'from' => $filterFrom !== '' ? $filterFrom : null,
                'to' => $filterTo !== '' ? $filterTo : null,
            ],
            'summary' => [
                'total_cases' => $totalCases,
                'affected_barangays' => count($matrix),
                'disaster_relevant_cases' => $disasterRelevantCases,
                'active_outbreaks' => $activeOutbreaks,
                'active_watches' => $activeWatches,
                'top_diseases' => array_slice($diseaseTotals, 0, 10, true),
            ],
            'active_alerts' => $cleanAlerts,
            'barangay_risk_matrix' => $matrix,
        ];
    }

    private static function isDisasterRelevantDisease(string $disease): bool
    {
        $lower = strtolower($disease);
        foreach (self::DISASTER_DISEASE_KEYWORDS as $kw) {
            if (str_contains($lower, $kw)) {
                return true;
            }
        }
        return false;
    }
}
