<?php
// tests/permit_truthful_documents_and_or_test.php
// TDD Suite verifying:
// 1. Document checklist defaults to Missing (never pre-checked as Submitted) and supports Missing/Received/Verified/To Follow
// 2. View Permit Details never fakes "Physical / Recorded On-File" or synthetic "-DOC-" IDs
// 3. Treasury O.R. modal never auto-generates random fake OR-YYYY-XXXXXX numbers and starts empty
// 4. PermitController::evaluateDocumentReadiness() blocks inspection assignment when documents are Missing or To Follow
// 5. PermitController::updateStatus() does NOT treat empty($payments) as paid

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
$permitUiSrc = file_get_contents($rootDir . '/modules/sanitation/permit_applications.php');
$controllerSrc = file_get_contents($rootDir . '/app/Controllers/PermitController.php');

// 1. Document checklist must NOT default to checked/Submitted
assert_true(
    'permit_applications.php does not pre-check document checkboxes as Submitted by default',
    !preg_match('/id="req_doc_check_\$\{idx\}"[^>]*\bchecked\b/s', $permitUiSrc),
    'Found pre-checked req_doc_check_${idx} checkbox in permit_applications.php'
);

// 2. Document states Missing, Received, Verified, To Follow must exist in permit_applications.php
foreach (['Missing', 'Received', 'Verified', 'To Follow'] as $stateLabel) {
    assert_true(
        "permit_applications.php supports document state: {$stateLabel}",
        str_contains($permitUiSrc, $stateLabel),
        "Missing document state '{$stateLabel}' in permit_applications.php"
    );
}

// 3. View Permit Details must NOT fake "Physical / Recorded On-File" or synthetic "-DOC-" IDs
assert_true(
    'permit_applications.php does not hardcode "Physical / Recorded On-File" in View Details',
    !str_contains($permitUiSrc, 'Physical / Recorded On-File'),
    'Found hardcoded "Physical / Recorded On-File" in permit_applications.php'
);
assert_true(
    'permit_applications.php does not synthesize fake "-DOC-" IDs in View Details',
    !str_contains($permitUiSrc, '-DOC-${idx + 1}'),
    'Found synthetic -DOC-${idx + 1} ID in permit_applications.php'
);

// 4. Treasury O.R. modal must NOT auto-generate random fake O.R. numbers
assert_true(
    'permit_applications.php does not auto-generate random fake Treasury O.R. numbers',
    !str_contains($permitUiSrc, 'Math.floor(100000 + Math.random() * 900000)'),
    'Found random fake O.R. generator in permit_applications.php'
);

// 5. Treasury O.R. modal collects exact amount, payer name, O.R. date, and confirms before saving
assert_true(
    'Treasury O.R. modal includes exact amount, payer name, and O.R. date fields',
    str_contains($permitUiSrc, 'treasury_or_amount_input')
        && str_contains($permitUiSrc, 'treasury_or_payer_name')
        && str_contains($permitUiSrc, 'treasury_or_date'),
    'Expected treasury_or_amount_input, treasury_or_payer_name, and treasury_or_date in permit_applications.php'
);
assert_true(
    'Treasury O.R. submission asks for explicit confirmation before saving',
    str_contains($permitUiSrc, 'ModalSystem.confirm(') || str_contains($permitUiSrc, 'confirmTreasuryORSubmission'),
    'Expected explicit confirmation step before saving Treasury O.R.'
);

// 6. PermitController must NOT treat empty($payments) as paid
assert_true(
    'PermitController does not treat empty($payments) as paid in updateStatus()',
    !str_contains($controllerSrc, '$isPaidForGate = $hasPaid || $hasOverride || empty($payments);'),
    'Found empty($payments) bypass in PermitController::updateStatus()'
);

// 7. PermitController::evaluateDocumentReadiness() unit tests
require_once $rootDir . '/app/Controllers/PermitController.php';

assert_true(
    'PermitController defines evaluateDocumentReadiness()',
    method_exists('PermitController', 'evaluateDocumentReadiness'),
    'Missing PermitController::evaluateDocumentReadiness()'
);

if (method_exists('PermitController', 'evaluateDocumentReadiness')) {
    $missingNotes = "[DOCUMENT REQUIREMENTS RECORD]\n"
        . "• [MISSING] Water Analysis Certificate: Ref# NONE (Not provided)\n"
        . "• [RECEIVED] Health Certificates: Ref# HC-2026-01 (Physical Copy)";
    $resMissing = PermitController::evaluateDocumentReadiness($missingNotes);
    assert_same('Incomplete docs (MISSING) blocks readiness', false, $resMissing['ready']);
    assert_same('Missing count is 1', 1, count($resMissing['missing']));

    $toFollowNotes = "[DOCUMENT REQUIREMENTS RECORD]\n"
        . "• [TO_FOLLOW] Pest Control Contract: Ref# NONE (To Follow)\n"
        . "• [VERIFIED] Business Permit: Ref# BP-100 (Physical Copy)";
    $resToFollow = PermitController::evaluateDocumentReadiness($toFollowNotes);
    assert_same('Incomplete docs (TO_FOLLOW) blocks readiness', false, $resToFollow['ready']);
    assert_same('To Follow count is 1', 1, count($resToFollow['to_follow']));

    $completeNotes = "[DOCUMENT REQUIREMENTS RECORD]\n"
        . "• [RECEIVED] Health Certificates: Ref# HC-2026-01 (Physical Copy)\n"
        . "• [VERIFIED] Water Analysis Certificate: Ref# WTR-2026-09 (Digital Upload)";
    $resComplete = PermitController::evaluateDocumentReadiness($completeNotes);
    assert_same('All docs Received/Verified allows readiness', true, $resComplete['ready']);
    assert_same('Missing count is 0 when complete', 0, count($resComplete['missing']));

    // Empty / legacy notes with no checklist record should not falsely claim verified documents
    $resEmpty = PermitController::evaluateDocumentReadiness('');
    assert_same('Empty notes has 0 verified documents', 0, count($resEmpty['verified']));
}

// 8. Permit table renders a clear labeled primary next-action button per status (not icon-only)
assert_true(
    'permit_applications.php defines getPrimaryPermitAction() for labeled next-action buttons',
    str_contains($permitUiSrc, 'function getPrimaryPermitAction('),
    'Expected getPrimaryPermitAction() helper in permit_applications.php'
);
assert_true(
    'permit_applications.php includes labeled Record O.R. and Assign Inspector buttons in table rows',
    str_contains($permitUiSrc, 'Record O.R.') && str_contains($permitUiSrc, 'Assign Inspector'),
    'Expected visible text labels Record O.R. and Assign Inspector in permit_applications.php'
);

// 9. PaymentController::store() propagates Treasury O.R. reference_number to permits.payment_reference
$paymentControllerSrc = file_get_contents($rootDir . '/app/Controllers/PaymentController.php');
$storeBlock = '';
if (preg_match('/public function store\(\): void(.*?)public function update\(/s', $paymentControllerSrc, $m)) {
    $storeBlock = $m[1];
}
assert_true(
    'PaymentController::store() propagates payment_reference onto permits when marking permit paid',
    $storeBlock !== '' && str_contains($storeBlock, "'payment_reference'"),
    'PaymentController::store() sets paid=true on permits without syncing payment_reference (O.R. #)'
);

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All Permit Truthful Documents & O.R. tests passed.\n";
