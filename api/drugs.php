<?php
date_default_timezone_set('Asia/Manila');
// api/drugs.php - Health Center Medicine Formulary & Inventory API

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

header('Content-Type: application/json');

if (empty($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit;
}

$storageDir = __DIR__ . '/../storage';
$storageFile = $storageDir . '/medicine_inventory.json';

if (!is_dir($storageDir)) {
    @mkdir($storageDir, 0755, true);
}

function getStoredDrugs(string $file): array {
    if (file_exists($file)) {
        $raw = @file_get_contents($file);
        $data = json_decode($raw, true);
        if (is_array($data)) {
            return $data;
        }
    }
    return [];
}

function saveStoredDrugs(string $file, array $data): bool {
    return (bool)@file_put_contents($file, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$method = $_SERVER['REQUEST_METHOD'];

// ============================================================
// POST: ADD NEW MEDICINE (Doctor, Director, Dentist, Admin)
// ============================================================
if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $postData = json_decode($rawInput, true) ?: $_POST;

    $userRole = strtolower(trim($_SESSION['role_description'] ?? $_SESSION['role_name'] ?? $_SESSION['role'] ?? ''));
    $isAuthorized = (
        $userRole !== '' && (
            str_contains($userRole, 'doctor') ||
            str_contains($userRole, 'director') ||
            str_contains($userRole, 'dentist') ||
            str_contains($userRole, 'admin') ||
            str_contains($userRole, 'physician')
        )
    );

    if (!$isAuthorized) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized: Only Doctor, Director, and Dentist can add medicines to inventory.']);
        exit;
    }

    $name = trim($postData['name'] ?? '');
    $category = trim($postData['category'] ?? ($postData['type'] ?? 'General'));
    $strength = trim($postData['strength'] ?? ($postData['grams'] ?? '500mg'));
    $form = trim($postData['form'] ?? 'Tablet');
    $stock = isset($postData['stock']) ? (int)$postData['stock'] : 100;
    $expDate = trim($postData['expiration_date'] ?? ($postData['expiry_date'] ?? ''));
    $batchNo = trim($postData['batch_number'] ?? ($postData['lot_no'] ?? ''));
    $description = trim($postData['description'] ?? '');

    if (empty($name)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Medicine name is required.']);
        exit;
    }

    if (empty($expDate)) {
        $expDate = date('Y-m-d', strtotime('+1 year'));
    }

    if (empty($batchNo)) {
        $batchNo = 'LOT-' . date('Y') . '-' . str_pad((string)rand(1, 999), 3, '0', STR_PAD_LEFT);
    }

    $currentDrugs = getStoredDrugs($storageFile);

    $maxId = 0;
    foreach ($currentDrugs as $d) {
        if (isset($d['id']) && (int)$d['id'] > $maxId) {
            $maxId = (int)$d['id'];
        }
    }
    $newId = $maxId + 1;

    $newItem = [
        'id' => $newId,
        'name' => $name,
        'category' => $category,
        'strength' => $strength,
        'form' => $form,
        'stock' => $stock,
        'expiration_date' => $expDate,
        'batch_number' => $batchNo,
        'description' => $description,
        'created_at' => date('Y-m-d H:i:s')
    ];

    array_unshift($currentDrugs, $newItem);
    saveStoredDrugs($storageFile, $currentDrugs);

    echo json_encode([
        'success' => true,
        'message' => 'Medicine successfully added to inventory.',
        'data' => $newItem
    ]);
    exit;
}

// ============================================================
// DELETE: DELETE MEDICINE FROM INVENTORY
// ============================================================
if ($method === 'DELETE' || (isset($_GET['action']) && $_GET['action'] === 'delete')) {
    $targetId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($targetId > 0) {
        $currentDrugs = getStoredDrugs($storageFile);
        $filtered = array_filter($currentDrugs, fn($d) => (int)($d['id'] ?? 0) !== $targetId);
        saveStoredDrugs($storageFile, array_values($filtered));
        echo json_encode(['success' => true, 'message' => 'Medicine deleted successfully.']);
        exit;
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid or missing medicine ID.']);
        exit;
    }
}

// ============================================================
// GET: FETCH DRUGS & FILTER BY CATEGORY, STRENGTH/GRAMS, SEARCH
// ============================================================
$drugs = getStoredDrugs($storageFile);

// GET SINGLE DRUG BY ID
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$parts = explode('/', trim($path, '/'));
$drugId = null;
if (count($parts) >= 3 && is_numeric($parts[2])) {
    $drugId = (int)$parts[2];
} elseif (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $drugId = (int)$_GET['id'];
}

if ($drugId) {
    $found = array_filter($drugs, fn($d) => (int)$d['id'] === $drugId);
    $found = array_values($found);
    if (!empty($found)) {
        echo json_encode(['success' => true, 'data' => $found[0]]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Medicine not found.']);
    }
    exit;
}

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? ($_GET['type'] ?? '');
$strength = $_GET['strength'] ?? ($_GET['grams'] ?? '');
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 0;

$results = $drugs;

if ($category) {
    $results = array_filter($results, function($d) use ($category) {
        return strtolower($d['category'] ?? '') === strtolower($category);
    });
    $results = array_values($results);
}

if ($strength) {
    $results = array_filter($results, function($d) use ($strength) {
        return strtolower($d['strength'] ?? '') === strtolower($strength);
    });
    $results = array_values($results);
}

if ($search) {
    $searchLower = strtolower($search);
    $results = array_filter($results, function($d) use ($searchLower) {
        return strpos(strtolower($d['name'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($d['category'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($d['strength'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($d['batch_number'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($d['description'] ?? ''), $searchLower) !== false;
    });
    $results = array_values($results);
}

if ($limit > 0) {
    $results = array_slice($results, 0, $limit);
}

// Get unique categories and strengths/grams
$categories = array_unique(array_filter(array_column($drugs, 'category')));
sort($categories);

$strengths = array_unique(array_filter(array_column($drugs, 'strength')));
sort($strengths);

echo json_encode([
    'success' => true,
    'data' => $results,
    'total' => count($results),
    'categories' => array_values($categories),
    'strengths' => array_values($strengths),
    'types' => array_values($categories),
    'grams' => array_values($strengths),
    'message' => ''
]);