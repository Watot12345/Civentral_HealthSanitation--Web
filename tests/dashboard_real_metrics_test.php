<?php
// tests/dashboard_real_metrics_test.php
// TDD Suite: Verifies dashboard.php has zero hardcoded metrics and DashboardService
// computes truthful permit, inspection, wastewater, and surveillance panel metrics
// (including clean empty-DB behavior).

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

function assert_same(string $name, mixed $expected, mixed $actual): void
{
    assert_true(
        $name,
        $expected === $actual,
        'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
    );
}

$rootDir = realpath(__DIR__ . '/..');
$dashboardSrc = file_get_contents($rootDir . '/pages/dashboard.php');
$serviceSrc   = file_get_contents($rootDir . '/app/services/DashboardService.php');

// 1. Static assertions: no hardcoded numbers in pages/dashboard.php
$forbiddenLiterals = [
    '156 active',
    '3 pending approval',
    'Avg. processing: 3.2 days',
    '89 completed',
    '12 scheduled today',
    '2 follow-ups pending',
    '87 passing',
    '23 requests',
    '1,284 registered tanks',
    '5 Pending',
    '+4.1% this month',
    '92% Compliant',
    '88% last month',
    '3 Active Clusters',
    '28 Cases',
    'Brgy. San Jose',
    'Brgy. Poblacion',
    'Brgy. Santa Cruz',
    '5 Critical • 42 Routine',
    '47 Active',
    '8 Field Epidemiologists deployed',
    '3 Labs Active • 89 Pending',
    '85% Capacity',
    'Avg. turnaround: 48 hours',
    '94% Contact Rate • 12 Tracers',
    '412 Traced',
    '388 reached',
    '24 unreachable',
    'Uptime: 199d 02h 14m',
    "'total_records' => 540",
    "'total_formatted' => '1.2 MB'",
    "'total_files' => 12",
    "?? '79.8 KB'",
    "?? 530",
];

$foundHardcoded = [];
foreach ($forbiddenLiterals as $needle) {
    if (str_contains($dashboardSrc, $needle)) {
        $foundHardcoded[] = $needle;
    }
}
assert_true(
    'pages/dashboard.php contains no hardcoded sanitation, surveillance, or system-health numbers',
    empty($foundHardcoded),
    'Found hardcoded literals: ' . implode(', ', $foundHardcoded)
);

// 2. DashboardService must not fall back to permits when septic_tanks is empty
assert_true(
    'DashboardService does not fall back to permits for wastewater records',
    !str_contains($serviceSrc, "!empty(\$septicTanks) ? \$septicTanks : (\$batch['permits'] ?? [])"),
    'Found permits fallback for $wastewater in DashboardService.php'
);

// 3. Unit tests for DashboardService pure metric computation helpers
require_once $rootDir . '/app/services/DashboardService.php';

assert_true(
    'DashboardService defines computeSanitationPanelMetrics()',
    method_exists(\App\Services\DashboardService::class, 'computeSanitationPanelMetrics'),
    'Missing DashboardService::computeSanitationPanelMetrics()'
);

assert_true(
    'DashboardService defines computeSurveillancePanelMetrics()',
    method_exists(\App\Services\DashboardService::class, 'computeSurveillancePanelMetrics'),
    'Missing DashboardService::computeSurveillancePanelMetrics()'
);

if (method_exists(\App\Services\DashboardService::class, 'computeSanitationPanelMetrics')) {
    // 3a. Empty DB behavior
    $emptySan = \App\Services\DashboardService::computeSanitationPanelMetrics([], [], [], []);
    assert_same('Empty DB: active permits is 0', 0, $emptySan['active_permits']);
    assert_same('Empty DB: pending permits is 0', 0, $emptySan['pending_permits']);
    assert_same('Empty DB: permit approval pct is 0', 0, $emptySan['permit_approval_pct']);
    assert_same('Empty DB: avg processing days label is N/A', 'N/A', $emptySan['avg_processing_label']);
    assert_same('Empty DB: completed inspections is 0', 0, $emptySan['completed_inspections']);
    assert_same('Empty DB: scheduled today is 0', 0, $emptySan['scheduled_today']);
    assert_same('Empty DB: compliance rate pct is 0', 0, $emptySan['compliance_rate_pct']);
    assert_same('Empty DB: wastewater requests is 0', 0, $emptySan['wastewater_requests']);
    assert_same('Empty DB: registered tanks is 0', 0, $emptySan['registered_tanks']);

    // 3b. Real records behavior
    $today = date('Y-m-d');
    $thisMonth = date('Y-m-05');
    $lastMonth = date('Y-m-10', strtotime('first day of last month'));

    $samplePermits = [
        ['status' => 'approved', 'created_at' => $thisMonth . 'T08:00:00Z', 'approved_date' => date('Y-m-d', strtotime($thisMonth . ' +2 days'))],
        ['status' => 'active',   'created_at' => $thisMonth . 'T08:00:00Z', 'approved_date' => date('Y-m-d', strtotime($thisMonth . ' +4 days'))],
        ['status' => 'pending',  'created_at' => $thisMonth . 'T09:00:00Z', 'approved_date' => null],
        ['status' => 'under_review', 'created_at' => $thisMonth . 'T10:00:00Z', 'approved_date' => null],
    ];
    $sampleInspections = [
        ['status' => 'completed', 'overall_status' => 'passed',    'created_at' => $thisMonth . 'T10:00:00Z', 'scheduled_date' => $thisMonth],
        ['status' => 'completed', 'overall_status' => 'compliant', 'created_at' => $thisMonth . 'T11:00:00Z', 'scheduled_date' => $thisMonth],
        ['status' => 'completed', 'overall_status' => 'failed',    'created_at' => $lastMonth . 'T11:00:00Z', 'scheduled_date' => $lastMonth],
        ['status' => 'scheduled', 'overall_status' => 'pending',   'created_at' => $today . 'T07:00:00Z',     'scheduled_date' => $today],
    ];
    $sampleReqs = [
        ['status' => 'pending',   'created_at' => $thisMonth . 'T08:00:00Z'],
        ['status' => 'completed', 'created_at' => $thisMonth . 'T09:00:00Z'],
    ];
    $sampleTanks = [
        ['status' => 'good'],
        ['status' => 'critical'],
        ['status' => 'good'],
    ];

    $san = \App\Services\DashboardService::computeSanitationPanelMetrics(
        $samplePermits,
        $sampleInspections,
        $sampleReqs,
        $sampleTanks
    );

    assert_same('Real DB: active permits count is 2', 2, $san['active_permits']);
    assert_same('Real DB: pending permits count is 2 (pending + under_review)', 2, $san['pending_permits']);
    assert_same('Real DB: permit approval pct is 50', 50, $san['permit_approval_pct']);
    assert_same('Real DB: avg processing days is 3.0 days', '3.0 days', $san['avg_processing_label']);
    assert_same('Real DB: completed inspections is 3', 3, $san['completed_inspections']);
    assert_same('Real DB: scheduled today is 1', 1, $san['scheduled_today']);
    assert_same('Real DB: passing inspections is 2', 2, $san['passing_inspections']);
    assert_same('Real DB: follow-ups pending is 1', 1, $san['followups_pending']);
    assert_same('Real DB: compliance rate pct is 67', 67, $san['compliance_rate_pct']);
    assert_same('Real DB: wastewater requests is 2', 2, $san['wastewater_requests']);
    assert_same('Real DB: pending wastewater requests is 1', 1, $san['pending_wastewater_requests']);
    assert_same('Real DB: registered tanks is 3', 3, $san['registered_tanks']);
}

if (method_exists(\App\Services\DashboardService::class, 'computeSurveillancePanelMetrics')) {
    $emptySurv = \App\Services\DashboardService::computeSurveillancePanelMetrics([]);
    assert_same('Empty Surv: total cases is 0', 0, $emptySurv['total_cases']);
    assert_same('Empty Surv: critical cases is 0', 0, $emptySurv['critical_cases']);
    assert_same('Empty Surv: top barangays is empty', [], $emptySurv['top_barangays']);

    $sampleCases = [
        ['disease' => 'Dengue', 'barangay' => 'Barangay 12', 'status' => 'outbreak'],
        ['disease' => 'Dengue', 'barangay' => 'Barangay 12', 'status' => 'active'],
        ['disease' => 'Measles', 'barangay' => 'Barangay 5', 'status' => 'resolved'],
    ];
    $surv = \App\Services\DashboardService::computeSurveillancePanelMetrics($sampleCases);
    assert_same('Real Surv: total cases is 3', 3, $surv['total_cases']);
    assert_same('Real Surv: critical cases is 1', 1, $surv['critical_cases']);
    assert_same('Real Surv: resolved cases is 1', 1, $surv['resolved_cases']);
    assert_same('Real Surv: top barangay is Barangay 12', 'Barangay 12', $surv['top_barangays'][0]['barangay'] ?? '');
    assert_same('Real Surv: top barangay count is 2', 2, $surv['top_barangays'][0]['count'] ?? 0);
}

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All Dashboard Real Metrics tests passed.\n";
