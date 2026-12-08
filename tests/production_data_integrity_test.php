<?php
// tests/production_data_integrity_test.php
// TDD Suite enforcing Production Data Integrity:
// 1. prescriptions.php has no useSampleDrugs() mock fallback
// 2. api/drugs.php does not auto-seed hardcoded fake $defaultDrugs / LOT-2026- records
// 3. AiAnalyticsService.php has no hardcoded static delta strings (e.g. '↑ 1.8pts', '↓ 0.4pts')
// 4. dev_login.php blocks non-local production access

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

// 1. prescriptions.php: no useSampleDrugs() fallback
$rxSrc = file_get_contents($rootDir . '/modules/healthservices/prescriptions.php');
assert_true(
    'prescriptions.php does not contain useSampleDrugs() mock fallback',
    !str_contains($rxSrc, 'useSampleDrugs'),
    'Found hardcoded useSampleDrugs() fallback in prescriptions.php'
);

// 2. api/drugs.php: no hardcoded $defaultDrugs auto-seeding
$drugsSrc = file_get_contents($rootDir . '/api/drugs.php');
assert_true(
    'api/drugs.php does not auto-seed hardcoded $defaultDrugs',
    !str_contains($drugsSrc, '$defaultDrugs') && !str_contains($drugsSrc, 'LOT-2026-001'),
    'Found hardcoded $defaultDrugs / LOT-2026-001 seed records in api/drugs.php'
);

// 3. AiAnalyticsService.php: no hardcoded static delta strings
$aiSrc = file_get_contents($rootDir . '/app/services/AiAnalyticsService.php');
$staticDeltas = [
    "'↑ 1.8pts'",
    "'↓ 0.4pts'",
    "'↑ 2.1pts'",
    "'↑ 1.0pts'",
    "'↑ 0.8pts'",
    "'↑ 1.2pts vs last month'",
    "'↑ 1.8pts vs last month'",
    "'↓ 0.4pts vs last month'",
];
$foundStatic = [];
foreach ($staticDeltas as $needle) {
    if (str_contains($aiSrc, $needle)) {
        $foundStatic[] = $needle;
    }
}
assert_true(
    'AiAnalyticsService.php computes real data-driven deltas instead of hardcoded static delta strings',
    empty($foundStatic),
    'Found hardcoded deltas: ' . implode(', ', $foundStatic)
);
assert_true(
    'AiAnalyticsService.php defines computeRealPeriodDelta() helper',
    str_contains($aiSrc, 'function computeRealPeriodDelta('),
    'Expected computeRealPeriodDelta() helper in AiAnalyticsService.php'
);

// 4. dev_login.php: guarded against non-local production access
$devLoginSrc = file_get_contents($rootDir . '/dev_login.php');
assert_true(
    'dev_login.php restricts access to localhost or local/development APP_ENV',
    str_contains($devLoginSrc, '127.0.0.1') && str_contains($devLoginSrc, 'http_response_code(403)'),
    'Expected localhost/dev environment guard returning 403 in production in dev_login.php'
);

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All Production Data Integrity tests passed.\n";
