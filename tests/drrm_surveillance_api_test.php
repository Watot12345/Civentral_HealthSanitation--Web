<?php
// tests/drrm_surveillance_api_test.php
// TDD Suite for RA 10173-compliant DRRM Health Surveillance API:
// 1. DrrmSurveillanceFeedService aggregates barangay/disease counts & alerts accurately
// 2. Strict RA 10173 PII stripping: zero patient_name, contact_number, address, email, or citizen_user_id in output
// 3. Optional barangay & disease filters work cleanly
// 4. verifyApiKey() enforces timing-safe X-API-Key auth (401) and fails closed in production if unset (503)
// 5. api/v1/surveillance_drrm.php enforces GET-only (405), rate limiting, and API key guard

declare(strict_types=1);

$passed = 0;
$failed = [];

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
$serviceFile = $rootDir . '/app/services/DrrmSurveillanceFeedService.php';
$endpointFile = $rootDir . '/api/v1/surveillance_drrm.php';

assert_true(
    'app/services/DrrmSurveillanceFeedService.php exists',
    file_exists($serviceFile),
    'Missing app/services/DrrmSurveillanceFeedService.php'
);

assert_true(
    'api/v1/surveillance_drrm.php exists',
    file_exists($endpointFile),
    'Missing api/v1/surveillance_drrm.php'
);

if (file_exists($serviceFile)) {
    require_once $serviceFile;

    $rawCasesWithPii = [
        [
            'id' => 'sc_1',
            'case_code' => 'CASE-001',
            'disease' => 'Leptospirosis',
            'patient_name' => 'Juan Dela Cruz',
            'contact_number' => '09171234567',
            'address' => '123 Secret Street, Lot 9',
            'email' => 'juan.secret@example.com',
            'citizen_user_id' => 888,
            'barangay' => 'Barangay 176',
            'severity' => 'Critical',
            'status' => 'Confirmed',
            'case_date' => '2026-12-15',
        ],
        [
            'id' => 'sc_2',
            'case_code' => 'CASE-002',
            'disease' => 'Dengue',
            'patient_name' => 'Maria Clara',
            'contact_number' => '09189998888',
            'address' => '456 Private Ave',
            'barangay' => 'Barangay 176',
            'severity' => 'Moderate',
            'status' => 'Suspected',
            'case_date' => '2026-12-16',
        ],
        [
            'id' => 'sc_3',
            'case_code' => 'CASE-003',
            'disease' => 'Hypertension',
            'patient_name' => 'Pedro Penduko',
            'contact_number' => '09205554444',
            'address' => '789 Hidden Rd',
            'barangay' => 'Barangay 171',
            'severity' => 'Mild',
            'status' => 'Confirmed',
            'case_date' => '2026-12-16',
        ],
    ];

    $rawAlerts = [
        [
            'zone' => 'Barangay 176',
            'disease' => 'Leptospirosis',
            'plain_status' => 'Outbreak Alert',
            'severity' => 'Critical',
            'case_count' => 5,
            'patient_name' => 'Should Never Leak',
        ],
    ];

    $feed = DrrmSurveillanceFeedService::buildAnonymizedFeed($rawCasesWithPii, $rawAlerts);
    $serialized = json_encode($feed) ?: '';

    // 1. Strict RA 10173 PII zero-leakage check
    $piiNeedles = [
        'Juan Dela Cruz',
        'Maria Clara',
        'Pedro Penduko',
        '09171234567',
        '09189998888',
        '123 Secret Street',
        '456 Private Ave',
        'juan.secret@example.com',
        'Should Never Leak',
        'patient_name',
        'contact_number',
        'citizen_user_id',
    ];
    $leaked = [];
    foreach ($piiNeedles as $needle) {
        if (str_contains($serialized, $needle)) {
            $leaked[] = $needle;
        }
    }
    assert_true(
        'Anonymized DRRM feed contains ZERO patient PII (RA 10173 compliant)',
        empty($leaked),
        'Leaked PII tokens: ' . implode(', ', $leaked)
    );

    // 2. Accurate aggregation
    assert_true(
        'Feed summary computes total_cases=3, affected_barangays=2, disaster_relevant_cases=2, active_outbreaks=1',
        ($feed['summary']['total_cases'] ?? 0) === 3
            && ($feed['summary']['affected_barangays'] ?? 0) === 2
            && ($feed['summary']['disaster_relevant_cases'] ?? 0) === 2
            && ($feed['summary']['active_outbreaks'] ?? 0) === 1,
        'Got summary: ' . json_encode($feed['summary'] ?? null)
    );
    assert_true(
        'Barangay risk matrix ranks Barangay 176 first with 2 cases',
        ($feed['barangay_risk_matrix'][0]['barangay'] ?? '') === 'Barangay 176'
            && ($feed['barangay_risk_matrix'][0]['total_cases'] ?? 0) === 2,
        'Got matrix[0]: ' . json_encode($feed['barangay_risk_matrix'][0] ?? null)
    );

    // 3. Filtering by disease and barangay
    $filtered = DrrmSurveillanceFeedService::buildAnonymizedFeed($rawCasesWithPii, $rawAlerts, [
        'barangay' => '176',
        'disease' => 'Leptospirosis',
    ]);
    assert_true(
        'Filters narrow feed cleanly to matching barangay & disease',
        ($filtered['summary']['total_cases'] ?? 0) === 1
            && ($filtered['barangay_risk_matrix'][0]['barangay'] ?? '') === 'Barangay 176',
        'Got filtered summary: ' . json_encode($filtered['summary'] ?? null)
    );

    // 4. API Key verification
    $unsetProd = DrrmSurveillanceFeedService::verifyApiKey('any-key', '', 'production');
    assert_true(
        'verifyApiKey() fails closed with 503 in production when DRRM_API_KEY is unset',
        ($unsetProd['ok'] ?? true) === false && ($unsetProd['http_code'] ?? 0) === 503,
        'Got: ' . json_encode($unsetProd)
    );

    $wrongKey = DrrmSurveillanceFeedService::verifyApiKey('wrong-key', 'secret-drrm-key-123', 'production');
    assert_true(
        'verifyApiKey() rejects invalid key with 401',
        ($wrongKey['ok'] ?? true) === false && ($wrongKey['http_code'] ?? 0) === 401,
        'Got: ' . json_encode($wrongKey)
    );

    $validKey = DrrmSurveillanceFeedService::verifyApiKey('secret-drrm-key-123', 'secret-drrm-key-123', 'production');
    assert_true(
        'verifyApiKey() accepts exact matching key with 200',
        ($validKey['ok'] ?? false) === true && ($validKey['http_code'] ?? 0) === 200,
        'Got: ' . json_encode($validKey)
    );
}

if (file_exists($endpointFile)) {
    $epSrc = file_get_contents($endpointFile) ?: '';
    assert_true(
        'api/v1/surveillance_drrm.php enforces GET-only (405), X-API-Key auth, and RateLimiterService',
        str_contains($epSrc, 'http_response_code(405)')
            && str_contains($epSrc, 'DRRM_API_KEY')
            && str_contains($epSrc, 'RateLimiterService'),
        'Missing GET-only, DRRM_API_KEY, or RateLimiterService in api/v1/surveillance_drrm.php'
    );
}

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All DRRM Surveillance API tests passed.\n";
