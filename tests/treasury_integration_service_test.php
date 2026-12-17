<?php
// tests/treasury_integration_service_test.php
// TDD Suite for Live CIVENTRAL Revenue / Treasury API Integration:
// 1. TreasuryService input validation (blocks invalid/missing fields before network calls)
// 2. initiateCitizenPayment() sends exact CIVENTRAL Payment API contract & parses checkout_url
// 3. Upstream HTTP/network errors degrade gracefully without throwing
// 4. getCitizenPayments() & findPaidTransaction() reconcile paid transactions safely
// 5. submitBudgetRequest() validates and posts to /api/treasury/budget.php
// 6. api/treasury/sync.php enforces authenticated session guard (HTTP 401)
// 7. api/treasury-webhook.php uses Supabase Database::getInstance() and supports HMAC signature verification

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
$serviceFile = $rootDir . '/app/services/TreasuryService.php';
$syncEndpoint = $rootDir . '/api/treasury/sync.php';
$webhookEndpoint = $rootDir . '/api/treasury-webhook.php';

assert_true(
    'app/services/TreasuryService.php exists',
    file_exists($serviceFile),
    'Missing app/services/TreasuryService.php'
);

assert_true(
    'api/treasury/sync.php exists',
    file_exists($syncEndpoint),
    'Missing api/treasury/sync.php'
);

if (file_exists($serviceFile)) {
    require_once $serviceFile;

    $capturedRequests = [];
    $fakeHttp = static function (string $method, string $url, array $payload = []) use (&$capturedRequests): array {
        $capturedRequests[] = compact('method', 'url', 'payload');

        if (str_contains($url, '/api/citizen/treasury/payments.php') && $method === 'POST') {
            return [
                'ok' => true,
                'http_code' => 200,
                'body' => [
                    'status' => 'success',
                    'message' => 'Checkout session created.',
                    'data' => [
                        'payment_id' => 901,
                        'reference_no' => 'TR-2026-000901',
                        'checkout_url' => 'https://checkout.paymongo.com/cs_test_12345',
                        'amount' => 500.00,
                        'service_fee' => 5.00,
                        'total_amount' => 505.00,
                    ],
                ],
            ];
        }

        if (str_contains($url, '/api/citizen/treasury/payments.php') && $method === 'GET') {
            return [
                'ok' => true,
                'http_code' => 200,
                'body' => [
                    'status' => 'success',
                    'data' => [
                        [
                            'id' => 900,
                            'application_id' => 'PRM-2026-0010',
                            'account_number' => 'PRM-2026-0010',
                            'status' => 'pending',
                            'amount' => 500.00,
                        ],
                        [
                            'id' => 901,
                            'application_id' => 'PRM-2026-0011',
                            'account_number' => 'PRM-2026-0011',
                            'status' => 'paid',
                            'official_receipt_no' => 'OR-2026-88421',
                            'amount' => 500.00,
                            'payment_method' => 'GCash',
                            'paid_at' => '2026-12-17T11:30:00+08:00',
                        ],
                    ],
                ],
            ];
        }

        if (str_contains($url, '/api/treasury/budget.php') && $method === 'POST') {
            return [
                'ok' => true,
                'http_code' => 200,
                'body' => [
                    'status' => 'success',
                    'data' => [
                        'id' => 42,
                        'request_no' => 'BR-2026-000042',
                        'status' => 'pending',
                    ],
                ],
            ];
        }

        return ['ok' => false, 'http_code' => 404, 'body' => null, 'error' => 'Not found'];
    };

    $service = new TreasuryService('https://revenue.civentral.tech', $fakeHttp);

    // 1. Validation blocks invalid payment requests before network call
    $invalidRes = $service->initiateCitizenPayment([
        'taxpayer_name' => 'Juan Dela Cruz',
        'amount' => -50,
        'citizen_user_id' => 0,
    ]);
    assert_true(
        'initiateCitizenPayment() rejects missing/invalid fields without calling network',
        ($invalidRes['success'] ?? true) === false && count($capturedRequests) === 0,
        'Got: ' . json_encode($invalidRes) . ' calls=' . count($capturedRequests)
    );

    // 2. Valid payment initiation sends exact CIVENTRAL Revenue API contract
    $payRes = $service->initiateCitizenPayment([
        'taxpayer_name' => 'Maria Santos',
        'account_number' => 'PRM-2026-0011',
        'email' => 'maria@example.com',
        'payment_type' => 'Sanitary Permit Fee',
        'amount' => 500,
        'payment_method' => 'GCash',
        'citizen_user_id' => 88,
        'application_id' => 'PRM-2026-0011',
    ]);
    assert_true(
        'initiateCitizenPayment() succeeds and returns PayMongo checkout_url',
        ($payRes['success'] ?? false) === true
            && ($payRes['checkout_url'] ?? '') === 'https://checkout.paymongo.com/cs_test_12345'
            && ($payRes['reference_no'] ?? '') === 'TR-2026-000901',
        'Got: ' . json_encode($payRes)
    );
    assert_true(
        'initiateCitizenPayment() sends source_module=health_sanitation and integer citizen_user_id',
        ($capturedRequests[0]['payload']['source_module'] ?? '') === 'health_sanitation'
            && ($capturedRequests[0]['payload']['citizen_user_id'] ?? 0) === 88
            && ($capturedRequests[0]['payload']['application_id'] ?? '') === 'PRM-2026-0011',
        'Captured payload: ' . json_encode($capturedRequests[0] ?? null)
    );

    // 3. Reconcile paid vs pending transactions
    $paidTx = $service->findPaidTransaction(88, 'PRM-2026-0011');
    $pendingTx = $service->findPaidTransaction(88, 'PRM-2026-0010');
    assert_true(
        'findPaidTransaction() matches paid record and ignores pending record',
        is_array($paidTx)
            && ($paidTx['official_receipt_no'] ?? '') === 'OR-2026-88421'
            && $pendingTx === null,
        'paid=' . json_encode($paidTx) . ' pending=' . json_encode($pendingTx)
    );

    // 4. Budget request submission
    $budgetRes = $service->submitBudgetRequest([
        'department_name' => 'City Health Department',
        'department_code' => 'HEALTH',
        'project_title' => 'Dengue Outbreak Response Supplies',
        'requested_amount' => 75000,
    ]);
    assert_true(
        'submitBudgetRequest() submits to /api/treasury/budget.php and returns request_no',
        ($budgetRes['success'] ?? false) === true && ($budgetRes['request_no'] ?? '') === 'BR-2026-000042',
        'Got: ' . json_encode($budgetRes)
    );

    // 5. Network failure degrades gracefully
    $failingHttp = static function (): array {
        return ['ok' => false, 'http_code' => 0, 'body' => null, 'error' => 'Connection timed out'];
    };
    $failingService = new TreasuryService('https://revenue.civentral.tech', $failingHttp);
    $failRes = $failingService->initiateCitizenPayment([
        'taxpayer_name' => 'Maria Santos',
        'account_number' => 'PRM-2026-0012',
        'email' => 'maria@example.com',
        'payment_type' => 'Sanitary Permit Fee',
        'amount' => 500,
        'payment_method' => 'GCash',
        'citizen_user_id' => 88,
    ]);
    assert_true(
        'Network failure returns success=false cleanly without throwing',
        ($failRes['success'] ?? true) === false && str_contains((string)($failRes['message'] ?? ''), 'Connection timed out'),
        'Got: ' . json_encode($failRes)
    );
}

if (file_exists($syncEndpoint)) {
    $syncSrc = file_get_contents($syncEndpoint) ?: '';
    assert_true(
        'api/treasury/sync.php enforces authenticated session guard returning 401',
        str_contains($syncSrc, 'logged_in') && str_contains($syncSrc, 'http_response_code(401)'),
        'Expected session auth check returning HTTP 401 in api/treasury/sync.php'
    );
    assert_true(
        'api/treasury/sync.php matches real Supabase schema columns (permit_id, invoice_id, service_request_id)',
        str_contains($syncSrc, "'permit_id'")
            && str_contains($syncSrc, "'invoice_id'")
            && str_contains($syncSrc, "'service_request_id'"),
        'Expected real Supabase schema column lookups (permit_id, invoice_id, service_request_id) in api/treasury/sync.php'
    );
}

$webhookSrc = file_get_contents($webhookEndpoint) ?: '';
assert_true(
    'api/treasury-webhook.php uses Supabase Database::getInstance() instead of legacy mysqli',
    str_contains($webhookSrc, 'Database::getInstance()') && !str_contains($webhookSrc, 'instanceof mysqli'),
    'Expected Supabase Database::getInstance() in api/treasury-webhook.php'
);
assert_true(
    'api/treasury-webhook.php verifies X-Civentral-Signature HMAC when TREASURY_WEBHOOK_SECRET is set',
    str_contains($webhookSrc, 'TREASURY_WEBHOOK_SECRET') && str_contains($webhookSrc, 'hash_hmac'),
    'Expected HMAC verification support in api/treasury-webhook.php'
);
assert_true(
    'api/treasury-webhook.php matches real Supabase schema columns (permit_id, invoice_id, service_request_id)',
    str_contains($webhookSrc, "'permit_id'")
        && str_contains($webhookSrc, "'invoice_id'")
        && str_contains($webhookSrc, "'service_request_id'"),
    'Expected real Supabase schema column lookups (permit_id, invoice_id, service_request_id) in api/treasury-webhook.php'
);

$permitCtrlSrc = file_get_contents($rootDir . '/app/Controllers/PermitController.php') ?: '';
assert_true(
    'PermitController.php passes real permit_id to WorkflowAutomationService',
    str_contains($permitCtrlSrc, "\$permit['permit_id'] ?? \$permit['permit_number']"),
    'Expected $permit[\'permit_id\'] first in PermitController workflow reference'
);

echo "Passed: {$passed}\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . "\n";
    foreach ($failed as $f) {
        echo "  FAIL: {$f}\n";
    }
    exit(1);
}
echo "All Treasury Integration Service tests passed.\n";
