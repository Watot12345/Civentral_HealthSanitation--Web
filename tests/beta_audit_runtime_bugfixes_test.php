<?php
// tests/beta_audit_runtime_bugfixes_test.php
// TDD Suite for the 5 runtime bugs uncovered during live user beta testing:
// 1. patients.php: Undefined array key "number" (should use barangay_no)
// 2. prescriptions.php: Supabase 400 on consultations.consultation_date (should order by date.desc)
// 3. Employee::findMultiple(): Supabase 400 column employees.0 (should use ['id' => "in.(...)"])
// 4. service_requests.php: headers already sent on GET redirect (redirect before header.php)
// 5. user_management.php: Undefined variable $isDeptHead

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

// 1. patients.php barangay key
$patientsSrc = file_get_contents($rootDir . '/modules/healthservices/patients.php');
assert_true(
    'patients.php does not access undefined $bItem["number"] key',
    !str_contains($patientsSrc, "\$bItem['number']"),
    'Found $bItem[\'number\'] which triggers 1000+ PHP warnings; should use barangay_no'
);
assert_true(
    'patients.php uses $bItem["barangay_no"] for barangay option values',
    str_contains($patientsSrc, "\$bItem['barangay_no']"),
    'Expected $bItem[\'barangay_no\'] in patients.php'
);

// 2. prescriptions.php consultations order column
$rxSrc = file_get_contents($rootDir . '/modules/healthservices/prescriptions.php');
assert_true(
    'prescriptions.php does not order consultations by non-existent consultation_date column',
    !str_contains($rxSrc, "'consultation_date.desc'"),
    'Found consultation_date.desc which fails with Supabase 400 column does not exist'
);
assert_true(
    'prescriptions.php orders consultations by date.desc',
    str_contains($rxSrc, "'date.desc"),
    'Expected date.desc ordering in prescriptions.php'
);

// 3. Employee::findMultiple() associative filter syntax
$empSrc = file_get_contents($rootDir . '/app/Models/Employee.php');
assert_true(
    'Employee::findMultiple() uses associative ["id" => "in.(...)"] filter instead of numeric-indexed array',
    str_contains($empSrc, "['id' => \"in.({\$idList})\"]") && !str_contains($empSrc, '["id=in.({$idList})"]'),
    'Expected associative filter [\'id\' => "in.({$idList})"] in Employee::findMultiple()'
);
assert_true(
    'Employee::findMultiple() does not fall back to non-existent users table',
    !preg_match('/function\s+findMultiple[\s\S]*?->select\(\s*[\'"]users[\'"]/', $empSrc),
    'Found fallback to non-existent users table in Employee::findMultiple()'
);

// 4. service_requests.php GET redirect before header.php output
$srSrc = file_get_contents($rootDir . '/modules/services/service_requests.php');
$posRedirect = strpos($srSrc, "services_management.php?tab=requests");
$posHeader = strpos($srSrc, "require_once '../../includes/header.php'");
assert_true(
    'service_requests.php performs GET redirect before includes/header.php outputs HTML',
    $posRedirect !== false && $posHeader !== false && $posRedirect < $posHeader,
    'Expected GET redirect to run before header.php to avoid headers-already-sent warning'
);

// 5. user_management.php defines $isDeptHead before using it
$umSrc = file_get_contents($rootDir . '/management/user_management.php');
$posDef = strpos($umSrc, '$isDeptHead =');
$posUse = strpos($umSrc, '$isSystemAdmin || $isDeptHead');
assert_true(
    'user_management.php defines $isDeptHead before checking ($isSystemAdmin || $isDeptHead)',
    $posDef !== false && $posUse !== false && $posDef < $posUse,
    'Expected $isDeptHead to be initialized before line 458'
);

// 6. pages/dashboard.php initializes $allDashboardLogs = [] before if ($canViewActivityFeed)
$dashSrc = file_get_contents($rootDir . '/pages/dashboard.php');
$posDashInit = strpos($dashSrc, '$allDashboardLogs = [];');
$posDashIf = strpos($dashSrc, 'if ($canViewActivityFeed)');
assert_true(
    'pages/dashboard.php initializes $allDashboardLogs = [] before if ($canViewActivityFeed) so Tier 3/4 users do not crash',
    $posDashInit !== false && $posDashIf !== false && $posDashInit < $posDashIf,
    'Expected $allDashboardLogs = [] before if ($canViewActivityFeed) to prevent Fatal TypeError on count(null)'
);

// 7. modules/healthservices/referrals.php does not order consultations by non-existent consultation_date
$refSrc = file_get_contents($rootDir . '/modules/healthservices/referrals.php');
assert_true(
    'referrals.php does not order consultations by non-existent consultation_date column',
    !str_contains($refSrc, "'consultation_date.desc'"),
    'Found consultation_date.desc in referrals.php which fails with Supabase 400'
);

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All Beta Audit runtime bugfix tests passed.\n";
