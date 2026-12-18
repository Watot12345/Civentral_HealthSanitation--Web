<?php
// api/treasury-webhook.php
// CIVENTRAL Revenue / Treasury Webhook Receiver (Supabase-backed with optional HMAC verification)
// Accepts payment confirmation callbacks (payment.paid / payment.succeeded) and updates
// matching Sanitary Permit or Wastewater Invoice records in Supabase.

declare(strict_types=1);
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../Core/Env.php';
Env::load();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Civentral-Event, X-Civentral-Signature');
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method Not Allowed. Webhook expects POST.',
    ]);
    exit;
}

$rawInput = (string)file_get_contents('php://input');

// Verify HMAC-SHA256 signature; fail closed in production if TREASURY_WEBHOOK_SECRET is not configured
$appEnv = strtolower(trim((string)Env::get('APP_ENV', 'production')));
$webhookSecret = trim((string)Env::get('TREASURY_WEBHOOK_SECRET', ''));
if ($webhookSecret === '' && $appEnv === 'production') {
    http_response_code(503);
    echo json_encode([
        'status' => 'error',
        'message' => 'Treasury webhook secret is not configured for production.',
    ]);
    exit;
}
if ($webhookSecret !== '') {
    $sigHeader = trim((string)($_SERVER['HTTP_X_CIVENTRAL_SIGNATURE'] ?? ''));
    $expected = 'sha256=' . hash_hmac('sha256', $rawInput, $webhookSecret);
    if ($sigHeader === '' || !hash_equals($expected, $sigHeader)) {
        http_response_code(403);
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid webhook signature.',
        ]);
        exit;
    }
}

$payload = json_decode($rawInput, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$event = trim((string)($_SERVER['HTTP_X_CIVENTRAL_EVENT'] ?? $payload['event'] ?? 'payment.paid'));
$reference = trim((string)(
    $payload['application_id']
    ?? $payload['invoice_number']
    ?? $payload['account_number']
    ?? $payload['reference_no']
    ?? ''
));
$orNumber = trim((string)(
    $payload['official_receipt_no']
    ?? $payload['or_number']
    ?? ('OR-' . date('Y') . '-' . random_int(100000, 999999))
));
$amountPaid = (float)($payload['amount_paid'] ?? $payload['amount'] ?? 0);
$channel = trim((string)($payload['payment_method'] ?? $payload['payment_channel'] ?? 'GCash'));
$paidAt = (string)($payload['paid_at'] ?? date('Y-m-d H:i:sP'));

if ($reference === '') {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required reference (application_id, invoice_number, or account_number) in webhook payload.',
    ]);
    exit;
}

$updatedRecord = false;
$updatedTarget = null;

try {
    require_once __DIR__ . '/../config/database.php';
    $db = Database::getInstance();

    // 1. Try matching a Sanitary Permit by permit_id (primary Supabase column) or permit_number
    $permits = $db->select('permits', ['permit_id' => $reference]);
    if (empty($permits)) {
        $permits = $db->select('permits', ['permit_number' => $reference]);
    }
    if (!empty($permits[0]['id'])) {
        $db->update('permits', [
            'paid' => true,
            'payment_method' => $channel,
            'payment_reference' => $orNumber,
        ], ['id' => $permits[0]['id']], true);
        $updatedRecord = true;
        $updatedTarget = 'permits';
    }

    // 2. Otherwise try matching a Wastewater Invoice by invoice_id or service_request_id
    if (!$updatedRecord) {
        $invoices = $db->select('wastewater_invoices', ['invoice_id' => $reference]);
        if (empty($invoices)) {
            $invoices = $db->select('wastewater_invoices', ['service_request_id' => $reference]);
        }
        if (!empty($invoices[0]['id'])) {
            $db->update('wastewater_invoices', [
                'status' => 'paid',
                'payment_method' => $channel,
                'payment_reference' => $orNumber,
                'paid_at' => $paidAt,
            ], ['id' => $invoices[0]['id']], true);
            if (!empty($invoices[0]['service_request_id'])) {
                $db->update('service_requests', ['status' => 'scheduled'], ['request_id' => $invoices[0]['service_request_id']], true);
            }
            $updatedRecord = true;
            $updatedTarget = 'wastewater_invoices';
        }
    }
} catch (\Throwable $e) {
    error_log('api/treasury-webhook.php Supabase update warning: ' . $e->getMessage());
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'message' => 'Treasury webhook received and processed.',
    'event' => $event,
    'reference' => $reference,
    'official_receipt_no' => $orNumber,
    'amount_paid' => number_format($amountPaid, 2, '.', ''),
    'payment_channel' => $channel,
    'paid_at' => $paidAt,
    'db_updated' => $updatedRecord,
    'updated_table' => $updatedTarget,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
