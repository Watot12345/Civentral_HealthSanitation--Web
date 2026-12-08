<?php
// tests/referral_id_handling_test.php
// TDD Suite for Task 1: Fix api/referrals.php/undefined
// Verifies PostgREST single-row unwrapping in Referral / ReferralController
// and defensive numeric ID guards in modules/healthservices/referrals.php.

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

$rootDir = realpath(__DIR__ . '/..');

// =====================================================================
// 1. Referral Model: PostgREST row-list unwrapping in create() & update()
// =====================================================================
$referralModelSrc = file_get_contents($rootDir . '/app/Models/Referral.php');

assert_true(
    'Referral::create() unwraps PostgREST [0 => row] array before returning',
    preg_match('/function\s+create\s*\(.*?\).*?isset\(\$res\[0\]\)/s', $referralModelSrc) === 1,
    'Expected Referral::create() to unwrap $res[0] like Patient::create()'
);

assert_true(
    'Referral::update() unwraps PostgREST [0 => row] array before returning',
    preg_match('/function\s+update\s*\(.*?\).*?isset\(\$updated\[0\]\)/s', $referralModelSrc) === 1,
    'Expected Referral::update() to unwrap $updated[0]'
);

// =====================================================================
// 2. ReferralController::normalizeRecord() unit behavior
// =====================================================================
require_once $rootDir . '/app/Controllers/ReferralController.php';

assert_true(
    'ReferralController exposes static normalizeRecord(mixed $result): array',
    method_exists('ReferralController', 'normalizeRecord'),
    'Expected ReferralController::normalizeRecord() helper'
);

if (method_exists('ReferralController', 'normalizeRecord')) {
    $wrapped = [['id' => 42, 'referral_id' => 'REF-261205-ABCD', 'status' => 'pending']];
    $flat = ReferralController::normalizeRecord($wrapped);
    assert_eq('Unwraps single-element PostgREST row array to flat record with top-level id', $flat['id'] ?? null, 42);
    assert_eq('Preserves referral_id after unwrapping', $flat['referral_id'] ?? null, 'REF-261205-ABCD');

    $alreadyFlat = ['id' => 77, 'referral_id' => 'REF-261205-EFGH'];
    assert_eq('Leaves already-flat record unchanged', ReferralController::normalizeRecord($alreadyFlat), $alreadyFlat);

    assert_eq('Handles empty array safely', ReferralController::normalizeRecord([]), []);
    assert_eq('Handles null safely', ReferralController::normalizeRecord(null), []);
}

$referralCtrlSrc = file_get_contents($rootDir . '/app/Controllers/ReferralController.php');
assert_true(
    'ReferralController::store() normalizes create() result before enrichReferral()',
    str_contains($referralCtrlSrc, 'self::normalizeRecord($result)'),
    'Expected ReferralController::store() to normalize $result before enrichReferral()'
);

// =====================================================================
// 3. Frontend JS Guards in modules/healthservices/referrals.php
// =====================================================================
$referralsHtml = file_get_contents($rootDir . '/modules/healthservices/referrals.php');

assert_true(
    'referrals.php defines isValidReferralId(id) helper',
    str_contains($referralsHtml, 'function isValidReferralId('),
    'Expected isValidReferralId(id) helper to block undefined/non-numeric IDs'
);

assert_true(
    'viewReferral() guards against invalid/undefined id before fetching API_URL/id',
    preg_match('/async\s+function\s+viewReferral\s*\(id\)\s*\{[^}]*isValidReferralId\(id\)/s', $referralsHtml) === 1,
    'Expected viewReferral(id) to validate id with isValidReferralId(id)'
);

assert_true(
    'updateStatus() guards against invalid/undefined id before fetching API_URL/id',
    preg_match('/function\s+updateStatus\s*\(id,\s*status\)\s*\{[^}]*isValidReferralId\(id\)/s', $referralsHtml) === 1,
    'Expected updateStatus(id, status) to validate id with isValidReferralId(id)'
);

assert_true(
    'editReferral() guards against invalid/undefined id',
    preg_match('/function\s+editReferral\s*\(id\)\s*\{[^}]*isValidReferralId\(id\)/s', $referralsHtml) === 1,
    'Expected editReferral(id) to validate id with isValidReferralId(id)'
);

assert_true(
    'saveEditedReferral() guards against invalid/undefined edit_ref_id before PUT',
    preg_match('/async\s+function\s+saveEditedReferral\s*\(event\)\s*\{[^}]*isValidReferralId\(id\)/s', $referralsHtml) === 1,
    'Expected saveEditedReferral(event) to validate id with isValidReferralId(id)'
);

assert_true(
    'cancelReferral() guards against invalid/undefined id before PATCH',
    preg_match('/function\s+cancelReferral\s*\(id\)\s*\{[^}]*isValidReferralId\(id\)/s', $referralsHtml) === 1,
    'Expected cancelReferral(id) to validate id with isValidReferralId(id)'
);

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
echo "All Referral ID handling tests passed.\n";
