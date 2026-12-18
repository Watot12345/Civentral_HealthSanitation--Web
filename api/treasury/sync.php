<?php
// api/treasury/sync.php
// Session-authenticated endpoint connecting Health & Sanitation ERP
// (Sanitation Permits & Wastewater Billing) to the live CIVENTRAL Revenue / Treasury API.

declare(strict_types=1);
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../../Core/Env.php';
Env::load();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (empty($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required.',
    ]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method Not Allowed. Use POST.',
    ]);
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/services/TreasuryService.php';
require_once __DIR__ . '/../../app/Models/ActivityLog.php';

$rawInput = file_get_contents('php://input');
$input = json_decode((string)$rawInput, true);
if (!is_array($input)) {
    $input = $_POST;
}

$action = strtolower(trim((string)($input['action'] ?? 'verify_status')));
$treasury = new TreasuryService();

try {
    // Health & Sanitation Staff ERP is strictly Application + Treasury Payment Verification only.
    // Payment collection & checkout initiation are owned by City Treasury (revenue.civentral.tech).
    if ($action === 'verify_status') {
        $citizenUserId = (int)($input['citizen_user_id'] ?? 0);
        $reference = trim((string)($input['application_id'] ?? $input['account_number'] ?? $input['invoice_number'] ?? ''));
        $recordType = strtolower(trim((string)($input['record_type'] ?? 'permit')));

        if ($citizenUserId <= 0 || $reference === '') {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'citizen_user_id and application_id/invoice_number are required.',
            ]);
            exit;
        }

        $paidTx = $treasury->findPaidTransaction($citizenUserId, $reference);
        if ($paidTx === null) {
            echo json_encode([
                'success' => true,
                'paid' => false,
                'message' => 'No confirmed paid Treasury transaction found yet for ' . $reference . '.',
            ]);
            exit;
        }

        $orNumber = (string)($paidTx['official_receipt_no'] ?? $paidTx['reference_no'] ?? ('OR-' . date('YmdHis')));
        $paymentMethod = (string)($paidTx['payment_method'] ?? 'Online');
        $dbUpdated = false;

        try {
            $db = Database::getInstance();
            if ($recordType === 'wastewater' || $recordType === 'invoice') {
                $existing = $db->select('wastewater_invoices', ['invoice_id' => $reference]);
                if (empty($existing)) {
                    $existing = $db->select('wastewater_invoices', ['service_request_id' => $reference]);
                }
                if (!empty($existing[0]['id'])) {
                    $db->update('wastewater_invoices', [
                        'status' => 'paid',
                        'payment_method' => $paymentMethod,
                        'payment_reference' => $orNumber,
                        'paid_at' => (string)($paidTx['paid_at'] ?? date('Y-m-d H:i:sP')),
                    ], ['id' => $existing[0]['id']], true);
                    if (!empty($existing[0]['service_request_id'])) {
                        $db->update('service_requests', ['status' => 'scheduled'], ['request_id' => $existing[0]['service_request_id']], true);
                    }
                    $dbUpdated = true;
                }
            } else {
                $existing = $db->select('permits', ['permit_id' => $reference]);
                if (empty($existing)) {
                    $existing = $db->select('permits', ['permit_number' => $reference]);
                }
                if (!empty($existing[0]['id'])) {
                    $db->update('permits', [
                        'paid' => true,
                        'payment_method' => $paymentMethod,
                        'payment_reference' => $orNumber,
                    ], ['id' => $existing[0]['id']], true);
                    $dbUpdated = true;
                }
            }
        } catch (\Throwable $dbErr) {
            error_log('api/treasury/sync.php DB update warning: ' . $dbErr->getMessage());
        }

        try {
            $log = new ActivityLog();
            $log->log('Treasury Payment Verified', [
                'user_id' => $_SESSION['user_id'] ?? null,
                'user_name' => $_SESSION['full_name'] ?? 'Staff',
                'role' => $_SESSION['role'] ?? 'Staff',
                'module' => $recordType === 'wastewater' ? 'Wastewater Billing' : 'Sanitation Payments',
                'details' => "Verified Treasury payment for {$reference} (OR: {$orNumber}, Method: {$paymentMethod})",
                'status' => 'Success',
            ]);
        } catch (\Throwable $ignored) {
        }

        echo json_encode([
            'success' => true,
            'paid' => true,
            'official_receipt_no' => $orNumber,
            'payment_method' => $paymentMethod,
            'db_updated' => $dbUpdated,
            'transaction' => $paidTx,
            'message' => 'Treasury payment verified and synced.',
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Unsupported action. Use initiate or verify_status.',
    ]);
} catch (\Throwable $e) {
    error_log('api/treasury/sync.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Treasury sync encountered an unexpected error.',
    ]);
}
