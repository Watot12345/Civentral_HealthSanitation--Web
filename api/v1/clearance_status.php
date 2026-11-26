<?php
// api/v1/clearance_status.php
// Microservice Provider: Business Permits & Licensing Office (BPLO) Sanitation Clearance Gatekeeper API (Core Integration 3)

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$businessId = trim($_GET['business_id'] ?? $_GET['id'] ?? '');

// Parse URI if routed like /api/v1/sanitation/clearance-status?business_id=...
if (empty($businessId)) {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (preg_match('#/api/v1/sanitation/clearance-status/([A-Za-z0-9\-]+)#', $uriPath, $matches)) {
        $businessId = $matches[1];
    }
}

if (empty($businessId)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required parameter: business_id'
    ]);
    exit;
}

// Preset database fixtures for demonstration and testing
$presetBusinesses = [
    'BIZ-NCR-2026-00452' => [
        'business_id' => 'BIZ-NCR-2026-00452',
        'business_name' => 'Reyes Food Manufacturing Corp.',
        'establishment_type' => 'Class A - Food Establishment',
        'sanitation_status' => 'APPROVED',
        'sanitation_permit_no' => 'SAN-2026-00109',
        'inspection_passed' => true,
        'official_receipt_no' => 'OR-2026-881290',
        'expiry_date' => '2027-01-31',
        'clearance_valid' => true,
        'message' => 'Sanitation clearance verified active, paid, and compliant with PD 856 Sanitation Code.'
    ],
    'BIZ-NCR-2026-00891' => [
        'business_id' => 'BIZ-NCR-2026-00891',
        'business_name' => 'Grace Park Bakery & Cafe',
        'establishment_type' => 'Class A - Food Establishment',
        'sanitation_status' => 'PENDING_INSPECTION',
        'sanitation_permit_no' => 'N/A',
        'inspection_passed' => false,
        'official_receipt_no' => 'OR-2026-990142',
        'expiry_date' => 'N/A',
        'clearance_valid' => false,
        'message' => 'Sanitation permit pending on-site sanitary inspection. BPLO permit release blocked.'
    ],
    'BIZ-NCR-2026-00999' => [
        'business_id' => 'BIZ-NCR-2026-00999',
        'business_name' => 'Monumento Commercial Lodge',
        'establishment_type' => 'Class C - Public Commercial Accommodation',
        'sanitation_status' => 'REVOKED_VIOLATION',
        'sanitation_permit_no' => 'SAN-2025-00411 (EXPIRED)',
        'inspection_passed' => false,
        'official_receipt_no' => 'N/A',
        'expiry_date' => '2025-12-31',
        'clearance_valid' => false,
        'message' => 'Sanitation clearance revoked due to unrectified wastewater violation. Mayor\'s permit renewal prohibited.'
    ]
];

// Check preset first
if (isset($presetBusinesses[$businessId])) {
    http_response_code(200);
    echo json_encode($presetBusinesses[$businessId], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

// Check database if available
$dbResult = null;
try {
    require_once __DIR__ . '/../../config/database.php';
    if (isset($conn) && $conn instanceof mysqli) {
        $check = $conn->query("SHOW TABLES LIKE 'sanitation_permits'");
        if ($check && $check->num_rows > 0) {
            $stmt = $conn->prepare("SELECT * FROM sanitation_permits WHERE business_id = ? OR business_name LIKE ? ORDER BY id DESC LIMIT 1");
            if ($stmt) {
                $like = "%$businessId%";
                $stmt->bind_param('ss', $businessId, $like);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res && $res->num_rows > 0) {
                    $dbResult = $res->fetch_assoc();
                }
                $stmt->close();
            }
        }
    }
} catch (Throwable $e) {
    // Fall back to dynamic response
}

if ($dbResult) {
    $status = strtoupper($dbResult['status'] ?? 'PENDING');
    $isValid = in_array($status, ['APPROVED', 'ACTIVE', 'PAID']) && (empty($dbResult['expiry_date']) || strtotime($dbResult['expiry_date']) >= time());
    
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'business_id' => $businessId,
        'business_name' => $dbResult['business_name'] ?? ('Establishment #' . $businessId),
        'establishment_type' => $dbResult['establishment_type'] ?? 'Regulated Commercial Entity',
        'sanitation_status' => $status,
        'sanitation_permit_no' => $dbResult['permit_number'] ?? $dbResult['sanitation_permit_no'] ?? 'N/A',
        'inspection_passed' => ($dbResult['inspection_status'] ?? '') === 'passed',
        'expiry_date' => $dbResult['expiry_date'] ?? date('Y-12-31', strtotime('+1 year')),
        'clearance_valid' => $isValid,
        'message' => $isValid ? 'Clearance valid.' : 'Clearance not valid for permit issuance.'
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

// Fallback dynamic evaluation
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'business_id' => $businessId,
    'business_name' => 'Registered Establishment (' . htmlspecialchars($businessId) . ')',
    'establishment_type' => 'Class A - Regulated Facility',
    'sanitation_status' => 'PENDING_EVALUATION',
    'sanitation_permit_no' => 'N/A',
    'inspection_passed' => false,
    'expiry_date' => 'N/A',
    'clearance_valid' => false,
    'message' => 'No approved sanitation clearance on file for this business ID.'
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
