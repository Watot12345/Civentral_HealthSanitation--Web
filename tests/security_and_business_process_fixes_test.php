<?php
// tests/security_and_business_process_fixes_test.php
// TDD Suite verifying critical security fixes and business process corrections:
// 1. api/privacy/deletion.php enforces session auth (401) and admin-only approval (403)
// 2. api/announcements.php enforces session auth (401) on POST/PUT/DELETE mutations
// 3. api/report_templates.php enforces session auth (401)
// 4. api/treasury-webhook.php fails closed (503) in production when TREASURY_WEBHOOK_SECRET is unset
// 5. WastewaterInvoiceController::markPaid() advances service_requests to 'scheduled' (NOT premature 'completed')
// 6. api/treasury/sync.php is strictly verification-only (no Staff ERP payment initiation)
// 7. SchedulerService::reconcileTreasuryPayments() automatically reconciles unpaid citizen permits/invoices
// 8. api/v1/treasury_bills.php returns 410 Gone in production pointing to live revenue.civentral.tech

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

// 1. api/privacy/deletion.php auth & admin guard
$deletionSrc = file_get_contents($rootDir . '/api/privacy/deletion.php') ?: '';
assert_true(
    'api/privacy/deletion.php enforces authenticated session returning 401',
    str_contains($deletionSrc, 'session_start()')
        && str_contains($deletionSrc, 'logged_in')
        && (str_contains($deletionSrc, 'http_response_code(401)') || str_contains($deletionSrc, ', 401)')),
    'Expected session auth guard (401) in api/privacy/deletion.php'
);
assert_true(
    'api/privacy/deletion.php enforces admin role check (403) before approving deletion requests',
    str_contains($deletionSrc, '403') && !str_contains($deletionSrc, "\$input['admin_user'] ?? 'admin'"),
    'Expected admin-only check (403) using session identity in api/privacy/deletion.php'
);

// 2. api/announcements.php auth guard on mutations
$annSrc = file_get_contents($rootDir . '/api/announcements.php') ?: '';
assert_true(
    'api/announcements.php enforces logged_in session guard (401) on mutations',
    str_contains($annSrc, 'logged_in') && str_contains($annSrc, 'http_response_code(401)'),
    'Expected session auth guard (401) in api/announcements.php'
);

// 3. api/report_templates.php auth guard
$tplSrc = file_get_contents($rootDir . '/api/report_templates.php') ?: '';
assert_true(
    'api/report_templates.php enforces logged_in session guard (401)',
    str_contains($tplSrc, 'logged_in') && str_contains($tplSrc, 'http_response_code(401)'),
    'Expected session auth guard (401) in api/report_templates.php'
);

// 4. api/treasury-webhook.php fail-closed in production when secret is unset
$webhookSrc = file_get_contents($rootDir . '/api/treasury-webhook.php') ?: '';
assert_true(
    'api/treasury-webhook.php fails closed (503) in production when TREASURY_WEBHOOK_SECRET is unset',
    str_contains($webhookSrc, 'http_response_code(503)') && str_contains($webhookSrc, 'APP_ENV'),
    'Expected fail-closed 503 guard in production when TREASURY_WEBHOOK_SECRET is empty'
);

// 5. WastewaterInvoiceController::markPaid() must NOT prematurely mark service_requests or maintenance completed
$invCtrlSrc = file_get_contents($rootDir . '/app/Controllers/WastewaterInvoiceController.php') ?: '';
assert_true(
    'WastewaterInvoiceController::markPaid() advances pending service_request to scheduled instead of completed',
    str_contains($invCtrlSrc, "'status' => 'scheduled'")
        && !str_contains($invCtrlSrc, "updateById(\$existing['service_request_id'], ['status' => 'completed'"),
    'Payment must not prematurely mark a wastewater service request as completed before physical desludging'
);

// 6. api/treasury/sync.php is strictly verification-only (Staff ERP does not initiate payments)
$syncSrc = file_get_contents($rootDir . '/api/treasury/sync.php') ?: '';
assert_true(
    'api/treasury/sync.php is strictly payment-verification only (no Staff ERP payment initiation)',
    !str_contains($syncSrc, "\$action === 'initiate'")
        && str_contains($syncSrc, 'verify_status'),
    'Staff ERP sync endpoint should only verify Treasury payment status, not initiate payments'
);

// 7. SchedulerService::reconcileTreasuryPayments() automated reconciliation job
$schedSrc = file_get_contents($rootDir . '/app/services/SchedulerService.php') ?: '';
assert_true(
    'SchedulerService defines reconcileTreasuryPayments() automated reconciliation job',
    str_contains($schedSrc, 'function reconcileTreasuryPayments('),
    'Expected reconcileTreasuryPayments() method in SchedulerService.php'
);

if (str_contains($schedSrc, 'function reconcileTreasuryPayments(')) {
    require_once $rootDir . '/app/services/SchedulerService.php';
    require_once $rootDir . '/app/services/TreasuryService.php';

    $fakePermits = [
        ['id' => 10, 'permit_id' => 'PRM-2026-0010', 'citizen_user_id' => 88, 'paid' => false],
        ['id' => 11, 'permit_id' => 'PRM-2026-0011', 'citizen_user_id' => 88, 'paid' => false],
    ];
    $fakeInvoices = [
        ['id' => 20, 'invoice_id' => 'INV-2026-0020', 'service_request_id' => 'WSR-2026-0020', 'citizen_user_id' => 88, 'status' => 'unpaid'],
    ];
    $updated = [];

    $httpCalls = 0;
    $fakeHttp = static function (string $method, string $url) use (&$httpCalls): array {
        $httpCalls++;
        return [
            'ok' => true,
            'http_code' => 200,
            'body' => [
                'status' => 'success',
                'data' => [
                    [
                        'application_id' => 'PRM-2026-0010',
                        'status' => 'paid',
                        'official_receipt_no' => 'OR-2026-10001',
                        'payment_method' => 'GCash',
                    ],
                    [
                        'application_id' => 'INV-2026-0020',
                        'status' => 'paid',
                        'official_receipt_no' => 'OR-2026-10002',
                        'payment_method' => 'PayMaya',
                    ],
                ],
            ],
        ];
    };
    $fakeTreasury = new TreasuryService('https://revenue.civentral.tech', $fakeHttp);

    $summary = SchedulerService::reconcileTreasuryPayments(
        $fakeTreasury,
        static fn() => $fakePermits,
        static fn() => $fakeInvoices,
        static function (string $table, $id, array $fields) use (&$updated): void {
            $updated[] = ['table' => $table, 'id' => $id, 'fields' => $fields];
        }
    );

    assert_true(
        'reconcileTreasuryPayments() reconciles 1 paid permit and 1 paid wastewater invoice (skipping unpaid PRM-0011)',
        ($summary['permits_reconciled'] ?? 0) === 1
            && ($summary['invoices_reconciled'] ?? 0) === 1,
        'Got summary: ' . json_encode($summary)
    );
    $srUpdate = array_values(array_filter($updated, static fn($u) => $u['table'] === 'service_requests'));
    assert_true(
        'reconcileTreasuryPayments() advances linked wastewater service_request to scheduled (never completed)',
        count($srUpdate) === 1 && ($srUpdate[0]['fields']['status'] ?? '') === 'scheduled',
        'Updated records: ' . json_encode($updated)
    );
    assert_true(
        'reconcileTreasuryPayments() deduplicates Treasury HTTP calls per citizen (1 call for citizen 88 across 3 records)',
        $httpCalls === 1,
        "Expected 1 HTTP call for citizen 88, got {$httpCalls}"
    );
}

// 8. Legacy simulator api/v1/treasury_bills.php disabled (410 Gone) in production
$legacyBillsSrc = file_get_contents($rootDir . '/api/v1/treasury_bills.php') ?: '';
assert_true(
    'api/v1/treasury_bills.php returns 410 Gone in production pointing to live revenue.civentral.tech',
    str_contains($legacyBillsSrc, 'http_response_code(410)') && str_contains($legacyBillsSrc, 'revenue.civentral.tech'),
    'Expected 410 Gone production deprecation guard in api/v1/treasury_bills.php'
);

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All Security & Business Process Fix tests passed.\n";
