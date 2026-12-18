<?php
// api/v1/treasury_bills.php
// Microservice Simulation: LGU Central Treasury Billing Register (Core Integration 2)

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../Core/Env.php';
Env::load();
if (strtolower(trim((string)Env::get('APP_ENV', 'production'))) === 'production') {
    http_response_code(410);
    echo json_encode([
        'status' => 'error',
        'message' => 'Legacy Treasury simulator is disabled in production. Use live CIVENTRAL Revenue API at https://revenue.civentral.tech/api/citizen/treasury/payments.php.',
    ]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method Not Allowed. Use POST.'
    ]);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!is_array($data)) {
    $data = $_POST;
}

$serviceModule = trim($data['service_module'] ?? 'SANITATION_PERMITS');
$invoiceNumber = trim($data['invoice_number'] ?? '');
$amount = floatval($data['amount'] ?? 0);
$payerName = trim($data['payer_name'] ?? 'Citizen Payer');

if (empty($invoiceNumber) || $amount <= 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required billing fields: invoice_number and positive amount are required.'
    ]);
    exit;
}

$treasuryBillId = 'TBILL-' . date('Y') . '-' . strtoupper(substr(md5($invoiceNumber . time()), 0, 8));
$treasuryReference = 'TR-NCR-' . date('Ymd') . '-' . rand(1000, 9999);

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'message' => 'Payable assessment successfully queued and registered in LGU Central Treasury.',
    'treasury_bill_id' => $treasuryBillId,
    'treasury_reference' => $treasuryReference,
    'invoice_number' => $invoiceNumber,
    'service_module' => $serviceModule,
    'payer_name' => $payerName,
    'amount_due' => number_format($amount, 2, '.', ''),
    'currency' => 'PHP',
    'payment_status' => 'PENDING',
    'created_at' => date('c'),
    'available_channels' => ['GCASH', 'MAYA', 'LANDBANK_LGU_PORTAL', 'TREASURY_CASHIER_OTC'],
    'callback_registered' => true
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
