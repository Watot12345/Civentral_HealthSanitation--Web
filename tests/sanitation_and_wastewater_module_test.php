<?php
// tests/sanitation_and_wastewater_module_test.php
// Modules 4 & 5 (Sanitation Permits & Wastewater) + Module 1 Appointment status tests

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/Renewal.php';
require_once __DIR__ . '/../app/Models/WastewaterInvoice.php';
require_once __DIR__ . '/../app/Models/Appointment.php';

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
// 1. Module 4 (Sanitation Permits): Renewal::isValidRenewalFee()
// =====================================================================
assert_eq('Valid integer fee 1500', Renewal::isValidRenewalFee(1500), true);
assert_eq('Valid decimal fee "1500.50"', Renewal::isValidRenewalFee('1500.50'), true);
assert_eq('Valid zero fee "0.00"', Renewal::isValidRenewalFee('0.00'), true);
assert_eq('Valid exact MAX_RENEWAL_FEE', Renewal::isValidRenewalFee(Renewal::MAX_RENEWAL_FEE), true);

assert_eq('Rejects negative fee "-100"', Renewal::isValidRenewalFee('-100'), false);
assert_eq('Rejects >2 decimal places "100.123"', Renewal::isValidRenewalFee('100.123'), false);
assert_eq('Rejects overflow above MAX_RENEWAL_FEE', Renewal::isValidRenewalFee('999999999999.01'), false);
assert_eq('Rejects non-numeric string "abc"', Renewal::isValidRenewalFee('abc'), false);
assert_eq('Rejects empty string ""', Renewal::isValidRenewalFee(''), false);
assert_eq('Rejects null', Renewal::isValidRenewalFee(null), false);
assert_eq('Rejects array', Renewal::isValidRenewalFee([100]), false);

// =====================================================================
// 2. Module 5 (Wastewater): config/fee_structure.json & WastewaterInvoice
// =====================================================================
$fees = WastewaterInvoice::getFeeStructure();
assert_true('Fee structure loads non-empty entries', count($fees) >= 5, 'count=' . count($fees));

$byCategory = [];
foreach ($fees as $entry) {
    assert_true('Fee entry has category string', isset($entry['category']) && is_string($entry['category']) && $entry['category'] !== '');
    assert_true('Fee entry has non-negative numeric base_fee', isset($entry['base_fee']) && is_numeric($entry['base_fee']) && (float)$entry['base_fee'] >= 0.0);
    $byCategory[$entry['category']] = (float)$entry['base_fee'];
}

assert_eq('Residential base fee is 1500.0', $byCategory['Residential'] ?? null, 1500.0);
assert_eq('Commercial base fee is 3500.0', $byCategory['Commercial'] ?? null, 3500.0);
assert_eq('Industrial base fee is 6000.0', $byCategory['Industrial'] ?? null, 6000.0);
assert_eq('Institutional (Public/LGU) is exempt (0.0)', $byCategory['Institutional (Public/LGU)'] ?? null, 0.0);
assert_eq('LGU Public Facility Desludging is exempt (0.0)', $byCategory['LGU Public Facility Desludging'] ?? null, 0.0);

// Exact category resolution via getFeeForServiceType()
$resFee = WastewaterInvoice::getFeeForServiceType('Residential');
assert_eq('Residential fee lookup resolves base_fee 1500.0', $resFee['base_fee'], 1500.0);
$exemptFee = WastewaterInvoice::getFeeForServiceType('Institutional (Public/LGU)');
assert_eq('Institutional exempt lookup resolves base_fee 0.0', $exemptFee['base_fee'], 0.0);
assert_eq('Institutional exempt lookup resolves total 0.0', $exemptFee['total'], 0.0);

// =====================================================================
// 3. Module 1 (Health Center): Appointment::normalizeStatus()
// =====================================================================
$appointmentModel = new Appointment();
assert_eq('Normalizes scheduled -> approved', $appointmentModel->normalizeStatus('scheduled'), 'approved');
assert_eq('Normalizes confirmed -> approved', $appointmentModel->normalizeStatus('Confirmed'), 'approved');
assert_eq('Normalizes legacy not_available_pending -> pending', $appointmentModel->normalizeStatus('not_available_pending'), 'pending');
assert_eq('Normalizes legacy sent_to_other_doctor -> pending', $appointmentModel->normalizeStatus('sent_to_other_doctor'), 'pending');
assert_eq('Preserves completed status', $appointmentModel->normalizeStatus('completed'), 'completed');
assert_eq('Preserves cancelled status', $appointmentModel->normalizeStatus('cancelled'), 'cancelled');
assert_eq('Preserves no_show status', $appointmentModel->normalizeStatus('no_show'), 'no_show');
assert_eq('Unknown status falls back to pending', $appointmentModel->normalizeStatus('unknown_xyz'), 'pending');
assert_eq('Null status falls back to pending', $appointmentModel->normalizeStatus(null), 'pending');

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
echo "All Sanitation, Wastewater & Appointment status tests passed.\n";
