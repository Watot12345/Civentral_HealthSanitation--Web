<?php
// dev_login.php - Dev Role Switcher for local UI & Flow Testing only
require_once __DIR__ . '/config/paths.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/services/PermissionService.php';
require_once __DIR__ . '/app/services/DepartmentResolver.php';

$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
$appEnv = strtolower(trim((string)(class_exists('Env') ? Env::get('APP_ENV', '') : (getenv('APP_ENV') ?: ''))));
$isLocalRequest = in_array($remoteAddr, ['127.0.0.1', '::1'], true) || in_array($appEnv, ['local', 'development'], true);
if (!$isLocalRequest) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden: Dev role switcher is disabled in production.';
    exit;
}

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

$roleMap = [
    // =====================================================================
    // TIER 1: SYSTEM ADMIN (user_type = 'System Admin')
    // =====================================================================
    'System Admin' => [
        'id' => 1,
        'employee_id' => 'HSA-ADMIN-01',
        'full_name' => 'Joshua Sierra',
        'user_type' => 'System Admin',
        'role' => 'System Admin',
        'role_description' => 'System Administrator',
        'department' => 'Administration',
        'email' => 'admin@health.gov.ph',
    ],

    // =====================================================================
    // TIER 2: ADMIN — Department Heads & Coordinators (user_type = 'Admin')
    // =====================================================================
    'Health Center Director' => [
        'id' => 2,
        'employee_id' => 'HCD-0001',
        'full_name' => 'Maria Santos',
        'user_type' => 'Admin',
        'role' => 'Health Center Director',
        'role_description' => 'Health Center Director',
        'department' => 'Health Center Services',
        'email' => 'maria@health.gov.ph',
    ],
    'Sanitation Director' => [
        'id' => 9,
        'employee_id' => 'SD-0001',
        'full_name' => 'Pedro Garcia',
        'user_type' => 'Admin',
        'role' => 'Sanitation Director',
        'role_description' => 'Sanitation Director',
        'department' => 'Sanitation Permits',
        'email' => 'sdirector@health.gov.ph',
    ],
    'Immunization Coordinator' => [
        'id' => 13,
        'employee_id' => 'IL-0001',
        'full_name' => 'Grace Mendoza',
        'user_type' => 'Admin',
        'role' => 'Immunization Lead',
        'role_description' => 'Immunization Coordinator',
        'department' => 'Immunization & Nutrition',
        'email' => 'immunization@health.gov.ph',
    ],
    'Wastewater Lead' => [
        'id' => 17,
        'employee_id' => 'WL-0001',
        'full_name' => 'Ramon Flores',
        'user_type' => 'Admin',
        'role' => 'Wastewater Lead',
        'role_description' => 'Wastewater Officer',
        'department' => 'Wastewater Services',
        'email' => 'wastewater@health.gov.ph',
    ],
    'Surveillance Coordinator' => [
        'id' => 19,
        'employee_id' => 'SL-0002',
        'full_name' => 'James Rivera',
        'user_type' => 'Admin',
        'role' => 'Surveillance Lead',
        'role_description' => 'Surveillance Coordinator',
        'department' => 'Health Surveillance',
        'email' => 'coordinator@health.gov.ph',
    ],

    // =====================================================================
    // TIER 3: OTHER STAFF — Medical & Technical Specialists (user_type = 'Other Staff')
    // =====================================================================
    'Doctor' => [
        'id' => 3,
        'employee_id' => 'HMP-0001',
        'full_name' => 'Juan Dela Cruz',
        'user_type' => 'Other Staff',
        'role' => 'Medical Practitioner',
        'role_description' => 'Doctor',
        'department' => 'Health Center Services',
        'email' => 'doctor@health.gov.ph',
    ],
    'Nurse' => [
        'id' => 4,
        'employee_id' => 'HMP-0002',
        'full_name' => 'Ana Reyes',
        'user_type' => 'Other Staff',
        'role' => 'Medical Practitioner',
        'role_description' => 'Nurse',
        'department' => 'Health Center Services',
        'email' => 'nurse@health.gov.ph',
    ],
    'Inspector' => [
        'id' => 10,
        'employee_id' => 'SO-0001',
        'full_name' => 'Liza Cruz',
        'user_type' => 'Other Staff',
        'role' => 'Sanitation Officer',
        'role_description' => 'Inspector',
        'department' => 'Sanitation Permits',
        'email' => 'inspector@health.gov.ph',
    ],

    // =====================================================================
    // TIER 4: STAFF — Frontline Encoding & Intake Staff (user_type = 'Staff')
    // =====================================================================
    'Staff' => [
        'id' => 7,
        'employee_id' => 'HCS-0001',
        'full_name' => 'Rose Garcia',
        'user_type' => 'Staff',
        'role' => 'Health Center Staff',
        'role_description' => 'Medical Records Clerk',
        'department' => 'Health Center Services',
        'email' => 'records@health.gov.ph',
    ],
    'Permit Clerk' => [
        'id' => 11,
        'employee_id' => 'SO-0002',
        'full_name' => 'Kevin Reyes',
        'user_type' => 'Staff',
        'role' => 'Sanitation Officer',
        'role_description' => 'Permit Clerk',
        'department' => 'Sanitation Permits',
        'email' => 'permit@health.gov.ph',
    ],
];

$requestedRole = $_GET['role'] ?? 'Health Center Director';
$user = $roleMap[$requestedRole] ?? $roleMap['Health Center Director'];

$_SESSION['user_id']          = $user['id'];
$_SESSION['employee_id']      = $user['employee_id'];
$_SESSION['full_name']        = $user['full_name'];
$_SESSION['user_full_name']   = $user['full_name'];
$_SESSION['department']       = $user['department'];
$_SESSION['user_department']  = $user['department'];
$_SESSION['user_type']        = $user['user_type'] ?? get_user_tier($user['role'], $user['role_description']);
$_SESSION['role']             = $user['role'];
$_SESSION['role_description'] = $user['role_description'];
$_SESSION['user_role']        = $user['role_description'];
$_SESSION['email']            = $user['email'];
$_SESSION['logged_in']        = true;
$_SESSION['last_activity']    = time();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

\App\Services\PermissionService::getInstance()->invalidateCache();

$redirect = $_GET['redirect'] ?? 'pages/dashboard.php';
$extraParams = $_GET;
unset($extraParams['role'], $extraParams['redirect']);
if (!empty($extraParams)) {
    $redirect .= (str_contains($redirect, '?') ? '&' : '?') . http_build_query($extraParams);
}
header('Location: ' . site_url($redirect));
exit;
