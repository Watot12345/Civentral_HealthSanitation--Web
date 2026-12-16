<?php
// management/user_management.php
// ============================================================
// User Management UI Dashboard
// Handles user list, position roles, departmental scope & permissions
// ============================================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
requireDepartmentAccess('system management');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/Employee.php';
require_once __DIR__ . '/../app/Models/Role.php';
require_once __DIR__ . '/../app/Models/ActivityLog.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = Database::getInstance();
$employeeModel = new Employee($db);
$roleModel = new Role();
$logModel = new ActivityLog();

$isSystemAdmin = getPermissionService()->isAdminRole($_SESSION['role'] ?? '') 
    || getPermissionService()->isAdminRole($_SESSION['role_description'] ?? '') 
    || hasPermission(\App\Constants\Permissions::ROLES_MANAGE);
$isDeptHead = !$isSystemAdmin
    && function_exists('get_user_tier')
    && get_user_tier($_SESSION['role'] ?? '', $_SESSION['role_description'] ?? '') === 'Admin';
$userDept = getDepartmentResolver()->resolveDepartmentName();

$users = [];
try {
    $rawUsers = $employeeModel->all();
    if (!$isSystemAdmin && !empty($userDept)) {
        $users = array_values(array_filter($rawUsers, function($u) use ($userDept) {
            $empDept = $u['department'] ?? '';
            return strcasecmp($empDept, $userDept) === 0;
        }));
    } else {
        $users = $rawUsers;
    }
} catch (Throwable $e) {
    error_log('User Management — users fetch error: ' . $e->getMessage());
    $users = [];
}

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$currentEmployeeId = $_SESSION['employee_id'] ?? $_SESSION['username'] ?? '';

if (!function_exists('getRoleBadgeStyle')) {
    function getRoleBadgeStyle(?string $roleName): string {
        $r = strtolower(trim($roleName ?? ''));
        if (empty($r)) return 'bg-slate-100 text-slate-700 border border-slate-200';
        if (str_contains($r, 'admin')) return 'bg-purple-100 text-purple-700 border border-purple-200';
        if (str_contains($r, 'doctor') || str_contains($r, 'physician') || str_contains($r, 'medical practitioner') || str_contains($r, 'practitioner')) return 'bg-emerald-100 text-emerald-700 border border-emerald-200';
        if (str_contains($r, 'dentist')) return 'bg-cyan-100 text-cyan-700 border border-cyan-200';
        if (str_contains($r, 'nurse') || str_contains($r, 'midwife')) return 'bg-teal-100 text-teal-700 border border-teal-200';
        if (str_contains($r, 'head') || str_contains($r, 'director') || str_contains($r, 'lead')) return 'bg-indigo-100 text-indigo-700 border border-indigo-200';
        if (str_contains($r, 'health officer') || str_contains($r, 'officer')) return 'bg-amber-100 text-amber-700 border border-amber-200';
        if (str_contains($r, 'nutrition')) return 'bg-lime-100 text-lime-700 border border-lime-200';
        if (str_contains($r, 'pharmacist')) return 'bg-rose-100 text-rose-700 border border-rose-200';
        if (str_contains($r, 'sanitation') || str_contains($r, 'inspector') || str_contains($r, 'clerk') || str_contains($r, 'staff')) return 'bg-sky-100 text-sky-700 border border-sky-200';
        if (str_contains($r, 'citizen') || str_contains($r, 'patient')) return 'bg-blue-100 text-blue-700 border border-blue-200';
        return 'bg-slate-100 text-slate-700 border border-slate-200';
    }
}

// Sort employees: CURRENT LOGGED-IN USER ALWAYS AT THE TOP, followed by Organizational Hierarchy
usort($users, function($a, $b) use ($currentUserId, $currentEmployeeId) {
    $isCurrentUserA = ($currentUserId > 0 && (int)($a['id'] ?? 0) === $currentUserId) ||
                      (!empty($currentEmployeeId) && ($a['employee_id'] ?? '') === $currentEmployeeId) ||
                      (!empty($currentEmployeeId) && ($a['username'] ?? '') === $currentEmployeeId);

    $isCurrentUserB = ($currentUserId > 0 && (int)($b['id'] ?? 0) === $currentUserId) ||
                      (!empty($currentEmployeeId) && ($b['employee_id'] ?? '') === $currentEmployeeId) ||
                      (!empty($currentEmployeeId) && ($b['username'] ?? '') === $currentEmployeeId);

    if ($isCurrentUserA && !$isCurrentUserB) return -1;
    if (!$isCurrentUserA && $isCurrentUserB) return 1;

    $getRoleRank = function($user) {
        $pos = strtolower(trim($user['role_description'] ?? ''));
        $cat = strtolower(trim($user['role'] ?? ''));
        $combined = strtolower(trim($pos . ' ' . $cat));

        // Rank 1: System Admin / Administrator
        if (str_contains($combined, 'admin') || str_contains($combined, 'administrator')) return 1;

        // Rank 2: Directors, Department Heads, Coordinators (Grace Mendoza - Immunization Coordinator, James Rivera - Surveillance Coordinator, Directors)
        if (str_contains($pos, 'director') || str_contains($pos, 'coordinator') || str_contains($pos, 'head') ||
            (empty($pos) && (str_contains($cat, 'director') || str_contains($cat, 'coordinator')))) return 2;

        // Rank 3: Officers & Doctors/Dentists (Sofia Lim - Surveillance Officer, Ramon Flores - Wastewater Officer, Health Officers, Doctors)
        if (str_contains($pos, 'officer') || str_contains($pos, 'doctor') || str_contains($pos, 'physician') || str_contains($pos, 'dentist') ||
            (empty($pos) && str_contains($cat, 'officer'))) return 3;

        // Rank 4: Midwives, Nurses, Nutritionists, Pharmacists, Medical Practitioners (Sarah Cruz - Midwife)
        if (str_contains($pos, 'midwife') || str_contains($pos, 'nurse') || str_contains($pos, 'nutrition') || str_contains($pos, 'pharmacist') || str_contains($pos, 'practitioner') ||
            (empty($pos) && (str_contains($cat, 'nurse') || str_contains($cat, 'midwife')))) return 4;

        // Rank 5: Staff, Assistants, Inspectors, Clerks, Subordinates
        return 5;
    };

    return $getRoleRank($a) - $getRoleRank($b);
});

$roles = [];
try {
    $rawRoles = $roleModel->all();
    if (!$isSystemAdmin && !empty($userDept)) {
        $roles = array_values(array_filter($rawRoles, function($r) use ($userDept) {
            return getDepartmentResolver()->isRoleInDepartment($r['name'], $userDept);
        }));
    } else {
        $roles = $rawRoles;
    }
} catch (Throwable $e) {
    error_log('User Management — roles fetch error: ' . $e->getMessage());
    $roles = [];
}
$allRoles = !empty($rawRoles) ? $rawRoles : $roles;

$activityLogs = [];
try {
    $rawLogs = $logModel->all(['limit' => 100]);
    if (is_array($rawLogs)) {
        $activityLogs = array_values(array_filter($rawLogs, function($log) {
            $module = strtolower($log['module'] ?? '');
            $action = strtolower($log['action'] ?? '');
            return (str_contains($module, 'user management') || str_contains($action, 'user') || str_contains($action, 'employee') || str_contains($action, 'permission') || str_contains($action, 'role') || str_contains($action, 'status'))
                && !str_contains($action, 'logged in') 
                && !str_contains($action, 'logged out');
        }));
        $activityLogs = array_slice($activityLogs, 0, 20);
    }
} catch (Throwable $e) {
    error_log('User Management — logs fetch error: ' . $e->getMessage());
    $activityLogs = [];
}

// --- Statistics -----------------------------------------------------------
$totalUsers = count($users);
$activeUsers = count(array_filter($users, fn($u) => ($u['status'] ?? 'Active') === 'Active'));
$inactiveUsers = count(array_filter($users, fn($u) => ($u['status'] ?? '') === 'Inactive'));
$suspendedUsers = count(array_filter($users, fn($u) => ($u['status'] ?? '') === 'Suspended'));

// --- Filter Department Options --------------------------------------------
$canonicalDepartments = [
    'Health Center Services',
    'Sanitation Permits',
    'Immunization & Nutrition',
    'Wastewater Services',
    'Health Surveillance',
    'Administration'
];

$filterDepartmentOptions = [];
if (!$isSystemAdmin && !empty($userDept)) {
    $filterDepartmentOptions = [$userDept];
} else {
    $filterDepartmentOptions = $canonicalDepartments;
    foreach ($users as $u) {
        $d = trim($u['department'] ?? '');
        if ($d !== '') {
            $norm = getDepartmentResolver()->normalizeDepartmentName($d);
            $found = false;
            foreach ($canonicalDepartments as $cDept) {
                if (getDepartmentResolver()->normalizeDepartmentName($cDept) === $norm) {
                    $found = true;
                    break;
                }
            }
            if (!$found && !in_array($d, $filterDepartmentOptions, true)) {
                $filterDepartmentOptions[] = $d;
            }
        }
    }
}

$title = 'User Management';
?>

<!-- ============================================================ -->
<!-- 2. HTML + PHP EMBEDDED + Tailwind CSS                       -->
<!-- ============================================================ -->

<div class="flex-1 px-6 pt-[26px] pb-20 mb-10 flex flex-col min-h-0 overflow-hidden">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <h2 class="text-2xl font-black text-slate-900 tracking-tight">User Management</h2>
                <span id="kpiHeaderUserBadge" class="px-3 py-1 bg-brand-light text-brand-dark rounded-full text-xs font-bold flex items-center gap-1">
                    <i class="fa-solid fa-users-cog"></i> <?php echo $totalUsers; ?> Users
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">User registration, role assignment, permission management & activity monitoring</p>
        </div>
        <div class="flex gap-3 flex-wrap">
            <button onclick="openModal('addUserModal')" class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-user-plus text-xs"></i> Add New User
            </button>
        </div>
    </div>

    <?php if (!$isSystemAdmin): ?>
    <!-- Departmental Scope Banner -->
    <div class="mb-6 bg-blue-50/80 border border-blue-200/80 rounded-2xl p-4 flex items-center justify-between shadow-sm">
        <div class="flex items-center space-x-3">
            <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-sm">
                <i class="fa-solid fa-building-user"></i>
            </div>
            <div>
                <h4 class="text-xs font-bold text-blue-900 uppercase tracking-wider">Department Scope Active</h4>
                <p class="text-xs text-blue-700 mt-0.5">Filtered to employees and position roles within <strong class="font-semibold"><?= htmlspecialchars($userDept) ?></strong>.</p>
            </div>
        </div>
        <span class="px-3 py-1 bg-blue-200/60 text-blue-800 text-[11px] font-bold rounded-full">
            <?= htmlspecialchars($userDept) ?>
        </span>
    </div>
    <?php endif; ?>

    <!-- ============================================================ -->
    <!-- KPI CARDS - User Overview                                 -->
    <!-- ============================================================ -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <!-- Card 1: Total Users -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-blue-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                        <i class="fa-solid fa-users text-lg"></i>
                    </div>
                    <div>
                        <p id="kpiTotalUsers" class="text-2xl font-black text-slate-900"><?php echo $totalUsers; ?></p>
                        <p class="text-xs font-medium text-slate-500">Total Users</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span id="kpiSubActive" class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><?php echo $activeUsers; ?> Active</span>
                    <span id="kpiSubInactive" class="text-[10px] text-slate-400"><?php echo $inactiveUsers; ?> Inactive</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Active Users -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-emerald-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-emerald-200">
                        <i class="fa-solid fa-user-check text-lg"></i>
                    </div>
                    <div>
                        <p id="kpiActiveUsers" class="text-2xl font-black text-emerald-600"><?php echo $activeUsers; ?></p>
                        <p class="text-xs font-medium text-slate-500">Active Users</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>Online</span>
                    <span id="kpiActivePercent" class="text-[10px] text-slate-400"><?php echo round(($activeUsers / ($totalUsers ?: 1)) * 100); ?>% of total</span>
                </div>
            </div>
        </div>

        <!-- Card 3: User Types -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-purple-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-purple-200">
                        <i class="fa-solid fa-layer-group text-lg"></i>
                    </div>
                    <div>
                        <p id="kpiTotalRoles" class="text-2xl font-black text-purple-600">4</p>
                        <p class="text-xs font-medium text-slate-500">User Types</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-purple-100 text-purple-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-key mr-1" aria-hidden="true"></i>Standardized</span>
                    <span class="text-[10px] text-slate-400">System Admin • Admin • Other Staff • Staff</span>
                </div>
            </div>
        </div>

        <!-- Card 4: Recent Activity -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-amber-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-amber-200">
                        <i class="fa-solid fa-clock text-lg"></i>
                    </div>
                    <div>
                        <p id="kpiTotalActivities" class="text-2xl font-black text-amber-600"><?php echo count($activityLogs); ?></p>
                        <p class="text-xs font-medium text-slate-500">Activities</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-amber-100 text-amber-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-chart-column mr-1" aria-hidden="true"></i>Today</span>
                    <span class="text-[10px] text-slate-400">Last 24 hours</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- USER REGISTRATION - Users Table                           -->
    <!-- ============================================================ -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden mb-6">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-user-plus text-brand-medium"></i>
                User Registration
                <span class="text-xs font-normal text-slate-400">(<span id="registeredCount"><?php echo $totalUsers; ?></span> registered)</span>
            </h3>
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-[210px]">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" id="userSearchInput" onkeyup="filterUsers()" placeholder="Search ID, name, email..." class="pl-8 pr-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none w-full shadow-2xs transition">
                </div>
                <select id="userTypeFilter" onchange="filterUsers()" class="px-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                    <option value="all">All User Types</option>
                    <option value="System Admin">System Admin</option>
                    <option value="Admin">Admin (Dept. Head)</option>
                    <option value="Other Staff">Other Staff (Licensed)</option>
                    <option value="Staff">Staff (Operational)</option>
                </select>
                <select id="departmentFilter" onchange="filterUsers()" class="px-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                    <option value="all">All Departments</option>
                    <?php foreach ($filterDepartmentOptions as $deptOpt): ?>
                    <option value="<?php echo htmlspecialchars($deptOpt, ENT_QUOTES); ?>"><?php echo htmlspecialchars($deptOpt, ENT_QUOTES); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="statusFilter" onchange="filterUsers()" class="px-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                    <option value="all">All Status</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Suspended">Suspended</option>
                </select>
                <button onclick="openModal('addUserModal')" class="px-3 py-1.5 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-xs font-semibold flex items-center gap-1.5">
                    <i class="fa-solid fa-plus"></i> Add User
                </button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">User</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Employee ID</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Department</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">User Type</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Position</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Last Login</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody id="usersTableBody">
                    <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-slate-400 text-sm">No users registered yet.</td>
                    </tr>
                    <?php endif; ?>
                    <?php foreach ($users as $user): 
                        $isCurrentUser = ($currentUserId > 0 && (int)($user['id'] ?? 0) === $currentUserId) ||
                                         (!empty($currentEmployeeId) && ($user['employee_id'] ?? '') === $currentEmployeeId) ||
                                         (!empty($currentEmployeeId) && ($user['username'] ?? '') === $currentEmployeeId);
                        $userTier = function_exists('get_user_tier')
                            ? get_user_tier($user['role'] ?? '', $user['role_description'] ?? '')
                            : 'Staff';
                        $userPosition = function_exists('format_lgu_position')
                            ? format_lgu_position($user['role'] ?? '', $user['role_description'] ?? '')
                            : ($user['role_description'] ?: ($user['role'] ?? 'Staff'));
                        $tierBadgeClass = function_exists('get_user_tier_badge_class')
                            ? get_user_tier_badge_class($userTier)
                            : getRoleBadgeStyle($user['role'] ?? '');
                    ?>
                    <tr class="border-b border-slate-100 hover:bg-slate-50 transition user-row"
                        data-id="<?php echo (int) $user['id']; ?>"
                        data-roleid="<?php echo (int) ($user['role_id'] ?? 0); ?>"
                        data-employeeid="<?php echo htmlspecialchars($user['employee_id'] ?? '', ENT_QUOTES); ?>"
                        data-role="<?php echo htmlspecialchars($user['role'] ?? '', ENT_QUOTES); ?>"
                        data-usertype="<?php echo htmlspecialchars($userTier, ENT_QUOTES); ?>"
                        data-status="<?php echo htmlspecialchars($user['status'] ?? 'Active', ENT_QUOTES); ?>"
                        data-fullname="<?php echo htmlspecialchars($user['full_name'] ?? '', ENT_QUOTES); ?>"
                        data-username="<?php echo htmlspecialchars($user['username'] ?? '', ENT_QUOTES); ?>"
                        data-email="<?php echo htmlspecialchars($user['email'] ?? '', ENT_QUOTES); ?>"
                        data-department="<?php echo htmlspecialchars($user['department'] ?? '', ENT_QUOTES); ?>"
                        data-roledescription="<?php echo htmlspecialchars($userPosition, ENT_QUOTES); ?>">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-brand-light flex items-center justify-center text-brand-dark font-bold text-xs">
                                    <?php echo htmlspecialchars($user['initials'] ?? strtoupper(substr($user['full_name'] ?? '?', 0, 1)), ENT_QUOTES); ?>
                                </div>
                                <div>
                                    <span class="font-medium text-slate-800"><?php echo htmlspecialchars($user['full_name'] ?? '', ENT_QUOTES); ?></span>
                                    <span class="text-xs text-slate-400 block"><?php echo htmlspecialchars($user['email'] ?? '', ENT_QUOTES); ?></span>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-slate-600 text-sm font-semibold font-mono text-xs"><?php echo htmlspecialchars($user['employee_id'] ?? $user['username'] ?? '—', ENT_QUOTES); ?></td>
                        <td class="px-4 py-3 text-slate-600 text-sm font-medium"><?php echo htmlspecialchars($user['department'] ?? '—', ENT_QUOTES); ?></td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 <?php echo $tierBadgeClass; ?> rounded-full text-xs font-semibold">
                                <?php echo htmlspecialchars($userTier, ENT_QUOTES); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-600 text-sm font-medium"><?php echo htmlspecialchars($userPosition, ENT_QUOTES); ?></td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 <?php echo ($user['status'] ?? 'Active') === 'Active' ? 'bg-emerald-100 text-emerald-700' : (($user['status'] ?? '') === 'Inactive' ? 'bg-slate-100 text-slate-700' : 'bg-red-100 text-red-700'); ?> rounded-full text-xs font-semibold">
                                <?php echo htmlspecialchars($user['status'] ?? 'Active', ENT_QUOTES); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-500 text-xs"><?php echo !empty($user['last_login']) ? format_ph_datetime($user['last_login']) : 'Never'; ?></td>
                        <td class="px-4 py-3">
                            <?php if ($isCurrentUser): ?>
                            <span class="px-2.5 py-1 bg-slate-100 text-slate-500 rounded-lg text-xs font-medium border border-slate-200 inline-flex items-center gap-1.5" title="You cannot edit or delete your logged-in account">
                                <i class="fa-solid fa-user-shield text-brand-medium"></i> You (Current User)
                            </span>
                            <?php else: ?>
                            <div class="flex gap-1">
                                <button onclick="editUser(<?php echo (int) $user['id']; ?>)" class="text-brand-dark hover:text-brand-medium text-xs font-medium transition px-2 py-1 hover:bg-brand-light rounded" title="Edit User">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <button onclick="managePermissions(<?php echo (int) $user['id']; ?>)" class="text-purple-600 hover:text-purple-800 text-xs font-medium transition px-2 py-1 hover:bg-purple-50 rounded" title="Permissions">
                                    <i class="fa-solid fa-key"></i>
                                </button>
                                <button onclick="setUserStatus(<?php echo (int) $user['id']; ?>)" class="text-amber-600 hover:text-amber-800 text-xs font-medium transition px-2 py-1 hover:bg-amber-50 rounded" title="Set Status">
                                    <i class="fa-solid fa-sliders"></i>
                                </button>
                                <?php if ($isSystemAdmin): 
                                    $isUserActive = strcasecmp($user['status'] ?? 'Active', 'Active') === 0;
                                ?>
                                <button onclick="deleteUser(<?php echo (int) $user['id']; ?>)" class="text-red-500 hover:text-red-700 text-xs font-medium transition px-2 py-1 hover:bg-red-50 rounded" title="<?php echo $isUserActive ? 'Cannot delete active user (Must be set to Inactive first)' : 'Delete User'; ?>">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                                <?php endif; ?>
                            </div>

                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- USER ACTIVITY LOG (Visible only for 5 Heads and Admin)       -->
    <!-- ============================================================ -->
    <?php if ($isSystemAdmin || $isDeptHead): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-brand-medium"></i>
                User Activity Logs
                <span class="text-xs font-normal text-slate-400">(<span id="activityCount"><?php echo count($activityLogs); ?></span> activities)</span>
            </h3>
            <div class="flex items-center gap-2">
                <button onclick="filterActivity('all')" class="filter-btn-activity active px-3 py-1 text-xs font-semibold rounded-full bg-brand-dark text-white hover:bg-brand-medium transition" id="act-all">All</button>
                <button onclick="filterActivity('Success')" class="filter-btn-activity px-3 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700 hover:bg-emerald-200 transition" id="act-success">Success</button>
                <button onclick="filterActivity('Failed')" class="filter-btn-activity px-3 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700 hover:bg-red-200 transition" id="act-failed">Failed</button>
                <?php if ($isSystemAdmin): ?>
                <button onclick="openClearLogsModal()" class="text-xs text-red-500 hover:text-red-700 transition font-semibold flex items-center gap-1">
                    <i class="fa-solid fa-trash-can text-[10px]"></i> Clear logs
                </button>
                <?php endif; ?>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">User</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">User Type</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Action</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Timestamp</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">IP &amp; Device</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody id="activityTableBody">
                    <?php if (empty($activityLogs)): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-400 text-sm"><?php echo $isSystemAdmin ? 'No user management or permission activity recorded yet.' : 'No subordinate staff activity recorded yet under your department.'; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php foreach ($activityLogs as $log): 
                        $rawLogRole = $log['role'] ?? $log['role_name'] ?? 'Staff';
                        $logUserTier = function_exists('get_user_tier') ? get_user_tier($rawLogRole, $rawLogRole) : $rawLogRole;
                        $logPos = function_exists('format_lgu_position') ? format_lgu_position($rawLogRole, $rawLogRole) : $rawLogRole;
                        $logTierBadge = function_exists('get_user_tier_badge_class') ? get_user_tier_badge_class($logUserTier) : getRoleBadgeStyle($rawLogRole);
                        $deviceStr = $log['device'] ?? 'Desktop • Chrome 126 (Windows 11)';
                    ?>
                    <tr class="border-b border-slate-100 hover:bg-slate-50 transition activity-row" data-status="<?php echo htmlspecialchars($log['status'] ?? 'Success', ENT_QUOTES); ?>">
                        <td class="px-4 py-3 font-medium text-slate-700"><?php echo htmlspecialchars($log['user_name'] ?? 'System', ENT_QUOTES); ?></td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 <?php echo $logTierBadge; ?> rounded-full text-xs font-semibold" title="<?php echo htmlspecialchars($logPos, ENT_QUOTES); ?>">
                                <?php echo htmlspecialchars($logUserTier, ENT_QUOTES); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-600 text-sm font-medium"><?php echo htmlspecialchars($log['action'] ?? '', ENT_QUOTES); ?></td>
                        <td class="px-4 py-3 text-slate-500 text-xs"><?php echo !empty($log['created_at']) ? format_ph_datetime($log['created_at']) : '—'; ?></td>
                        <td class="px-4 py-3 text-xs">
                            <span class="font-mono font-semibold text-slate-700 block"><?php echo htmlspecialchars($log['ip_address'] ?? '127.0.0.1', ENT_QUOTES); ?></span>
                            <span class="text-[10px] text-slate-400 block mt-0.5"><i class="fas fa-desktop text-[8px] mr-1"></i><?php echo htmlspecialchars($deviceStr, ENT_QUOTES); ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 <?php echo ($log['status'] ?? 'Success') === 'Success' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'; ?> rounded-full text-xs font-semibold">
                                <?php echo htmlspecialchars($log['status'] ?? 'Success', ENT_QUOTES); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ============================================================ -->
<!-- ADD USER MODAL                                             -->
<!-- ============================================================ -->
<div id="addUserModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900 flex items-center gap-2" id="userModalTitle">
                <i class="fa-solid fa-user-plus text-brand-medium"></i>
                Register New User
            </h3>
            <button onclick="closeModal('addUserModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-6">
            <form id="userForm" onsubmit="submitUserForm(event)">
                <input type="hidden" id="userId" value="">
                <div class="space-y-4">
                    <div id="userFormError" class="hidden text-xs text-red-600 bg-red-50 border border-red-100 rounded-lg px-3 py-2"></div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Full Name</label>
                        <input type="text" id="fullName" name="full_name" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none" placeholder="Enter full name" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1 flex items-center justify-between">
                            <span>Employee ID</span>
                            <span class="text-[10px] text-brand-medium font-normal bg-brand-medium/10 px-1.5 py-0.5 rounded"><i class="fa-solid fa-wand-magic-sparkles mr-1"></i>Auto-Generated</span>
                        </label>
                        <input type="text" id="username" name="username" readonly class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-slate-100 text-slate-700 font-medium cursor-not-allowed outline-none select-none" placeholder="Auto-generated upon selection" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Email</label>
                        <input type="email" id="email" name="email" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none" placeholder="Enter email address">
                    </div>
                    <div id="passwordField">
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Password</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none" placeholder="Create password">
                        <p class="text-[10px] text-slate-400 mt-1">Min. 8 characters, one uppercase letter, one number.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Department</label>
                        <?php if (!$isSystemAdmin && !empty($userDept)): ?>
                        <input type="hidden" name="department" value="<?php echo htmlspecialchars($userDept, ENT_QUOTES); ?>">
                        <select id="department" disabled class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-slate-100 text-slate-700 font-medium cursor-not-allowed outline-none select-none">
                            <option value="<?php echo htmlspecialchars($userDept, ENT_QUOTES); ?>" selected><?php echo htmlspecialchars($userDept, ENT_QUOTES); ?></option>
                        </select>
                        <?php else: ?>
                        <select id="department" name="department" onchange="onDepartmentChange(this.value)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none" required>
                            <option value="">Select Department</option>
                            <option value="Health Center Services">Health Center Services</option>
                            <option value="Sanitation Permits">Sanitation Permits</option>
                            <option value="Immunization & Nutrition">Immunization & Nutrition</option>
                            <option value="Wastewater Services">Wastewater Services</option>
                            <option value="Health Surveillance">Health Surveillance</option>
                        </select>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">User Type &amp; Role Group</label>
                        <select id="roleId" name="role" onchange="onRoleChange(this.value)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none" required>
                            <option value="">Select User Type &amp; Role Group</option>
                            <?php 
                            $primaryCategories = getDepartmentResolver()->getPrimaryRoleCategoriesForDepartment($userDept, $isSystemAdmin);
                            foreach ($primaryCategories as $catRole): 
                                if ($catRole === 'System Admin') continue;
                                $catTier = function_exists('get_user_tier') ? get_user_tier($catRole, $catRole) : 'Staff';
                            ?>
                            <option value="<?php echo htmlspecialchars($catRole, ENT_QUOTES); ?>"><?php echo htmlspecialchars($catTier . ' — ' . $catRole, ENT_QUOTES); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Position</label>
                        <select id="roleDescription" name="role_description" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                            <option value="">Select Position</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Status</label>
                        <select id="status" name="status" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="Suspended">Suspended</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-4 border-t border-slate-100 mt-4">
                    <button type="button" onclick="closeModal('addUserModal')" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">
                        Cancel
                    </button>
                    <button type="submit" id="userFormSubmit" class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold">
                        <i class="fa-solid fa-save mr-1.5"></i> Register User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- CONFIRM USER ACTION MODAL (CREATE & UPDATE CONFIRMATION)      -->
<!-- ============================================================ -->
<div id="confirmUserActionModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[60] items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden transform transition-all border border-slate-100">
        <!-- Header -->
        <div class="px-6 py-5 border-b border-slate-200 bg-gradient-to-r from-brand-light/30 to-white flex items-center justify-between">
            <h3 class="font-bold text-slate-800 text-base flex items-center gap-2" id="confirmUserModalTitle">
                <i class="fa-solid fa-circle-question text-brand-dark"></i>
                Confirm User Registration
            </h3>
            <button type="button" onclick="closeModal('confirmUserActionModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <!-- Body -->
        <div class="p-6 space-y-4">
            <p class="text-xs text-slate-500" id="confirmUserModalPrompt">
                Please review the details below before saving this user to the system:
            </p>
            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-4 space-y-2.5 text-xs">
                <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium">Full Name:</span>
                    <span class="font-bold text-slate-800" id="confirmSummaryName">—</span>
                </div>
                <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium">Employee ID:</span>
                    <span class="font-mono font-semibold text-brand-dark" id="confirmSummaryUsername">—</span>
                </div>
                <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium">Department:</span>
                    <span class="font-semibold text-slate-700" id="confirmSummaryDept">—</span>
                </div>
                <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium">Primary Role:</span>
                    <span class="px-2 py-0.5 bg-slate-200/70 text-slate-700 font-semibold rounded-md" id="confirmSummaryRole">—</span>
                </div>
                <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium">Position:</span>
                    <span class="font-semibold text-slate-700" id="confirmSummaryDesc">—</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-500 font-medium">Status:</span>
                    <span id="confirmSummaryStatus" class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-emerald-100 text-emerald-700">Active</span>
                </div>
            </div>
            <div class="p-3 bg-amber-50 border border-amber-200/70 rounded-xl flex items-start gap-2.5">
                <i class="fa-solid fa-shield-halved text-amber-500 text-sm mt-0.5"></i>
                <p class="text-[11px] text-amber-800 leading-relaxed" id="confirmUserModalWarning">
                    This account will immediately be granted access rights and permissions corresponding to the selected municipal role.
                </p>
            </div>
        </div>
        <!-- Footer -->
        <div class="px-6 py-4 flex items-center justify-end gap-2 bg-slate-50 border-t border-slate-200">
            <button type="button" onclick="closeModal('confirmUserActionModal')" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-100 transition text-xs font-semibold cursor-pointer">
                Back to Form
            </button>
            <button type="button" id="confirmUserActionBtn" onclick="executeUserFormSubmit()" class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-xs font-semibold shadow-sm flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-check"></i> <span id="confirmUserActionBtnText">Confirm & Register</span>
            </button>
        </div>
    </div>
</div>

<!-- DEDICATED MANAGE PERMISSIONS MODAL -->
<div id="manageUserPermissionsModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <select id="permissionRoleSelect" class="hidden" aria-hidden="true" tabindex="-1">
        <?php foreach ($allRoles as $roleOpt): ?>
        <option value="<?php echo (int) $roleOpt['id']; ?>"><?php echo htmlspecialchars($roleOpt['name'], ENT_QUOTES); ?></option>
        <?php endforeach; ?>
    </select>
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/80">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-key text-lg"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-base" id="permModalTitle">Manage Permissions</h3>
                    <p class="text-xs text-slate-500" id="permModalSub">Configure access rights and module privileges</p>
                </div>
            </div>
            <button onclick="closeModal('manageUserPermissionsModal')" class="w-8 h-8 rounded-lg hover:bg-slate-200/60 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Modal Body (Scrollable Permission Matrix) -->
        <div class="p-6 overflow-y-auto flex-1 space-y-5" id="permModalBody">
            <div class="flex items-center justify-center py-12 text-slate-400 text-sm">
                <i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading permissions matrix...
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-6 py-4 bg-slate-50/90 border-t border-slate-100 flex items-center justify-between">
            <span class="text-xs text-slate-400 font-medium"><?php echo $isSystemAdmin ? 'Toggle permissions and click Save Changes' : 'Configure department and main controls permissions, then click Save Permissions'; ?></span>
            <div class="flex gap-2">
                <button type="button" onclick="closeModal('manageUserPermissionsModal')" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-xs font-semibold">
                    Cancel
                </button>
                <button type="button" id="saveUserPermsModalBtn" onclick="submitModalPermissions()" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg transition text-xs font-semibold shadow-sm flex items-center gap-1.5">
                    <i class="fa-solid fa-check text-xs"></i> Save Permissions
                </button>
            </div>
        </div>
    </div>
</div>

<!-- DANGEROUS PERMISSION ACTION CONFIRMATION MODAL -->
<div id="confirmDangerousPermissionModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[60] items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden transform transition-all border border-slate-100">
        <!-- Header -->
        <div class="px-6 py-5 border-b border-rose-100 bg-gradient-to-r from-rose-50/80 via-white to-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg font-bold shadow-xs">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-800 text-base" id="dangerousPermModalTitle">Dangerous Action Warning</h3>
                    <p class="text-[11px] text-slate-400">Security privilege & access modification</p>
                </div>
            </div>
            <button type="button" onclick="closeModal('confirmDangerousPermissionModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <!-- Body -->
        <div class="p-6 space-y-4">
            <div class="p-3.5 bg-rose-50/90 border border-rose-200/80 rounded-xl flex items-start gap-3">
                <i class="fa-solid fa-shield-halved text-rose-600 text-base mt-0.5 shrink-0"></i>
                <div class="space-y-1">
                    <h4 class="text-xs font-bold text-rose-900">Sensitive System Privilege Action</h4>
                    <p class="text-[11px] text-rose-700 leading-relaxed">
                        Modifying permissions alters system security and operational access boundaries. Any changes will take effect immediately for all accounts assigned to this role.
                    </p>
                </div>
            </div>

            <p class="text-xs text-slate-500">
                Please verify the role permissions before applying these changes:
            </p>

            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-4 space-y-2.5 text-xs">
                <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium">Target User:</span>
                    <span class="font-bold text-slate-800" id="confirmDangerousPermUser">—</span>
                </div>
                <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium">Assigned Role:</span>
                    <span class="px-2 py-0.5 bg-purple-100 text-purple-700 font-semibold rounded-md text-[11px]" id="confirmDangerousPermRole">—</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-500 font-medium">Selected Privileges:</span>
                    <span class="font-bold text-slate-700" id="confirmDangerousPermCount">0 permissions</span>
                </div>
            </div>

            <p class="text-[11px] text-slate-400 italic">
                Are you sure you want to proceed? Click <strong>Continue</strong> to apply changes or <strong>Cancel</strong> to review.
            </p>
        </div>
        <!-- Footer -->
        <div class="px-6 py-4 flex items-center justify-end gap-2 bg-slate-50 border-t border-slate-200">
            <button type="button" onclick="closeModal('confirmDangerousPermissionModal')" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-100 transition text-xs font-semibold cursor-pointer">
                Cancel
            </button>
            <button type="button" id="confirmDangerousPermContinueBtn" onclick="executeModalPermissionsSubmit()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg transition text-xs font-semibold shadow-sm flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-arrow-right text-xs"></i> <span id="confirmDangerousPermContinueBtnText">Continue</span>
            </button>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- SET USER STATUS MODAL (3-STATE STATUS PICKER)               -->
<!-- ============================================================ -->
<div id="setStatusModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-sm w-full mx-4 p-6">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <h3 class="font-bold text-slate-900 text-base flex items-center gap-2">
                <i class="fa-solid fa-sliders text-brand-medium"></i>
                Set User Status
            </h3>
            <button onclick="closeModal('setStatusModal')" class="w-7 h-7 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
        <p id="setStatusUserName" class="text-sm font-semibold text-slate-700 mb-5"></p>
        <input type="hidden" id="setStatusUserId">
        <div class="grid grid-cols-3 gap-2.5 mb-6">
            <button type="button" onclick="applyStatus('Active')"
                    class="py-3 px-2 rounded-xl border-2 border-emerald-300 bg-emerald-50 text-emerald-800 font-bold text-xs hover:bg-emerald-100 transition flex flex-col items-center gap-1.5 shadow-2xs">
                <span class="text-lg"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                <span>Active</span>
            </button>
            <button type="button" onclick="applyStatus('Inactive')"
                    class="py-3 px-2 rounded-xl border-2 border-slate-300 bg-slate-50 text-slate-700 font-bold text-xs hover:bg-slate-100 transition flex flex-col items-center gap-1.5 shadow-2xs">
                <span class="text-lg"><i class="fa-solid fa-circle-pause" aria-hidden="true"></i></span>
                <span>Inactive</span>
            </button>
            <button type="button" onclick="applyStatus('Suspended')"
                    class="py-3 px-2 rounded-xl border-2 border-red-300 bg-red-50 text-red-800 font-bold text-xs hover:bg-red-100 transition flex flex-col items-center gap-1.5 shadow-2xs">
                <span class="text-lg"><i class="fa-solid fa-ban" aria-hidden="true"></i></span>
                <span>Suspended</span>
            </button>
        </div>
        <div class="flex justify-end">
            <button type="button" onclick="closeModal('setStatusModal')"
                    class="px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition">Cancel</button>
        </div>
    </div>
</div>

<script>
    function getUserTierJS(roleName, roleDesc = '') {
        const combined = ((roleName || '') + ' ' + (roleDesc || '')).toLowerCase().trim();
        if (combined.includes('system admin') || combined.includes('system administrator') || combined === 'admin') {
            return 'System Admin';
        }
        if (
            combined.includes('director') ||
            combined.includes('coordinator') ||
            combined.includes('immunization lead') ||
            combined.includes('wastewater lead') ||
            combined.includes('wastewater officer') ||
            combined.includes('surveillance lead')
        ) {
            return 'Admin';
        }
        if (
            combined.includes('doctor') ||
            combined.includes('physician') ||
            combined.includes('dentist') ||
            combined.includes('nurse') ||
            combined.includes('midwife') ||
            combined.includes('nutritionist') ||
            combined.includes('medical practitioner') ||
            combined.includes('laboratory technician') ||
            combined.includes('pharmacist')
        ) {
            return 'Other Staff';
        }
        return 'Staff';
    }

    function getUserTierBadgeColorJS(tier) {
        switch (tier) {
            case 'System Admin':
                return 'bg-purple-100 text-purple-700 border border-purple-200';
            case 'Admin':
                return 'bg-indigo-100 text-indigo-700 border border-indigo-200';
            case 'Other Staff':
                return 'bg-emerald-100 text-emerald-700 border border-emerald-200';
            default:
                return 'bg-sky-100 text-sky-700 border border-sky-200';
        }
    }

    function getRoleBadgeColor(roleName, roleDesc = '') {
        return getUserTierBadgeColorJS(getUserTierJS(roleName, roleDesc));
    }

    // ============================================================
    // FILTER USERS (Search + User Type + Department + Status)
    // ============================================================
    function normalizeDepartment(d) {
        d = (d || '').toLowerCase().trim();
        if (d === 'health center' || d === 'health center services' || d === 'health_center') return 'health center services';
        if (d === 'sanitation' || d === 'sanitation permits') return 'sanitation permits';
        if (d === 'immunization' || d === 'nutrition' || d === 'immunization & nutrition') return 'immunization & nutrition';
        if (d === 'wastewater' || d === 'wastewater services') return 'wastewater services';
        if (d === 'surveillance' || d === 'health surveillance') return 'health surveillance';
        if (d === 'admin' || d === 'administration') return 'administration';
        return d;
    }

    function filterUsers() {
        const searchQuery = (document.getElementById('userSearchInput')?.value || '').toLowerCase().trim();
        const userTypeFilter = (document.getElementById('userTypeFilter')?.value || 'all').trim();
        const deptFilter = (document.getElementById('departmentFilter')?.value || document.getElementById('roleFilter')?.value || '').toLowerCase().trim();
        const statusFilter = (document.getElementById('statusFilter')?.value || '').trim();
        
        const rows = document.querySelectorAll('.user-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const employeeId = (row.dataset.employeeid || '').toLowerCase().trim();
            const fullName = (row.dataset.fullname || '').toLowerCase().trim();
            const username = (row.dataset.username || '').toLowerCase().trim();
            const email = (row.dataset.email || '').toLowerCase().trim();
            const department = (row.dataset.department || '').toLowerCase().trim();
            const role = (row.dataset.role || '').toLowerCase().trim();
            const userType = (row.dataset.usertype || '').trim();
            const roleDesc = (row.dataset.roledescription || '').toLowerCase().trim();
            const status = (row.dataset.status || '').trim();
            
            let show = true;

            // 1. Live Search Filter (matches Employee ID, Name, Username, Email, Department, User Type, Position)
            if (searchQuery !== '') {
                const matchEmpId = employeeId.includes(searchQuery);
                const matchName  = fullName.includes(searchQuery);
                const matchUser  = username.includes(searchQuery);
                const matchEmail = email.includes(searchQuery);
                const matchDept  = department.includes(searchQuery);
                const matchRole  = role.includes(searchQuery) || userType.toLowerCase().includes(searchQuery);
                const matchDesc  = roleDesc.includes(searchQuery);

                if (!matchEmpId && !matchName && !matchUser && !matchEmail && !matchDept && !matchRole && !matchDesc) {
                    show = false;
                }
            }

            // 1b. User Type Filter
            if (userTypeFilter !== 'all' && userTypeFilter !== '') {
                if (userType.toLowerCase() !== userTypeFilter.toLowerCase()) {
                    show = false;
                }
            }

            // 2. Department Filter
            if (deptFilter !== 'all' && deptFilter !== '') {
                const normDept = normalizeDepartment(department);
                const normFilter = normalizeDepartment(deptFilter);
                const matchDept = department === deptFilter ||
                                  department.includes(deptFilter) ||
                                  deptFilter.includes(department) ||
                                  normDept === normFilter ||
                                  normDept.includes(normFilter) ||
                                  normFilter.includes(normDept);
                if (!matchDept) {
                    show = false;
                }
            }

            // 3. Status Filter
            if (statusFilter !== 'all' && status !== statusFilter) {
                show = false;
            }
            
            row.style.display = show ? 'table-row' : 'none';
            if (show) visibleCount++;
        });

        // Update count display badge
        const registeredCountEl = document.getElementById('registeredCount');
        if (registeredCountEl) {
            registeredCountEl.textContent = visibleCount;
        }
    }

    // ============================================================
    // FILTER ACTIVITY
    // ============================================================
    function filterActivity(status) {
        document.querySelectorAll('.filter-btn-activity').forEach(btn => {
            btn.classList.remove('active', 'bg-brand-dark', 'text-white');
            btn.classList.add('bg-white', 'text-slate-700');
        });
        
        if (status === 'all') {
            document.getElementById('act-all').classList.add('active', 'bg-brand-dark', 'text-white');
        } else if (status === 'Success') {
            document.getElementById('act-success').classList.add('active', 'bg-brand-dark', 'text-white');
        } else if (status === 'Failed') {
            document.getElementById('act-failed').classList.add('active', 'bg-brand-dark', 'text-white');
        }
        
        const rows = document.querySelectorAll('.activity-row');
        rows.forEach(row => {
            if (status === 'all' || row.dataset.status === status) {
                row.style.display = 'table-row';
            } else {
                row.style.display = 'none';
            }
        });
    }

    // Cascading Dropdown Mappings for Department -> Primary Role -> Position (Head to Lower Level)
    const PRIMARY_ROLES = [
        'Health Center Director',
        'Medical Practitioner',
        'Health Center Staff',
        'Sanitation Director',
        'Sanitation Officer',
        'Immunization Lead',
        'Nutrition Staff',
        'Wastewater Lead',
        'Surveillance Lead',
        'Surveillance Staff'
    ];

    const DEPT_TO_ROLES = {
        'Health Center Services': ['Health Center Director', 'Medical Practitioner', 'Health Center Staff'],
        'Health Center': ['Health Center Director', 'Medical Practitioner', 'Health Center Staff'],

        'Sanitation Permits': ['Sanitation Director', 'Sanitation Officer'],
        'Sanitation': ['Sanitation Director', 'Sanitation Officer'],

        'Immunization & Nutrition': ['Immunization Lead', 'Nutrition Staff'],
        'Immunization': ['Immunization Lead'],
        'Nutrition': ['Nutrition Staff'],

        'Wastewater Services': ['Wastewater Lead'],
        'Wastewater': ['Wastewater Lead'],

        'Health Surveillance': ['Surveillance Lead', 'Surveillance Staff'],
        'Administration': ['System Admin']
    };

    const ROLE_TO_DESCRIPTIONS = {
        'System Admin': ['Admin'],
        'Health Center Director': ['Health Center Director'],
        'Medical Practitioner': ['Doctor', 'Nurse', 'Dentist', 'Laboratory Technician'],
        'Health Center Staff': ['Medical Records Clerk', 'Appointment Clerk'],
        'Sanitation Director': ['Sanitation Director', 'Sanitation Officer'],
        'Sanitation Officer': ['Inspector', 'Permit Clerk'],
        'Immunization Lead': ['Immunization Coordinator', 'Midwife'],
        'Nutrition Staff': ['Nutritionist', 'Nutrition Educator'],
        'Wastewater Lead': ['Wastewater Officer'],
        'Surveillance Lead': ['Surveillance Officer', 'Surveillance Coordinator'],
        'Surveillance Staff': ['Surveillance Officer']
    };

    function updateRoleCardCountersJS() {
        const rows = document.querySelectorAll('.user-row');
        const counts = {};

        rows.forEach(row => {
            const role = (row.dataset.role || '').trim().toLowerCase();
            const desc = (row.dataset.roledescription || '').trim().toLowerCase();

            if (role) counts[role] = (counts[role] || 0) + 1;
            if (desc) counts[desc] = (counts[desc] || 0) + 1;
        });

        const roleCards = document.querySelectorAll('.role-item-card');
        roleCards.forEach(card => {
            const rName = (card.dataset.rolename || '').trim().toLowerCase();
            const countSpan = card.querySelector('.role-user-count');
            if (countSpan && rName) {
                const count = counts[rName] || 0;
                countSpan.textContent = `${count} users`;
            }
        });
    }

    const CURRENT_USER_DEPT = <?php echo json_encode($userDept); ?>;
    const IS_SYSTEM_ADMIN   = <?php echo json_encode($isSystemAdmin); ?>;

    function onDepartmentChange(dept, targetRole = '') {
        if (!IS_SYSTEM_ADMIN && CURRENT_USER_DEPT) {
            dept = CURRENT_USER_DEPT;
        }
        const roleSelect = document.getElementById('roleId');
        if (!roleSelect) return;
        roleSelect.innerHTML = '<option value="">Select User Type &amp; Role Group</option>';
        
        let roles = dept && DEPT_TO_ROLES[dept] ? DEPT_TO_ROLES[dept] : PRIMARY_ROLES;
        roles.forEach(r => {
            if (r === 'System Admin') return; // Cannot select Admin
            if (!IS_SYSTEM_ADMIN && (r.includes('Director') || r.includes('System Admin'))) {
                return; // Non-admin Department Heads cannot register Director roles
            }
            const opt = document.createElement('option');
            opt.value = r;
            const tierLabel = getUserTierJS(r, r);
            opt.textContent = `${tierLabel} — ${r}`;
            if (r === targetRole) opt.selected = true;
            roleSelect.appendChild(opt);
        });
        
        if (targetRole) {
            onRoleChange(targetRole);
        } else {
            onRoleChange(roleSelect.value);
        }
    }


    function generateNextEmployeeIdJS(dept, role) {
        const deptRolePrefixes = {
            'Health Center Services_Health Center Director': { prefix: 'HCD-', pad: 4 },
            'Health Center Services_Medical Practitioner':   { prefix: 'HMP-', pad: 4 },
            'Health Center Services_Health Center Staff':     { prefix: 'HCS-', pad: 4 },
            'Health Center_Health Center Director':          { prefix: 'HCD-', pad: 4 },
            'Health Center_Medical Practitioner':            { prefix: 'HMP-', pad: 4 },
            'Health Center_Health Center Staff':              { prefix: 'HCS-', pad: 4 },

            'Sanitation Permits_Sanitation Director':        { prefix: 'SD-',  pad: 4 },
            'Sanitation Permits_Sanitation Officer':         { prefix: 'SO-',  pad: 4 },
            'Sanitation_Sanitation Director':                { prefix: 'SD-',  pad: 4 },
            'Sanitation_Sanitation Officer':                 { prefix: 'SO-',  pad: 4 },

            'Immunization & Nutrition_Immunization Lead':    { prefix: 'IL-',  pad: 4 },
            'Immunization & Nutrition_Nutrition Staff':      { prefix: 'NS-',  pad: 4 },
            'Immunization_Immunization Lead':                { prefix: 'IL-',  pad: 4 },
            'Nutrition_Nutrition Staff':                     { prefix: 'NS-',  pad: 4 },

            'Wastewater Services_Wastewater Lead':           { prefix: 'WL-',  pad: 4 },
            'Wastewater_Wastewater Lead':                    { prefix: 'WL-',  pad: 4 },

            'Health Surveillance_Surveillance Lead':         { prefix: 'SL-',  pad: 4 },
            'Administration_System Admin':                   { prefix: 'HSA-ADMIN-', pad: 2 }
        };

        const deptPrefixes = {
            'Health Center Services':   { prefix: 'HCD-', pad: 4 },
            'Health Center':            { prefix: 'HCD-', pad: 4 },
            'Sanitation Permits':       { prefix: 'SD-',  pad: 4 },
            'Sanitation':               { prefix: 'SD-',  pad: 4 },
            'Immunization & Nutrition': { prefix: 'IL-',  pad: 4 },
            'Immunization':             { prefix: 'IL-',  pad: 4 },
            'Nutrition':                { prefix: 'NS-',  pad: 4 },
            'Wastewater Services':      { prefix: 'WL-',  pad: 4 },
            'Wastewater':               { prefix: 'WL-',  pad: 4 },
            'Health Surveillance':      { prefix: 'SL-',  pad: 4 },
            'Administration':           { prefix: 'HSA-ADMIN-', pad: 2 }
        };

        const key = `${dept}_${role}`;
        const config = deptRolePrefixes[key] || deptPrefixes[dept] || { prefix: 'EMP-', pad: 4 };
        const prefix = config.prefix;
        const pad = config.pad;

        const rows = document.querySelectorAll('.user-row');
        let maxNum = 0;

        rows.forEach(row => {
            const empId = row.dataset.employeeid || row.dataset.username || '';
            if (empId.startsWith(prefix)) {
                const numPart = empId.substring(prefix.length);
                const num = parseInt(numPart, 10);
                if (!isNaN(num) && num > maxNum) {
                    maxNum = num;
                }
            }
        });

        const nextNum = (maxNum + 1).toString().padStart(pad, '0');
        return prefix + nextNum;
    }

    function onRoleChange(role, targetDesc = '') {
        const descSelect = document.getElementById('roleDescription');
        if (descSelect) {
            descSelect.innerHTML = '<option value="">Select Position</option>';
            let descs = role && ROLE_TO_DESCRIPTIONS[role] ? ROLE_TO_DESCRIPTIONS[role] : [];
            descs.forEach(d => {
                const opt = document.createElement('option');
                opt.value = d;
                opt.textContent = d;
                if (d === targetDesc) opt.selected = true;
                descSelect.appendChild(opt);
            });
        }

        // Auto-generate Employee ID when adding a new user
        const userId = document.getElementById('userId')?.value;
        const dept = document.getElementById('department')?.value || '';
        const usernameInput = document.getElementById('username');
        if (!userId && usernameInput && (dept || role)) {
            usernameInput.value = generateNextEmployeeIdJS(dept, role);
        }
    }

    // ============================================================
    // OPEN ADD USER MODAL (RESET FORM)
    // ============================================================
    function openAddUserModal() {
        const form = document.getElementById('userForm');
        if (form) form.reset();
        document.getElementById('userId').value = '';
        const initialDept = (!IS_SYSTEM_ADMIN && CURRENT_USER_DEPT) ? CURRENT_USER_DEPT : 'Health Center Services';
        const deptSelect = document.getElementById('department');
        if (deptSelect) deptSelect.value = initialDept;

        onDepartmentChange(initialDept);
        document.getElementById('userModalTitle').innerHTML = '<i class="fa-solid fa-user-plus text-brand-medium"></i> Register New User';
        document.getElementById('userFormSubmit').innerHTML = '<i class="fa-solid fa-save mr-1.5"></i> Register User';
        const err = document.getElementById('userFormError');
        if (err) err.classList.add('hidden');
        
        const initialRole = (DEPT_TO_ROLES[initialDept] && DEPT_TO_ROLES[initialDept][0]) ? DEPT_TO_ROLES[initialDept][0] : 'Health Center Director';
        document.getElementById('username').value = generateNextEmployeeIdJS(initialDept, initialRole);
        
        openModal('addUserModal');
    }


    // Override openModal for addUserModal to ensure clean state
    const _origOpenModal = openModal;
    openModal = function(id) {
        if (id === 'addUserModal' && !document.getElementById('userId').value) {
            document.getElementById('userModalTitle').innerHTML = '<i class="fa-solid fa-user-plus text-brand-medium"></i> Register New User';
            document.getElementById('userFormSubmit').innerHTML = '<i class="fa-solid fa-save mr-1.5"></i> Register User';
        }
        _origOpenModal(id);
    };

    // ============================================================
    // REAL-TIME REACTIVE DOM UPDATES
    // ============================================================
    function updateKPISummariesJS() {
        const rows = document.querySelectorAll('.user-row');
        const total = rows.length;
        let active = 0;
        let inactive = 0;

        rows.forEach(r => {
            const st = (r.dataset.status || 'Active').trim();
            if (st === 'Active') active++;
            else if (st === 'Inactive') inactive++;
        });

        const totalEl = document.getElementById('kpiTotalUsers');
        if (totalEl) totalEl.textContent = total;

        const activeEl = document.getElementById('kpiActiveUsers');
        if (activeEl) activeEl.textContent = active;

        const subActive = document.getElementById('kpiSubActive');
        if (subActive) subActive.textContent = `${active} Active`;

        const subInactive = document.getElementById('kpiSubInactive');
        if (subInactive) subInactive.textContent = `${inactive} Inactive`;

        const activePct = document.getElementById('kpiActivePercent');
        if (activePct) activePct.textContent = `${total > 0 ? Math.round((active / total) * 100) : 0}% of total`;

        const headerBadge = document.getElementById('kpiHeaderUserBadge');
        if (headerBadge) headerBadge.innerHTML = `<i class="fa-solid fa-users-cog"></i> ${total} Users`;

        const regCount = document.getElementById('registeredCount');
        if (regCount) regCount.textContent = total;
    }

    function updateRoleCardCountersJS() {
        const counts = {};
        document.querySelectorAll('.user-row').forEach(row => {
            const rName = row.dataset.role || '';
            const rDesc = row.dataset.roledescription || '';
            if (rName) counts[rName] = (counts[rName] || 0) + 1;
            if (rDesc && rDesc !== rName) counts[rDesc] = (counts[rDesc] || 0) + 1;
        });

        document.querySelectorAll('.role-item-card').forEach(card => {
            const rName = card.dataset.rolename || '';
            const countSpan = card.querySelector('.role-user-count');
            if (countSpan) {
                const count = counts[rName] || 0;
                countSpan.textContent = `${count} users`;
            }
        });
    }

    const CURRENT_USER_NAME = <?php echo json_encode($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'System Administrator'); ?>;
    const CURRENT_USER_ROLE = <?php echo json_encode($_SESSION['role_description'] ?? $_SESSION['role'] ?? 'System Administrator'); ?>;
    const CURRENT_CLIENT_IP = <?php echo json_encode(function_exists('getClientIP') ? getClientIP() : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1')); ?>;

    function getJSClientDevice() {
        const ua = navigator.userAgent;
        let os = "Linux";
        if (ua.indexOf("Win") !== -1) os = "Windows 11";
        else if (ua.indexOf("Mac") !== -1) os = "macOS";
        else if (ua.indexOf("Linux") !== -1 || ua.indexOf("X11") !== -1) os = "Linux";
        else if (ua.indexOf("Android") !== -1) os = "Android 14";
        else if (ua.indexOf("iPhone") !== -1 || ua.indexOf("iPad") !== -1) os = "iOS 17";

        let browser = "Chrome";
        if (ua.indexOf("Firefox") !== -1) browser = "Firefox";
        else if (ua.indexOf("Chrome") !== -1 && ua.indexOf("Edg") === -1) browser = "Chrome";
        else if (ua.indexOf("Safari") !== -1 && ua.indexOf("Chrome") === -1) browser = "Safari";
        else if (ua.indexOf("Edg") !== -1) browser = "Edge";

        const isMobile = /Mobi|Android|iPhone/i.test(ua);
        return `${isMobile ? 'Mobile' : 'Desktop'} • ${browser} (${os})`;
    }

    function addActivityLogJS(actionText, status = 'Success', role = CURRENT_USER_ROLE, userName = CURRENT_USER_NAME) {
        const tbody = document.getElementById('activityTableBody');
        if (!tbody) return;

        const emptyTd = tbody.querySelector('tr td[colspan]');
        if (emptyTd) emptyTd.closest('tr').remove();

        const dateStr = new Date().toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        const deviceStr = getJSClientDevice();
        const tr = document.createElement('tr');
        tr.className = 'border-b border-slate-100 hover:bg-slate-50 transition activity-row';
        tr.dataset.status = status;
        tr.innerHTML = `
            <td class="px-4 py-3 font-medium text-slate-700">${userName}</td>
            <td class="px-4 py-3">
                <span class="px-2 py-0.5 bg-red-100 text-red-700 rounded-full text-xs font-semibold">
                    ${role}
                </span>
            </td>
            <td class="px-4 py-3 text-slate-600 text-sm font-medium">${actionText}</td>
            <td class="px-4 py-3 text-slate-500 text-xs">${dateStr}</td>
            <td class="px-4 py-3 text-xs">
                <span class="font-mono font-semibold text-slate-700 block">${CURRENT_CLIENT_IP}</span>
                <span class="text-[10px] text-slate-400 block mt-0.5"><i class="fas fa-desktop text-[8px] mr-1"></i>${deviceStr}</span>
            </td>
            <td class="px-4 py-3">
                <span class="px-2 py-1 ${status === 'Success' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'} rounded-full text-xs font-semibold">
                    ${status}
                </span>
            </td>
        `;
        tbody.insertBefore(tr, tbody.firstChild);

        const actTotal = document.getElementById('kpiTotalActivities');
        if (actTotal) {
            actTotal.textContent = tbody.querySelectorAll('tr.activity-row').length;
        }
    }

    // ============================================================
    // SUBMIT USER FORM (WITH CONFIRMATION MODAL & ZERO RELOAD)
    // ============================================================
    let pendingUserFormData = null;

    function submitUserForm(e) {
        e.preventDefault();
        const form = document.getElementById('userForm');
        const errDiv = document.getElementById('userFormError');
        if (errDiv) errDiv.classList.add('hidden');

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const userId = document.getElementById('userId').value;
        const action = userId ? 'update' : 'create';

        const fullName = (document.getElementById('fullName')?.value || '').trim();
        const username = (document.getElementById('username')?.value || '').trim();
        const dept = document.getElementById('department')?.value || '';
        const role = document.getElementById('roleId')?.value || '';
        const desc = document.getElementById('roleDescription')?.value || '';
        const status = document.getElementById('status')?.value || 'Active';
        const password = document.getElementById('password')?.value || '';

        if (!fullName) {
            if (errDiv) {
                errDiv.textContent = 'Full Name is required.';
                errDiv.classList.remove('hidden');
            }
            return;
        }

        if (!action || (action === 'create' && !password)) {
            if (errDiv) {
                errDiv.textContent = 'Password is required when registering a new user.';
                errDiv.classList.remove('hidden');
            }
            return;
        }

        const formData = new FormData(form);
        formData.append('action', action);
        if (userId) {
            formData.append('user_id', userId);
        }
        pendingUserFormData = formData;

        // Populate Confirmation Modal
        const modalTitle = document.getElementById('confirmUserModalTitle');
        const btnText = document.getElementById('confirmUserActionBtnText');
        const promptText = document.getElementById('confirmUserModalPrompt');

        if (action === 'create') {
            if (modalTitle) modalTitle.innerHTML = '<i class="fa-solid fa-user-plus text-brand-dark"></i> Confirm User Registration';
            if (btnText) btnText.textContent = 'Confirm & Register';
            if (promptText) promptText.textContent = 'Please review the user details below before registering to the system:';
        } else {
            if (modalTitle) modalTitle.innerHTML = '<i class="fa-solid fa-user-pen text-brand-dark"></i> Confirm User Update';
            if (btnText) btnText.textContent = 'Confirm & Save Changes';
            if (promptText) promptText.textContent = 'Please review the modified user details before saving changes:';
        }

        const sumName = document.getElementById('confirmSummaryName');
        const sumUser = document.getElementById('confirmSummaryUsername');
        const sumDept = document.getElementById('confirmSummaryDept');
        const sumRole = document.getElementById('confirmSummaryRole');
        const sumDesc = document.getElementById('confirmSummaryDesc');
        const sumStat = document.getElementById('confirmSummaryStatus');

        if (sumName) sumName.textContent = fullName;
        if (sumUser) sumUser.textContent = username || 'Auto-generated';
        if (sumDept) sumDept.textContent = dept || '—';
        if (sumRole) sumRole.textContent = role || '—';
        if (sumDesc) sumDesc.textContent = desc || '—';
        if (sumStat) {
            sumStat.textContent = status;
            sumStat.className = `px-2 py-0.5 rounded-full font-bold text-[10px] ${status === 'Active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'}`;
        }

        openModal('confirmUserActionModal');
    }

    function executeUserFormSubmit() {
        if (!pendingUserFormData) {
            closeModal('confirmUserActionModal');
            return;
        }

        const confirmBtn = document.getElementById('confirmUserActionBtn');
        const origConfirmHtml = confirmBtn.innerHTML;
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Processing...';

        const submitBtn = document.getElementById('userFormSubmit');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Saving...';
        }

        const formData = pendingUserFormData;
        const action = formData.get('action');
        const userId = formData.get('user_id');

        fetch('user_management_api.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = origConfirmHtml;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = action === 'create' ? '<i class="fa-solid fa-save mr-1.5"></i> Register User' : '<i class="fa-solid fa-save mr-1.5"></i> Save Changes';
            }

            closeModal('confirmUserActionModal');

            if (data.success) {
                const u = data.data || {};
                const id = userId || u.id || Date.now();
                const fullName = formData.get('full_name');
                const username = formData.get('username') || u.username || '';
                const email = formData.get('email');
                const dept = formData.get('department');
                const role = formData.get('role');
                const desc = formData.get('role_description');
                const userTier = getUserTierJS(role, desc);
                const status = formData.get('status') || 'Active';
                const initials = fullName ? fullName.split(' ').map(n=>n[0]).join('').substring(0,2).toUpperCase() : '?';

                const tbody = document.getElementById('usersTableBody');
                const emptyTd = tbody?.querySelector('tr td[colspan]');
                if (emptyTd) emptyTd.closest('tr').remove();

                triggerTableSkeletonRefresh(() => {
                    if (action === 'create') {
                        const tr = document.createElement('tr');
                        tr.className = 'border-b border-slate-100 hover:bg-slate-50 transition user-row';
                        tr.dataset.id = id;
                        tr.dataset.employeeid = username;
                        tr.dataset.role = role;
                        tr.dataset.usertype = userTier;
                        tr.dataset.status = status;
                        tr.dataset.fullname = fullName;
                        tr.dataset.username = username;
                        tr.dataset.email = email;
                        tr.dataset.department = dept;
                        tr.dataset.roledescription = desc || role;

                        tr.innerHTML = `
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-brand-light flex items-center justify-center text-brand-dark font-bold text-xs">
                                        ${initials}
                                    </div>
                                    <div>
                                        <span class="font-medium text-slate-800">${fullName}</span>
                                        <span class="text-xs text-slate-400 block">${email}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-600 text-sm font-semibold font-mono text-xs">${username}</td>
                            <td class="px-4 py-3 text-slate-600 text-sm font-medium">${dept}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 ${getUserTierBadgeColorJS(userTier)} rounded-full text-xs font-semibold">
                                    ${userTier}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 text-sm font-medium">${desc || role || '—'}</td>
                            <td class="px-4 py-3">
                                <span class="status-badge px-2 py-1 ${status === 'Active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'} rounded-full text-xs font-semibold">
                                    ${status}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-500 text-xs">Never</td>
                            <td class="px-4 py-3">
                                <div class="flex gap-1">
                                    <button onclick="editUser(${id})" class="text-brand-dark hover:text-brand-medium text-xs font-medium transition px-2 py-1 hover:bg-brand-light rounded" title="Edit User">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <button onclick="managePermissions(${id})" class="text-purple-600 hover:text-purple-800 text-xs font-medium transition px-2 py-1 hover:bg-purple-50 rounded" title="Permissions">
                                        <i class="fa-solid fa-key"></i>
                                    </button>
                                    <button onclick="setUserStatus(${id})" class="text-amber-600 hover:text-amber-800 text-xs font-medium transition px-2 py-1 hover:bg-amber-50 rounded" title="Set Status">
                                        <i class="fa-solid fa-sliders"></i>
                                    </button>
                                    <button onclick="deleteUser(${id})" class="text-red-500 hover:text-red-700 text-xs font-medium transition px-2 py-1 hover:bg-red-50 rounded" title="${(status || '').toLowerCase() === 'active' ? 'Cannot delete active user (Must be set to Inactive first)' : 'Delete User'}">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        `;
                        tbody.insertBefore(tr, tbody.firstChild);
                        showToast(`User '${fullName}' registered successfully!`, 'success', 'Realtime Sync');
                        addActivityLogJS(`Registered user: ${fullName}`);
                    } else {
                        const row = document.querySelector(`.user-row[data-id="${id}"]`);
                        if (row) {
                            row.dataset.fullname = fullName;
                            row.dataset.username = username;
                            row.dataset.email = email;
                            row.dataset.department = dept;
                            row.dataset.role = role;
                            row.dataset.usertype = userTier;
                            row.dataset.roledescription = desc || role;
                            row.dataset.status = status;
                            const editDelBtn = row.querySelector('button[onclick^="deleteUser"]');
                            if (editDelBtn) {
                                editDelBtn.title = (status || '').toLowerCase() === 'active' ? 'Cannot delete active user (Must be set to Inactive first)' : 'Delete User';
                            }

                            row.children[0].querySelector('span.font-medium').textContent = fullName;
                            row.children[0].querySelector('span.text-xs').textContent = email;
                            row.children[0].querySelector('div.w-8').textContent = initials;
                            row.children[1].textContent = username;
                            row.children[2].textContent = dept;
                            const tierBadge = row.children[3].querySelector('span');
                            tierBadge.textContent = userTier;
                            tierBadge.className = `inline-flex items-center whitespace-nowrap px-2.5 py-0.5 ${getUserTierBadgeColorJS(userTier)} rounded-full text-xs font-semibold`;
                            row.children[4].textContent = desc || role || '—';
                            const statusBadge = row.children[5].querySelector('span');
                            statusBadge.textContent = status;
                            statusBadge.className = `status-badge px-2 py-1 ${status === 'Active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'} rounded-full text-xs font-semibold`;
                        }
                        showToast(`User '${fullName}' updated successfully!`, 'success', 'Realtime Sync');
                        addActivityLogJS(`Updated user: ${fullName}`);
                    }

                    closeModal('addUserModal');
                    updateKPISummariesJS();
                    updateRoleCardCountersJS();
                });
            } else {
                const errDiv = document.getElementById('userFormError');
                if (errDiv) {
                    errDiv.textContent = data.message;
                    errDiv.classList.remove('hidden');
                }
                showToast(data.message, 'danger', 'Error');
            }
        })
        .catch(err => {
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = origConfirmHtml;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = action === 'create' ? '<i class="fa-solid fa-save mr-1.5"></i> Register User' : '<i class="fa-solid fa-save mr-1.5"></i> Save Changes';
            }
            closeModal('confirmUserActionModal');
            showToast('Error connecting to server', 'danger', 'Error');
            console.error(err);
        });
    }

    // ============================================================
    // EDIT USER (POPULATE FORM)
    // ============================================================
    function editUser(userId) {
        const row = document.querySelector(`.user-row[data-id="${userId}"]`);
        if (!row) {
            showToast('User data not found', 'danger');
            return;
        }

        document.getElementById('userId').value = userId;
        document.getElementById('fullName').value = row.dataset.fullname || '';
        document.getElementById('username').value = row.dataset.username || '';
        document.getElementById('email').value = row.dataset.email || '';
        document.getElementById('status').value = row.dataset.status || 'Active';
        document.getElementById('password').value = '';

        const dept = row.dataset.department || '';
        const role = row.dataset.role || '';
        const desc = row.dataset.roledescription || '';

        document.getElementById('department').value = dept;
        onDepartmentChange(dept, role);
        if (desc) {
            onRoleChange(role, desc);
        }

        document.getElementById('userModalTitle').innerHTML = '<i class="fa-solid fa-user-pen text-brand-medium"></i> Edit User';
        document.getElementById('userFormSubmit').innerHTML = '<i class="fa-solid fa-save mr-1.5"></i> Update User';

        const err = document.getElementById('userFormError');
        if (err) err.classList.add('hidden');

        openModal('addUserModal');
    }

    // ============================================================
    // MANAGE PERMISSIONS MODAL (LOAD & SAVE IN DEDICATED POPUP)
    // ============================================================
    let currentModalRoleId = null;
    let currentModalUserId = null;
    let currentModalRoleName = '';
    let currentModalUserName = '';

    function managePermissions(userId) {
        const row = document.querySelector(`.user-row[data-id="${userId}"]`);
        if (!row) {
            showToast('User record not found', 'danger', 'Error');
            return;
        }

        const fullName = row.dataset.fullname || 'User';
        const roleName = row.dataset.role || 'Unassigned';
        const roleDesc = row.dataset.roledescription || '';
        const empId = row.dataset.employeeid || row.dataset.username || '';
        const targetRole = (roleDesc || roleName).trim();

        // 1. Role Authorization Guard (Non-Admin Restrictions)
        const isCurrentUser = (row.dataset.username && row.dataset.username === CURRENT_USER_NAME) || (fullName.toLowerCase() === CURRENT_USER_NAME.toLowerCase());
        const isTargetDirector = /director|coordinator|lead|system admin|^admin$/i.test(targetRole);

        if (!IS_SYSTEM_ADMIN) {
            if (isCurrentUser) {
                showToast('Access Denied: You cannot modify permissions for your own active account.', 'warning', 'Permission Guard');
                return;
            }
            if (isTargetDirector) {
                showToast('Access Denied: You cannot modify permissions for Department Heads, Leads, or Administrators.', 'warning', 'Permission Guard');
                return;
            }
        }

        const roleTitleEl = document.getElementById('permModalUserRoleTitle') || document.getElementById('permModalTitle');
        if (roleTitleEl) roleTitleEl.textContent = `${fullName} (${empId})`;

        const subEl = document.getElementById('permModalUserRoleSub') || document.getElementById('permModalSub');
        if (subEl) {
            if (!IS_SYSTEM_ADMIN) {
                subEl.textContent = `Role: ${targetRole} • Scope: ${CURRENT_USER_DEPT || 'Department'} & Main Controls`;
            } else {
                subEl.textContent = `Role: ${targetRole} • Employee ID: ${empId}`;
            }
        }

        // Resolve matching role_id from user row data or permissionRoleSelect
        let matchedRoleId = null;
        const rowRoleId = parseInt(row.dataset.roleid || '0', 10);
        if (rowRoleId > 0 && rowRoleId <= 19) {
            matchedRoleId = rowRoleId;
        }

        const roleSelect = document.getElementById('permissionRoleSelect');
        if (!matchedRoleId && roleSelect) {
            const normRole = (r) => {
                const s = (r || '').trim().toLowerCase();
                if (s === 'system admin' || s === 'admin') return 'system administrator';
                if (s === 'immunization lead') return 'immunization coordinator';
                if (s === 'wastewater lead') return 'wastewater officer';
                if (s === 'surveillance lead') return 'surveillance coordinator';
                return s;
            };

            const rNameLower = roleName.trim().toLowerCase();
            const rDescLower = roleDesc.trim().toLowerCase();
            const rNameNorm = normRole(roleName);
            const rDescNorm = normRole(roleDesc);

            for (let opt of roleSelect.options) {
                const optText = opt.text.trim().toLowerCase();
                const optNorm = normRole(opt.text);
                if (optText === rDescLower || optText === rNameLower
                    || optNorm === rDescNorm || optNorm === rNameNorm
                    || (rDescLower && optText.includes(rDescLower))
                    || (rDescNorm && optNorm.includes(rDescNorm))) {
                    matchedRoleId = opt.value;
                    break;
                }
            }
        }

        currentModalRoleId = matchedRoleId;
        currentModalUserId = userId;
        currentModalRoleName = targetRole;
        currentModalUserName = `${fullName}${empId ? ` (${empId})` : ''}`;

        openModal('manageUserPermissionsModal');

        if (matchedRoleId) {
            loadRolePermissionsInModal(matchedRoleId);
        } else {
            const bodyEl = document.getElementById('permModalBody');
            if (bodyEl) {
                bodyEl.innerHTML = `
                    <div class="text-center py-10 text-amber-600 text-xs font-semibold">
                        <i class="fa-solid fa-circle-exclamation text-xl mb-2 block"></i>
                        No specific role permission matrix resolved for this account role.
                    </div>
                `;
            }
        }
    }

    function loadRolePermissionsInModal(roleId) {
        const bodyEl = document.getElementById('permModalBody');
        if (!bodyEl) return;

        bodyEl.innerHTML = `
            <div class="flex flex-col items-center justify-center py-12 text-slate-500 text-xs">
                <i class="fa-solid fa-spinner fa-spin text-purple-600 text-2xl mb-3"></i>
                <span class="font-semibold text-slate-600">Loading permissions matrix...</span>
            </div>
        `;

        fetch(`user_management_api.php?action=get_role_permissions&role_id=${roleId}`)
        .then(res => res.json())
        .then(res => {
            if (!res.success || !res.data || Object.keys(res.data).length === 0) {
                bodyEl.innerHTML = `
                    <div class="text-center py-10 text-slate-400 text-xs">
                        <i class="fa-solid fa-folder-open text-2xl mb-2 block text-slate-300"></i>
                        No permissions defined for this role.
                    </div>
                `;
                return;
            }

            let html = '';
            for (const [module, perms] of Object.entries(res.data)) {
                html += `
                    <div class="bg-slate-50/80 border border-slate-200/80 rounded-xl p-4 mb-4 shadow-2xs">
                        <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-200/60">
                            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fa-solid fa-layer-group text-purple-500 text-[11px]"></i>
                                ${module}
                            </h4>
                            <span class="text-[10px] font-semibold text-slate-400 bg-white px-2 py-0.5 rounded-md border border-slate-100">
                                ${perms.length} permission${perms.length === 1 ? '' : 's'}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                `;

                perms.forEach(p => {
                    const isGranted = (p.granted === true || p.granted === 1 || p.granted === '1');
                    const checked = isGranted ? 'checked' : '';
                    const isDisabled = (p.is_system && !IS_SYSTEM_ADMIN);
                    const disabledAttr = isDisabled ? 'disabled' : '';
                    const labelClass = isDisabled ? 'opacity-60 cursor-not-allowed bg-slate-100/60' : 'cursor-pointer hover:bg-white';
                    const permTitle = p.description || p.name || p.slug || 'Permission';
                    const lockIcon = isDisabled ? '<i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto" title="System Administrator Only"></i>' : '';

                    html += `
                        <label class="flex items-center gap-2.5 p-2 rounded-lg border border-slate-200/60 bg-white/80 transition text-xs ${labelClass}">
                            <input type="checkbox" data-id="${p.id}" value="${p.id}" ${checked} ${disabledAttr} 
                                   class="modal-perm-checkbox w-4 h-4 rounded border-slate-300 text-purple-600 focus:ring-purple-500 ${isDisabled ? 'bg-slate-100 cursor-not-allowed' : ''}">
                            <span class="font-medium text-slate-700 text-xs leading-tight select-none">${permTitle}</span>
                            ${lockIcon}
                        </label>
                    `;
                });

                html += `
                        </div>
                    </div>
                `;
            }

            bodyEl.innerHTML = html;
        })
        .catch(err => {
            console.error('Error fetching role permissions:', err);
            bodyEl.innerHTML = `
                <div class="text-center py-10 text-red-500 text-xs">
                    <i class="fa-solid fa-triangle-exclamation text-2xl mb-2 block"></i>
                    Failed to load permissions. Please try again.
                </div>
            `;
            showToast('Failed to load permissions matrix', 'danger', 'Error');
        });
    }

    function submitModalPermissions() {
        if (!currentModalRoleId) {
            showToast('No role matrix ID resolved for permission update', 'danger', 'Error');
            return;
        }

        const selectedIds = [];
        document.querySelectorAll('.modal-perm-checkbox:checked').forEach(cb => {
            selectedIds.push(cb.dataset.id);
        });

        const userEl = document.getElementById('confirmDangerousPermUser');
        const roleEl = document.getElementById('confirmDangerousPermRole');
        const countEl = document.getElementById('confirmDangerousPermCount');

        if (userEl) userEl.textContent = currentModalUserName || 'Selected User';
        if (roleEl) roleEl.textContent = currentModalRoleName || 'Unassigned Role';
        if (countEl) countEl.textContent = `${selectedIds.length} permission${selectedIds.length === 1 ? '' : 's'} selected`;

        // Open dangerous action confirmation modal
        openModal('confirmDangerousPermissionModal');
    }

    function executeModalPermissionsSubmit() {
        if (!currentModalRoleId) {
            showToast('No role matrix ID resolved for permission update', 'danger', 'Error');
            return;
        }

        const continueBtn = document.getElementById('confirmDangerousPermContinueBtn');
        const origContinueHtml = continueBtn ? continueBtn.innerHTML : '<i class="fa-solid fa-arrow-right text-xs"></i> <span>Continue</span>';
        if (continueBtn) {
            continueBtn.disabled = true;
            continueBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs mr-1"></i> Saving...';
        }

        const saveBtn = document.getElementById('saveUserPermsModalBtn');
        const origSaveBtnHtml = saveBtn ? saveBtn.innerHTML : '<i class="fa-solid fa-check text-xs"></i> Save Permissions';
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs mr-1"></i> Saving...';
        }

        const selectedIds = [];
        document.querySelectorAll('.modal-perm-checkbox:checked').forEach(cb => {
            selectedIds.push(cb.dataset.id);
        });

        const formData = new FormData();
        formData.append('action', 'update_role_permissions');
        formData.append('role_id', currentModalRoleId);
        selectedIds.forEach(id => formData.append('permissions[]', id));

        fetch('user_management_api.php', {
            method: 'POST',
            headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (continueBtn) {
                continueBtn.disabled = false;
                continueBtn.innerHTML = origContinueHtml;
            }
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.innerHTML = origSaveBtnHtml;
            }

            if (data.success) {
                closeModal('confirmDangerousPermissionModal');
                closeModal('manageUserPermissionsModal');
                showToast(`Permissions for ${currentModalRoleName || 'role'} saved successfully!`, 'success', 'Permissions Updated');
                closeModal('manageUserPermissionsModal');
                addActivityLogJS(`Updated permissions for role: ${currentModalRoleName || currentModalRoleId}`);
            } else {
                closeModal('confirmDangerousPermissionModal');
                const isWarning = (data.message || '').includes('Access Denied') || (data.message || '').includes('Restriction');
                showToast(data.message || 'Failed to save permissions', isWarning ? 'warning' : 'danger', isWarning ? 'Access Restriction' : 'Permission Error');
            }
        })
        .catch(err => {
            if (continueBtn) {
                continueBtn.disabled = false;
                continueBtn.innerHTML = origContinueHtml;
            }
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.innerHTML = origSaveBtnHtml;
            }
            closeModal('confirmDangerousPermissionModal');
            showToast('Error connecting to permission server', 'danger', 'Connection Error');
            console.error(err);
        });
    }

    // ============================================================
    // DYNAMIC ROLE PERMISSIONS (LOAD & SAVE)
    // ============================================================
    function showToast(message, type = 'info', title = '') {
        if (typeof toast !== 'undefined') {
            if (type === 'danger' || type === 'error') {
                toast.error(message, { title: title || 'Error' });
            } else if (type === 'success') {
                toast.success(message, { title: title || 'Success' });
            } else if (type === 'warning') {
                toast.warning(message, { title: title || 'Warning' });
            } else {
                toast.info(message, { title: title || 'Notification' });
            }
            return;
        }
        if (typeof ModalSystem !== 'undefined' && ModalSystem.toast) {
            if (type === 'danger' || type === 'error') {
                ModalSystem.toast.error(message, { title: title || 'Error' });
            } else if (type === 'success') {
                ModalSystem.toast.success(message, { title: title || 'Success' });
            } else if (type === 'warning') {
                ModalSystem.toast.warning(message, { title: title || 'Warning' });
            } else {
                ModalSystem.toast.info(message, { title: title || 'Notification' });
            }
        }
    }

    function openModal(id) {
        if (typeof ModalSystem !== 'undefined' && ModalSystem.open) {
            ModalSystem.open(id);
        } else {
            const el = document.getElementById(id);
            if (el) {
                el.classList.remove('hidden');
                el.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            }
        }
    }

    function closeModal(id) {
        if (typeof ModalSystem !== 'undefined' && ModalSystem.close) {
            ModalSystem.close(id);
        } else {
            const el = document.getElementById(id);
            if (el) {
                el.classList.add('hidden');
                el.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
                const anyOpen = document.querySelectorAll('.fixed.inset-0.flex:not(.hidden)');
                if (anyOpen.length === 0) {
                    document.body.classList.remove('overflow-hidden');
                }
            }
        }
    }

    // ============================================================
    // SKELETON LOADER HELPERS & SHIMMER REFRESH TRIGGERS
    // ============================================================
    function triggerTableSkeletonRefresh(callback) {
        const tbody = document.getElementById('usersTableBody');
        if (!tbody) {
            if (typeof callback === 'function') callback();
            return;
        }
        tbody.classList.add('animate-pulse', 'opacity-50');
        setTimeout(() => {
            if (typeof callback === 'function') callback();
            tbody.classList.remove('animate-pulse', 'opacity-50');
        }, 250);
    }

    function triggerPermissionSkeletonRefresh(callback) {
        const grid = document.getElementById('permissionGrid');
        if (!grid) {
            if (typeof callback === 'function') callback();
            return;
        }
        grid.classList.add('animate-pulse', 'opacity-50');
        setTimeout(() => {
            if (typeof callback === 'function') callback();
            grid.classList.remove('animate-pulse', 'opacity-50');
        }, 250);
    }

    function renderPermissionSkeletonJS() {
        return `
            <div class="space-y-4 animate-pulse">
                <div class="border border-slate-100 rounded-lg p-3 space-y-3 bg-slate-50/50">
                    <div class="h-4 bg-slate-200 rounded w-1/3"></div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="h-3 bg-slate-200/70 rounded w-4/5"></div>
                        <div class="h-3 bg-slate-200/70 rounded w-3/4"></div>
                        <div class="h-3 bg-slate-200/70 rounded w-5/6"></div>
                        <div class="h-3 bg-slate-200/70 rounded w-2/3"></div>
                    </div>
                </div>
                <div class="border border-slate-100 rounded-lg p-3 space-y-3 bg-slate-50/50">
                    <div class="h-4 bg-slate-200 rounded w-1/4"></div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="h-3 bg-slate-200/70 rounded w-3/4"></div>
                        <div class="h-3 bg-slate-200/70 rounded w-4/5"></div>
                    </div>
                </div>
                <div class="border border-slate-100 rounded-lg p-3 space-y-3 bg-slate-50/50">
                    <div class="h-4 bg-slate-200 rounded w-2/5"></div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="h-3 bg-slate-200/70 rounded w-2/3"></div>
                        <div class="h-3 bg-slate-200/70 rounded w-5/6"></div>
                    </div>
                </div>
            </div>
        `;
    }

    function renderTableSkeletonJS() {
        let html = '';
        for (let i = 0; i < 4; i++) {
            html += `
                <tr class="animate-pulse border-b border-slate-100">
                    <td class="px-4 py-3"><div class="h-4 bg-slate-200 rounded w-3/4 mb-1"></div><div class="h-3 bg-slate-100 rounded w-1/2"></div></td>
                    <td class="px-4 py-3"><div class="h-4 bg-slate-200 rounded w-2/3"></div></td>
                    <td class="px-4 py-3"><div class="h-4 bg-slate-200 rounded w-1/2"></div></td>
                    <td class="px-4 py-3"><div class="h-4 bg-slate-200 rounded w-1/3"></div></td>
                    <td class="px-4 py-3"><div class="h-4 bg-slate-200 rounded w-1/2"></div></td>
                    <td class="px-4 py-3"><div class="h-4 bg-slate-200 rounded w-1/4"></div></td>
                    <td class="px-4 py-3"><div class="h-4 bg-slate-200 rounded w-1/3"></div></td>
                    <td class="px-4 py-3"><div class="h-4 bg-slate-200 rounded w-1/4"></div></td>
                </tr>
            `;
        }
        return html;
    }

    function loadRolePermissions(roleId) {
        const grid = document.getElementById('permissionGrid');
        if (!grid) return;
        grid.innerHTML = renderPermissionSkeletonJS();

        fetch(`user_management_api.php?action=get_role_permissions&role_id=${roleId}`)
        .then(res => res.json())
        .then(res => {
            if (!res.success || !res.data) {
                if (grid) grid.innerHTML = '<p class="text-xs text-slate-400 text-center py-6">No permissions found for this role.</p>';
                return;
            }

            let html = '';
            for (const [module, perms] of Object.entries(res.data)) {
                html += `
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 mb-3">
                        <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wide mb-3">${module}</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                `;
                perms.forEach(p => {
                    const checked = p.granted ? 'checked' : '';
                    const isDisabled = p.is_system && !isSystemAdminUser;
                    const disabledAttr = isDisabled ? 'disabled' : '';
                    const labelClass = isDisabled ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer';
                    const lockBadge = isDisabled ? '<i class="fa-solid fa-lock text-[10px] text-amber-500 ml-1" title="System Management privileges reserved for System Administrator"></i>' : '';
                    const permName = p.name || p.slug;

                    html += `
                        <label class="flex items-center gap-2 text-xs ${labelClass}" title="${isDisabled ? 'Requires System Administrator Privileges' : ''}">
                            <input type="checkbox" value="${p.id}" ${checked} ${disabledAttr} class="rounded border-slate-300 text-brand-dark focus:ring-brand-medium ${isDisabled ? 'bg-slate-100 cursor-not-allowed' : ''}">
                            <span>${permName}</span>
                            ${lockBadge}
                        </label>
                    `;
                });

                html += `
                        </div>
                    </div>
                `;
            }
            if (grid) grid.innerHTML = html || '<p class="text-xs text-slate-400 text-center py-6">No permissions defined.</p>';
        })
        .catch(err => {
            if (grid) grid.innerHTML = '<p class="text-xs text-rose-500 text-center py-6">Failed to load permissions.</p>';
            showToast('Failed to load permissions', 'danger', 'Permission Error');
            console.error(err);
        });
    }

    function savePermissions() {
        const roleSelect = document.getElementById('permissionRoleSelect');
        const roleId = roleSelect ? roleSelect.value : 0;
        const roleName = roleSelect ? roleSelect.options[roleSelect.selectedIndex].text : '';
        const checkboxes = document.querySelectorAll('#permissionGrid input[type="checkbox"]:checked:not(:disabled)');

        const permIds = Array.from(checkboxes).map(cb => parseInt(cb.value));

        const saveBtn = document.querySelector('button[onclick="savePermissions()"]');
        const origBtnText = saveBtn ? saveBtn.innerHTML : '<i class="fa-solid fa-save mr-1"></i> Save Permissions';

        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Saving...';
        }

        const body = new URLSearchParams();
        body.append('action', 'save_permissions');
        body.append('role_id', roleId);
        body.append('permission_ids', JSON.stringify(permIds));

        fetch('user_management_api.php', {
            method: 'POST',
            headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            body: body
        })
        .then(res => res.json())
        .then(data => {
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.innerHTML = origBtnText;
            }

            if (data.success) {
                showToast(`Permissions saved for ${roleName || 'role'}!`, 'success', 'Permission Management');

                // Real-time update permission count badge on target role card
                const roleCards = document.querySelectorAll('.role-item-card');
                roleCards.forEach(card => {
                    if (card.dataset.rolename && card.dataset.rolename.toLowerCase() === roleName.toLowerCase()) {
                        const permSpan = card.querySelector('.role-perm-count') || card.querySelector('p span');
                        if (permSpan) {
                            const userCountText = card.querySelector('.role-user-count') ? card.querySelector('.role-user-count').textContent : '';
                            permSpan.parentElement.innerHTML = `<span class="role-user-count">${userCountText}</span> • <span class="role-perm-count">${permIds.length} permissions</span>`;
                        }
                    }
                });

                addActivityLogJS(`Updated permissions for role: ${roleName}`);
            } else {
                showToast(data.message || 'Failed to save permissions.', 'danger', 'Save Failed');
            }
        })
        .catch(err => {
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.innerHTML = origBtnText;
            }
            showToast('Error saving permissions', 'danger', 'Save Error');
            console.error(err);
        });
    }

    // Load permissions for initial role on page load
    document.addEventListener('DOMContentLoaded', () => {
        const roleSelect = document.getElementById('permissionRoleSelect');
        const grid = document.getElementById('permissionGrid');
        if (grid && roleSelect && roleSelect.value) {
            loadRolePermissions(roleSelect.value);
        }
    });

    // ============================================================
    // SET USER STATUS via API (3-STATE PICKER + REALTIME DOM UPDATE)
    // ============================================================
    function setUserStatus(userId) {
        const row = document.querySelector(`.user-row[data-id="${userId}"]`);
        const userName = row ? (row.dataset.fullname || row.dataset.username || `ID ${userId}`) : `ID ${userId}`;
        document.getElementById('setStatusUserId').value = userId;
        document.getElementById('setStatusUserName').textContent = `User: ${userName}`;
        openModal('setStatusModal');
    }

    function applyStatus(newStatus) {
        const userId = document.getElementById('setStatusUserId').value;
        if (!userId) return;

        const body = new URLSearchParams();
        body.append('action', 'set_status');
        body.append('user_id', userId);
        body.append('new_status', newStatus);

        fetch('user_management_api.php', {
            method: 'POST',
            body: body
        })
        .then(res => res.json())
        .then(data => {
            closeModal('setStatusModal');
            if (data.success) {
                const row = document.querySelector(`.user-row[data-id="${userId}"]`);
                if (row) {
                    row.dataset.status = newStatus;
                    const badge = row.children[5]?.querySelector('span');
                    if (badge) {
                        badge.textContent = newStatus;
                        badge.className = `status-badge px-2 py-1 ${
                            newStatus === 'Active' ? 'bg-emerald-100 text-emerald-700' :
                            newStatus === 'Suspended' ? 'bg-red-100 text-red-700' :
                            'bg-slate-100 text-slate-700'
                        } rounded-full text-xs font-semibold`;
                    }
                    const statusDelBtn = row.querySelector('button[onclick^="deleteUser"]');
                    if (statusDelBtn) {
                        statusDelBtn.title = (newStatus || '').toLowerCase() === 'active' ? 'Cannot delete active user (Must be set to Inactive first)' : 'Delete User';
                    }
                }
            } else {
                showToast(data.message || 'Failed to set status', 'danger');
            }
        })
        .catch(err => {
            showToast('Error updating status', 'danger');
            console.error(err);
        });
    }

    // ============================================================
    // DELETE USER via API (REALTIME DOM UPDATE)
    // ============================================================
    function deleteUser(userId) {
        const row = document.querySelector(`.user-row[data-id="${userId}"]`);
        const userName = row ? (row.dataset.fullname || `ID ${userId}`) : `ID ${userId}`;
        const userStatus = row ? (row.dataset.status || 'Active').trim() : 'Active';

        if (userStatus.toLowerCase() === 'active') {
            const warningMsg = `You cannot delete active user '${userName}'. Active users cannot be deleted. Please set this user's status to Inactive before deleting.`;
            showToast(warningMsg, 'warning', 'Cannot Delete Active User');
            if (typeof ModalSystem !== 'undefined' && ModalSystem.confirm) {
                ModalSystem.confirm(
                    `Cannot delete user '${userName}' because the account is currently Active.\n\nActive users cannot be deleted. You must deactivate this user first before deletion.\n\nWould you like to open status settings to set this user to Inactive?`,
                    () => {
                        setUserStatus(userId);
                    },
                    { title: 'Active User Warning', confirmText: 'Change Status to Inactive', cancelText: 'Cancel', type: 'warning' }
                );
            } else {
                alert(warningMsg);
            }
            return;
        }

        if (userStatus.toLowerCase() !== 'inactive') {
            const warningMsg = `User '${userName}' must be Inactive before deletion. Current status: ${userStatus}.`;
            showToast(warningMsg, 'warning', 'Cannot Delete User');
            if (typeof ModalSystem !== 'undefined' && ModalSystem.confirm) {
                ModalSystem.confirm(
                    `Cannot delete user '${userName}' because the status is currently '${userStatus}'.\n\nUsers must be set to Inactive before they can be deleted.\n\nWould you like to open status settings now?`,
                    () => {
                        setUserStatus(userId);
                    },
                    { title: 'Status Warning', confirmText: 'Change Status', cancelText: 'Cancel', type: 'warning' }
                );
            } else {
                alert(warningMsg);
            }
            return;
        }

        const performDelete = () => {
            const body = new URLSearchParams();
            body.append('action', 'delete');
            body.append('user_id', userId);

            fetch('user_management_api.php', {
                method: 'POST',
                body: body
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (row) {
                        row.style.transition = 'all 0.3s ease';
                        row.style.opacity = '0';
                        row.style.transform = 'scale(0.95)';
                        setTimeout(() => {
                            row.remove();
                            updateKPISummariesJS();
                            updateRoleCardCountersJS();
                        }, 300);
                    } else {
                        updateKPISummariesJS();
                        updateRoleCardCountersJS();
                    }
                    addActivityLogJS(`Deleted user: ${userName}`);
                    showToast(data.message, 'success', 'User Deleted (Realtime)');
                } else {
                    showToast(data.message, 'danger', 'Delete Failed');
                }
            })
            .catch(err => {
                showToast('Error deleting user', 'danger', 'Error');
                console.error(err);
            });
        };

        if (typeof ModalSystem !== 'undefined' && ModalSystem.confirm) {
            ModalSystem.confirm(
                `Are you sure you want to delete user '${userName}'? This action cannot be undone.`,
                performDelete,
                { title: 'Delete User Confirmation', confirmText: 'Delete User', type: 'danger' }
            );
        } else if (confirm(`Are you sure you want to delete user '${userName}'? This action cannot be undone.`)) {
            performDelete();
        }
    }

    // ============================================================
    // EDIT ROLE
    // ============================================================
    function editRole(roleId) {
        const roleSelect = document.getElementById('permissionRoleSelect');
        if (roleSelect) {
            roleSelect.value = roleId;
            loadRolePermissions(roleId);
            showToast('Loaded permissions for role ID: ' + roleId, 'info');
            const grid = document.getElementById('permissionGrid');
            if (grid) grid.scrollIntoView({ behavior: 'smooth' });
        }
    }

    // ============================================================
    // CLEAR LOGS CONFIRMATION MODAL
    // ============================================================
    function openClearLogsModal() {
        const modal = document.getElementById('clearLogsModal');
        const card = document.getElementById('clearLogsModalCard');
        if (!modal || !card) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            card.classList.remove('scale-95', 'opacity-0');
            card.classList.add('scale-100', 'opacity-100');
        }, 10);
    }

    function closeClearLogsModal() {
        const modal = document.getElementById('clearLogsModal');
        const card = document.getElementById('clearLogsModalCard');
        if (!modal || !card) return;
        card.classList.remove('scale-100', 'opacity-100');
        card.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }, 200);
    }

    function clearLogs() {
        openClearLogsModal();
    }

    function executeClearLogs() {
        closeClearLogsModal();

        const body = new URLSearchParams();
        body.append('action', 'clear_logs');

        fetch('user_management_api.php', {
            method: 'POST',
            body: body
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const tbody = document.getElementById('logTableBody');
                if (tbody) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
                                <div class="flex flex-col items-center gap-2">
                                    <i class="fa-solid fa-inbox text-lg text-slate-300"></i>
                                    <span>No log entries available.</span>
                                </div>
                            </td>
                        </tr>
                    `;
                }
                showToast(data.message, 'success');
            } else {
                showToast(data.message || 'Failed to clear logs', 'danger');
            }
        })
        .catch(err => {
            showToast('Error clearing logs', 'danger');
            console.error(err);
        });
    }

    // ============================================================
    // REFRESH DATA
    // ============================================================
    function refreshData() {
        showToast('Refreshing data...', 'info');
        const tbody = document.getElementById('usersTableBody');
        if (tbody) {
            tbody.querySelectorAll('tr').forEach(row => {
                row.classList.add('opacity-80');
            });
        }
        setTimeout(() => {
            showToast('Data refreshed successfully!', 'success');
            window.location.reload();
        }, 400);
    }

    // ============================================================
    // ESC KEY TO CLOSE MODALS
    // ============================================================
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.fixed.inset-0:not(.hidden)').forEach(modal => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            });
        }
    });
</script>

<style>
    .animate-pulse {
        animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
    }
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
    }
    
    .filter-btn-activity.active {
        background: #0B4F4A !important;
        color: white !important;
    }
    .filter-btn-activity:not(.active):hover {
        opacity: 0.8;
    }
</style>

<!-- CLEAR ACTIVITY LOGS CONFIRMATION MODAL -->
<div id="clearLogsModal" class="fixed inset-0 z-50 items-center justify-center hidden bg-slate-900/50 backdrop-blur-sm p-4 transition-opacity">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-md w-full p-6 text-center transform transition-all scale-95 opacity-0 duration-200" id="clearLogsModalCard">
        <div class="w-14 h-14 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl shadow-inner">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h3 class="text-lg font-bold text-slate-800 mb-1">Clear Activity Logs?</h3>
        <p class="text-xs text-slate-500 mb-5 leading-relaxed">
            Are you sure you want to clear all activity logs? This action will permanently delete all activity log records directly from the database (<code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-700 font-mono text-[11px]">activity_logs</code> table) and cannot be undone.
        </p>
        <div class="flex items-center justify-center gap-3 pt-2 border-t border-slate-100">
            <button type="button" onclick="closeClearLogsModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200 transition">
                Cancel
            </button>
            <button type="button" onclick="executeClearLogs()" class="px-4 py-2 text-xs font-semibold text-white bg-red-600 rounded-xl hover:bg-red-700 shadow-md shadow-red-500/20 transition flex items-center gap-1.5">
                <i class="fa-solid fa-trash-can text-[10px]"></i> Permanently Delete in DB
            </button>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
