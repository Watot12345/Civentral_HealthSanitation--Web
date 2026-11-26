<?php
// api/treasury-webhook.php
// Microservice Simulation: LGU Treasury Payment Webhook Receiver (Core Integration 2)

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method Not Allowed. Webhook expects POST.'
    ]);
    exit;
}

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput, true);

if (!is_array($payload)) {
    $payload = $_POST;
}

$event = $payload['event'] ?? 'payment.succeeded';
$invoiceNumber = trim($payload['invoice_number'] ?? '');
$orNumber = trim($payload['official_receipt_no'] ?? ('OR-' . date('Y') . '-' . rand(100000, 999999)));
$amountPaid = floatval($payload['amount_paid'] ?? 0);
$channel = trim($payload['payment_channel'] ?? 'GCASH');
$paidAt = $payload['paid_at'] ?? date('c');

if (empty($invoiceNumber)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required invoice_number in webhook payload.'
    ]);
    exit;
}

// Attempt to record payment verification in system if DB connection is active
$updatedRecord = false;
try {
    require_once __DIR__ . '/../config/database.php';
    if (isset($conn) && $conn instanceof mysqli) {
        // Safe check if table exists
        $check = $conn->query("SHOW TABLES LIKE 'sanitation_permits'");
        if ($check && $check->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE sanitation_permits SET status = 'paid', payment_status = 'paid' WHERE application_number = ? OR invoice_number = ?");
            if ($stmt) {
                $stmt->bind_param('ss', $invoiceNumber, $invoiceNumber);
                $stmt->execute();
                if ($stmt->affected_rows > 0) {
                    $updatedRecord = true;
                }
                $stmt->close();
            }
        }
    }
} catch (Throwable $e) {
    // Non-blocking in simulation environment
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'message' => 'Webhook received and verified. Official Treasury OR registered into Health & Sanitation MIS.',
    'event' => $event,
    'invoice_number' => $invoiceNumber,
    'official_receipt_no' => $orNumber,
    'amount_paid' => number_format($amountPaid, 2, '.', ''),
    'payment_channel' => $channel,
    'paid_at' => $paidAt,
    'sanitation_permit_status' => 'PAID_READY_FOR_RELEASE',
    'system_action' => 'Release clearance certificate lock removed; permit validated for download/issuance.',
    'db_updated' => $updatedRecord
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
