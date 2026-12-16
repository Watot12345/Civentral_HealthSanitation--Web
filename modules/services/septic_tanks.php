<?php
// ============================================================
// COLOR PALETTE USED ON THIS PAGE
// ============================================================
//   'brand-dark':   '#0B4F4A',
//   'brand-medium': '#14807A',
//   'brand-light':  '#E6F5F3',
//   'brand-border': '#B8E0DC',
// ============================================================

// ============================================================
// 1. PHP BACKEND - Fetch Data
// ============================================================
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
requireDepartmentAccess('wastewater services');

// AJAX API Endpoint Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
        exit;
    }
    $action = $_POST['action'] ?? '';
    echo json_encode(['success' => true, 'action' => $action, 'message' => 'Septic tank action processed successfully.']);
    exit;
}

require_once __DIR__ . '/../../app/Models/SepticTank.php';
require_once __DIR__ . '/../../app/Models/Barangay.php';
require_once __DIR__ . '/../../includes/partials/barangay_select.php';
require_once __DIR__ . '/../../app/Policies/SepticTankPolicy.php';
$septicTankModel   = new SepticTank();
$barangayModel     = new Barangay();
$caloocanBarangays = $barangayModel->allForSurveillance();

// Fetch live Septic Tanks from Supabase, then apply the maintenance policy
// (derives next-due date and effective status from last_maintenance + frequency).
$septicTanks = \App\Policies\SepticTankPolicy::applyMaintenancePolicy(
    $septicTankModel->all(),
    new DateTimeImmutable('now')
);

// Stats (computed from the effective status so cards match the table)
$counts = \App\Policies\SepticTankPolicy::summarize($septicTanks);
$totalTanks = $counts['total'];
$goodStatus = $counts['good'];
$needsMaintenance = $counts['needs_maintenance'];
$criticalStatus = $counts['critical'];

$title = 'Septic Tank Registry';
?>

<!-- ============================================================ -->
<!-- 2. HTML + PHP EMBEDDED + Tailwind CSS                       -->
<!-- ============================================================ -->

<div class="flex-1 px-6 pt-[26px] pb-20 mb-10 flex flex-col min-h-0 overflow-hidden">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">Septic Tank Registry</h2>
            <p class="text-sm text-slate-500 mt-0.5">Manage septic tank registrations, details & maintenance history</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <button onclick="openSiphoningPolicyModal()"
                    class="px-4 py-2 bg-gradient-to-r from-teal-700 to-emerald-700 hover:from-teal-800 hover:to-emerald-800 text-white rounded-lg transition-colors text-sm font-semibold flex items-center gap-2 shadow-sm"
                    title="Septic Tank Siphoning Policy, Schedules & Legal Requirements">
                <i class="fa-solid fa-truck-droplet text-xs"></i> Siphoning Guidelines
            </button>
            <button onclick="exportTanksCSV()"
                    class="px-4 py-2 bg-white border border-slate-200 text-slate-700 rounded-lg hover:bg-slate-50 transition-colors text-sm font-semibold flex items-center gap-2"
                    title="Export to CSV" aria-label="Export septic tanks to CSV">
                <i class="fa-solid fa-file-csv text-xs"></i> Export
            </button>
            <button onclick="openRegisterTankModal()"
                    class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition-colors text-sm font-semibold flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-plus text-xs"></i> Register Tank
            </button>
        </div>
    </div>


    <!-- ============================================================ -->
    <!-- MODERN KPI CARDS - Updated to match design               -->
    <!-- ============================================================ -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <!-- Card 1: Total Tanks -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-blue-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                        <i class="fa-solid fa-water text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-slate-900"><?php echo $totalTanks; ?></p>
                        <p class="text-xs font-medium text-slate-500">Total Tanks</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-database mr-1" aria-hidden="true"></i>All tanks</span>
                    <span class="text-[10px] text-slate-400"><?php echo $goodStatus; ?> in good condition</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Good Status -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-emerald-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-emerald-200">
                        <i class="fa-solid fa-check-circle text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-emerald-600"><?php echo $goodStatus; ?></p>
                        <p class="text-xs font-medium text-slate-500">Good Status</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>Healthy</span>
                    <span class="text-[10px] text-slate-400">No issues detected</span>
                </div>
            </div>
        </div>

        <!-- Card 3: Needs Maintenance -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-amber-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-amber-200">
                        <i class="fa-solid fa-tools text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-amber-600"><?php echo $needsMaintenance; ?></p>
                        <p class="text-xs font-medium text-slate-500">Needs Maintenance</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-amber-100 text-amber-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-wrench mr-1" aria-hidden="true"></i>Attention</span>
                    <span class="text-[10px] text-slate-400">Action required</span>
                </div>
            </div>
        </div>

        <!-- Card 4: Critical -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-rose-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-rose-500 to-rose-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-rose-200">
                        <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-rose-600"><?php echo $criticalStatus; ?></p>
                        <p class="text-xs font-medium text-slate-500">Critical</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>Urgent</span>
                    <span class="text-[10px] text-slate-400">Immediate response</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Critical Alert -->
    <?php if ($criticalStatus > 0): ?>
    <div class="bg-rose-50 border border-rose-200 rounded-xl p-3 mb-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation text-rose-500 text-lg"></i>
            <span class="text-sm text-rose-700">
                <span class="font-bold"><?php echo $criticalStatus; ?></span> septic tank(s) require immediate attention
            </span>
        </div>
        <button onclick="document.getElementById('filterStatus').value='critical'; filterTanks();" 
                class="text-xs font-semibold text-rose-700 hover:text-rose-900 underline">
            View critical
        </button>
    </div>
    <?php endif; ?>

    <!-- Search & Filter -->
    <div class="bg-white rounded-xl shadow-xs p-4 border border-slate-200 mb-6">
        <div class="flex flex-col xl:flex-row items-stretch xl:items-center gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                </div>
                <input type="text"
                       id="searchTank"
                       placeholder="Search by tank ID, owner, or address..."
                       class="w-full pl-9 pr-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm transition bg-white">
            </div>
            <div class="flex gap-2 items-center flex-wrap sm:flex-nowrap shrink-0">
                <select id="filterStatus" class="w-32 px-3 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm bg-white text-slate-700 truncate">
                    <option value="">All Status</option>
                    <option value="good">Good</option>
                    <option value="needs_maintenance">Needs Maint.</option>
                    <option value="critical">Critical</option>
                </select>
                <select id="filterType" class="w-28 sm:w-32 px-3 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm bg-white text-slate-700 truncate">
                    <option value="">All Types</option>
                    <option value="Concrete">Concrete</option>
                    <option value="Plastic">Plastic</option>
                    <option value="Fiberglass">Fiberglass</option>
                </select>
                <select id="filterZone" onchange="onFilterZoneChange()" class="w-32 sm:w-36 px-3 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm bg-white text-slate-700 truncate">
                    <option value="">All Zones</option>
                    <option value="Zone 1">Zone 1 (Brgy 1–4)</option>
                    <option value="Zone 2">Zone 2 (Brgy 5–24)</option>
                    <option value="Zone 3">Zone 3 (Brgy 25–35)</option>
                    <option value="Zone 4">Zone 4 (Brgy 36–48)</option>
                    <option value="Zone 5">Zone 5 (Brgy 49–58)</option>
                    <option value="Zone 6">Zone 6 (Brgy 59–76)</option>
                    <option value="Zone 7">Zone 7 (Brgy 77–81)</option>
                    <option value="Zone 8">Zone 8 (Brgy 82–85)</option>
                    <option value="Zone 9">Zone 9 (Brgy 86–98)</option>
                    <option value="Zone 10">Zone 10 (Brgy 99–116)</option>
                    <option value="Zone 11">Zone 11 (Brgy 117–131)</option>
                    <option value="Zone 12">Zone 12 (Brgy 132–140)</option>
                    <option value="Zone 13">Zone 13 (Brgy 141–150)</option>
                    <option value="Zone 14">Zone 14 (Brgy 151–160)</option>
                    <option value="Zone 15">Zone 15 (Brgy 161–164)</option>
                    <option value="Zone 16">Zone 16 (Brgy 165 to 193 / Bagong Silang 176-A to 176-F)</option>
                </select>
                <select id="filterBarangay" class="w-36 sm:w-44 px-3 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm bg-white text-slate-700 truncate">
                    <option value="">All Barangays</option>
                    <?php echo render_barangay_options(); ?>
                </select>
                <button type="button" onclick="openSpecificDateModal()" id="specificDateBtn"
                        class="px-3.5 py-2 border border-slate-200 rounded-lg text-sm bg-white text-slate-700 hover:bg-slate-50 transition flex items-center gap-2 whitespace-nowrap shadow-2xs shrink-0">
                    <i class="fa-solid fa-calendar-days text-slate-400"></i>
                    <span id="specificDateLabel">Specific Date</span>
                    <span id="dateFilterBadge" class="hidden px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-brand-light text-brand-dark border border-brand-border">Active</span>
                </button>
            </div>
        </div>
    </div>

    <!-- View Mode Toolbar & Count Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-2.5">
            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Display Mode:</span>
            <div class="inline-flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200">
                <button type="button" id="viewModeTableBtn" onclick="switchViewMode('table')"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition shadow-xs bg-white text-slate-800"
                        title="Display as structured Table Grid (Recommended for large registries)">
                    <i class="fa-solid fa-table-list text-xs text-brand-medium"></i>
                    <span>Table Grid</span>
                </button>
                <button type="button" id="viewModeBoxBtn" onclick="switchViewMode('box')"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-500 hover:text-slate-800 transition"
                        title="Display as responsive Box Cards">
                    <i class="fa-solid fa-grip text-xs text-slate-400"></i>
                    <span>Box Grid</span>
                </button>
            </div>
        </div>
        <div class="text-xs text-slate-500 font-medium">
            Showing <span id="visibleTanksCount" class="font-bold text-slate-900"><?php echo count($septicTanks); ?></span> registered tank<?= count($septicTanks) === 1 ? '' : 's' ?>
        </div>
    </div>

    <!-- Tanks Table Grid (Default View) -->
    <div id="tanksTableContainer" class="bg-white rounded-2xl shadow-xs border border-slate-200 overflow-hidden mb-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] font-bold tracking-wider">
                    <tr>
                        <th scope="col" class="py-3 px-4">Tank ID & Owner</th>
                        <th scope="col" class="py-3 px-4">Location / Barangay</th>
                        <th scope="col" class="py-3 px-4">Type & Capacity</th>
                        <th scope="col" class="py-3 px-4">Last Maintenance</th>
                        <th scope="col" class="py-3 px-4 text-center">Status</th>
                        <th scope="col" class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="tanksTableBody" class="divide-y divide-slate-100 font-medium text-slate-700">
                    <?php foreach ($septicTanks as $tank): 
                        $statusClass = $tank['status'] === 'critical' 
                            ? 'bg-rose-50 text-rose-700 border-rose-200' 
                            : ($tank['status'] === 'needs_maintenance' 
                                ? 'bg-amber-50 text-amber-700 border-amber-200' 
                                : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                        $lat = (!empty($tank['latitude']) && is_numeric($tank['latitude'])) ? (float)$tank['latitude'] : 14.6538;
                        $lng = (!empty($tank['longitude']) && is_numeric($tank['longitude'])) ? (float)$tank['longitude'] : 120.9820;
                        $ownerJs = json_encode($tank['owner_name'] ?? 'Septic Tank');
                    ?>
                    <tr class="tank-row hover:bg-slate-50/70 transition"
                        data-owner="<?php echo htmlspecialchars(strtolower($tank['owner_name']), ENT_QUOTES, 'UTF-8'); ?>"
                        data-id="<?php echo htmlspecialchars($tank['tank_id'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-row-id="<?php echo (int)$tank['id']; ?>"
                        data-status="<?php echo htmlspecialchars($tank['status'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-type="<?php echo htmlspecialchars($tank['type'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-barangay="<?php echo htmlspecialchars($tank['barangay'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        data-maintenance-date="<?php echo htmlspecialchars($tank['last_maintenance'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        id="tank-row-<?php echo (int)$tank['id']; ?>">
                        
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-brand-light border border-brand-border flex items-center justify-center text-brand-dark font-bold text-xs flex-shrink-0">
                                    <?php echo strtoupper(substr($tank['owner_name'], 0, 2)); ?>
                                </div>
                                <div>
                                    <p class="font-bold text-slate-900 text-sm hover:text-brand-dark cursor-pointer" onclick="viewTank(<?php echo $tank['id']; ?>)"><?php echo htmlspecialchars($tank['owner_name']); ?></p>
                                    <div class="flex items-center gap-2 mt-0.5">
                                        <span class="font-mono text-[11px] text-slate-500 font-semibold"><?php echo htmlspecialchars($tank['tank_id']); ?></span>
                                        <span class="text-slate-300">•</span>
                                        <span class="text-[11px] text-slate-400 truncate max-w-[200px]"><?php echo htmlspecialchars($tank['address']); ?></span>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="flex flex-col">
                                <span class="font-semibold text-slate-800 text-xs"><?php echo htmlspecialchars($tank['barangay']); ?></span>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <button onclick="viewMap(<?php echo $lat; ?>, <?php echo $lng; ?>, <?php echo htmlspecialchars($ownerJs, ENT_QUOTES, 'UTF-8'); ?>)" 
                                            class="text-[11px] text-brand-medium hover:text-brand-dark flex items-center gap-1 transition">
                                        <i class="fa-solid fa-location-dot text-[10px]"></i> View Map
                                    </button>
                                </div>
                            </div>
                        </td>

                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="flex flex-col">
                                <span class="text-slate-800 font-medium"><?php echo htmlspecialchars($tank['type']); ?></span>
                                <span class="text-[11px] text-slate-500 font-semibold"><?php echo htmlspecialchars($tank['capacity']); ?></span>
                            </div>
                        </td>

                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="flex flex-col">
                                <span class="text-slate-800 font-medium">
                                    <?php echo !empty($tank['last_maintenance']) ? date('M d, Y', strtotime($tank['last_maintenance'])) : '<span class="text-slate-400 italic">None / Unscheduled</span>'; ?>
                                </span>
                                <?php if (!empty($tank['maintenance_frequency'])): ?>
                                    <span class="text-[10px] text-slate-400">Every <?php echo (int)$tank['maintenance_frequency']; ?> mos</span>
                                <?php endif; ?>
                            </div>
                        </td>

                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border <?php echo $statusClass; ?>">
                                <span class="w-1.5 h-1.5 rounded-full mr-1.5 <?php echo $tank['status'] === 'critical' ? 'bg-rose-500' : ($tank['status'] === 'needs_maintenance' ? 'bg-amber-500' : 'bg-emerald-500'); ?>"></span>
                                <?php echo str_replace('_', ' ', ucfirst($tank['status'])); ?>
                            </span>
                        </td>

                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1">
                                <button onclick="viewTank(<?php echo $tank['id']; ?>)" title="View Details"
                                        class="p-1.5 text-slate-500 hover:text-brand-dark hover:bg-slate-100 rounded-lg transition">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </button>
                                <button onclick="editTank(<?php echo $tank['id']; ?>)" title="Edit Tank"
                                        class="p-1.5 text-slate-500 hover:text-amber-600 hover:bg-slate-100 rounded-lg transition">
                                    <i class="fa-solid fa-pen text-xs"></i>
                                </button>
                                <button onclick="viewHistory(<?php echo $tank['id']; ?>)" title="Maintenance History"
                                        class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-slate-100 rounded-lg transition">
                                    <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tanks Grid (Box Grid View) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="tanksGrid" style="display: none;">
        <?php foreach ($septicTanks as $tank): ?>
        <div class="tank-card bg-white rounded-xl shadow-xs border border-slate-200 p-4 hover:shadow-md transition-all duration-200 <?php echo $tank['status'] === 'critical' ? 'border-l-4 border-l-rose-500' : ($tank['status'] === 'needs_maintenance' ? 'border-l-4 border-l-amber-500' : 'border-l-4 border-l-emerald-500'); ?>"
             data-owner="<?php echo htmlspecialchars(strtolower($tank['owner_name']), ENT_QUOTES, 'UTF-8'); ?>"
             data-id="<?php echo htmlspecialchars($tank['tank_id'], ENT_QUOTES, 'UTF-8'); ?>"
             data-row-id="<?php echo (int)$tank['id']; ?>"
             data-status="<?php echo htmlspecialchars($tank['status'], ENT_QUOTES, 'UTF-8'); ?>"
             data-type="<?php echo htmlspecialchars($tank['type'], ENT_QUOTES, 'UTF-8'); ?>"
             data-barangay="<?php echo htmlspecialchars($tank['barangay'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
             data-maintenance-date="<?php echo htmlspecialchars($tank['last_maintenance'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
             id="tank-card-<?php echo (int)$tank['id']; ?>">
            
            <!-- Header -->
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-full bg-brand-light border border-brand-border flex items-center justify-center text-brand-dark font-bold text-sm flex-shrink-0">
                        <?php echo strtoupper(substr($tank['owner_name'], 0, 2)); ?>
                    </div>
                    <div>
                        <p class="font-semibold text-slate-800 text-sm"><?php echo $tank['owner_name']; ?></p>
                        <p class="text-xs text-slate-400"><?php echo $tank['tank_id']; ?></p>
                    </div>
                </div>
                <?php
                    $statusColors = [
                        'good' => 'bg-emerald-100 text-emerald-700',
                        'needs_maintenance' => 'bg-amber-100 text-amber-700',
                        'critical' => 'bg-rose-100 text-rose-700'
                    ];
                ?>
                <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $statusColors[$tank['status']] ?? $statusColors['good']; ?>">
                    <?php echo str_replace('_', ' ', ucfirst($tank['status'])); ?>
                </span>
            </div>
            
            <!-- Details -->
            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-500">Address</span>
                    <span class="text-slate-800 text-xs text-right"><?php echo $tank['address']; ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Type</span>
                    <span class="text-slate-800 text-xs"><?php echo $tank['type']; ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Capacity</span>
                    <span class="text-slate-800 text-xs font-semibold"><?php echo $tank['capacity']; ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Last Maintenance</span>
                    <span class="text-slate-800 text-xs"><?php echo !empty($tank['last_maintenance']) ? date('M d, Y', strtotime($tank['last_maintenance'])) : '<span class="text-slate-400 italic">None / Unscheduled</span>'; ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Barangay</span>
                    <span class="text-slate-800 text-xs"><?php echo str_replace('Barangay ', '', $tank['barangay']); ?></span>
                </div>
            </div>
            
            <!-- Location -->
            <div class="mt-2 pt-2 border-t border-slate-100 flex items-center gap-2 text-xs text-slate-400">
                <?php
                    $lat = (!empty($tank['latitude']) && is_numeric($tank['latitude'])) ? (float)$tank['latitude'] : 14.6538;
                    $lng = (!empty($tank['longitude']) && is_numeric($tank['longitude'])) ? (float)$tank['longitude'] : 120.9820;
                    $ownerJs = json_encode($tank['owner_name'] ?? 'Septic Tank');
                ?>
                <span><?php echo htmlspecialchars((string)($tank['latitude'] ?? '14.6538')); ?>, <?php echo htmlspecialchars((string)($tank['longitude'] ?? '120.9820')); ?></span>
                <button onclick="viewMap(<?php echo $lat; ?>, <?php echo $lng; ?>, <?php echo htmlspecialchars($ownerJs, ENT_QUOTES, 'UTF-8'); ?>)" 
                        class="ml-auto text-brand-medium hover:text-brand-dark transition">
                    <i class="fa-solid fa-map"></i> View Map
                </button>
            </div>
            
            <!-- Actions -->
            <div class="mt-3 pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button onclick="viewTank(<?php echo $tank['id']; ?>)"
                        class="px-3 py-1.5 text-xs font-semibold text-brand-medium hover:bg-brand-light rounded-lg transition">
                    <i class="fa-solid fa-eye mr-1"></i> View
                </button>
                <button onclick="editTank(<?php echo $tank['id']; ?>)"
                        class="px-3 py-1.5 text-xs font-semibold text-slate-500 hover:bg-slate-100 rounded-lg transition">
                    <i class="fa-solid fa-pen mr-1"></i> Edit
                </button>
                <button onclick="viewHistory(<?php echo $tank['id']; ?>)"
                        class="px-3 py-1.5 text-xs font-semibold text-blue-600 hover:bg-blue-50 rounded-lg transition">
                    <i class="fa-solid fa-clock-rotate-left mr-1"></i> History
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Empty state -->
    <div id="emptyState" class="hidden flex-col items-center justify-center py-14 text-center">
        <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center mb-3">
            <i class="fa-solid fa-water text-slate-400"></i>
        </div>
        <p class="text-sm font-semibold text-slate-600">No tanks match your filters</p>
        <p class="text-xs text-slate-400 mt-1">Try adjusting your search or clearing filters</p>
        <button onclick="resetFilters()" class="mt-3 text-xs font-semibold text-brand-medium hover:text-brand-dark">Clear all filters</button>
    </div>

    <!-- Pagination -->
    <div class="mt-4 px-4 py-3 border-t border-slate-200 flex flex-col sm:flex-row justify-between items-center gap-3 bg-white rounded-xl shadow-xs">
        <p class="text-xs text-slate-500">
            Showing <span class="font-semibold text-slate-700">1</span> to
            <span class="font-semibold text-slate-700"><?php echo $totalTanks; ?></span> of
            <span class="font-semibold text-slate-700"><?php echo $totalTanks; ?></span> tanks
        </p>
        <div class="flex gap-1">
            <button class="px-3 py-1.5 rounded-lg text-sm bg-slate-100 text-slate-300 cursor-not-allowed" disabled>
                <i class="fa-solid fa-chevron-left text-xs"></i>
            </button>
            <button class="px-3 py-1.5 rounded-lg text-sm font-medium bg-brand-dark text-white">1</button>
            <button class="px-3 py-1.5 rounded-lg text-sm font-medium bg-white border border-slate-200 text-slate-600 hover:bg-slate-100">
                <i class="fa-solid fa-chevron-right text-xs"></i>
            </button>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- REGISTER TANK MODAL                                          -->
<!-- ============================================================ -->
<div id="registerTankModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-plus text-brand-medium"></i>
                Register Septic Tank
            </h3>
            <button onclick="closeModal('registerTankModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="registerTankForm" class="p-6 space-y-4" onsubmit="saveTankRegistration(event)">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Owner Name</label>
                <input type="text" id="tank_owner" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Address</label>
                <input type="text" id="tank_address" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <!-- HIERARCHICAL ZONE & BARANGAY SELECTION -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Zone</label>
                    <select id="tank_zone" onchange="onZoneChange('tank_zone', 'tank_barangay')" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                        <option value="">All Zones (Select Zone)</option>
                        <option value="Zone 1">Zone 1 (Brgy 1 to 4)</option>
                        <option value="Zone 2">Zone 2 (Brgy 5 to 24)</option>
                        <option value="Zone 3">Zone 3 (Brgy 25 to 35)</option>
                        <option value="Zone 4">Zone 4 (Brgy 36 to 48)</option>
                        <option value="Zone 5">Zone 5 (Brgy 49 to 58)</option>
                        <option value="Zone 6">Zone 6 (Brgy 59 to 76)</option>
                        <option value="Zone 7">Zone 7 (Brgy 77 to 81)</option>
                        <option value="Zone 8">Zone 8 (Brgy 82 to 85)</option>
                        <option value="Zone 9">Zone 9 (Brgy 86 to 98)</option>
                        <option value="Zone 10">Zone 10 (Brgy 99 to 116)</option>
                        <option value="Zone 11">Zone 11 (Brgy 117 to 131)</option>
                        <option value="Zone 12">Zone 12 (Brgy 132 to 140)</option>
                        <option value="Zone 13">Zone 13 (Brgy 141 to 150)</option>
                        <option value="Zone 14">Zone 14 (Brgy 151 to 160)</option>
                        <option value="Zone 15">Zone 15 (Brgy 161 to 164)</option>
                        <option value="Zone 16">Zone 16 (Brgy 165 to 193 / Bagong Silang 176-A to 176-F)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Barangay <span class="text-rose-500">*</span></label>
                    <select id="tank_barangay" onchange="onBarangayChange('tank_barangay', 'tank_zone')" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                        <option value="">Select Barangay</option>
                        <?php echo render_barangay_options(); ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Capacity</label>
                    <select id="tank_capacity" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                        <option value="500L">500L</option>
                        <option value="800L">800L</option>
                        <option value="1000L">1000L</option>
                        <option value="1200L" selected>1200L</option>
                        <option value="1500L">1500L</option>
                        <option value="2000L">2000L</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Type</label>
                    <select id="tank_type" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                        <option value="Concrete">Concrete</option>
                        <option value="Plastic">Plastic</option>
                        <option value="Fiberglass">Fiberglass</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Installation Year</label>
                <input type="number" id="tank_year" min="2000" max="<?php echo date('Y'); ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">
                    Household Occupants / Policy Sizing
                </label>
                <select id="tank_occupants" onchange="applyOccupantSiphoningRecommendation(this.value, 'tank_frequency')" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                    <option value="">Select household size to auto-set policy schedule...</option>
                    <option value="5">5+ people (Policy: Every 3 Years / 36 months)</option>
                    <option value="3">2–4 people (Policy: Every 5 Years / 60 months)</option>
                    <option value="1">1 person (Policy: Every 5 Years / 60 months)</option>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Maintenance Frequency (months)</label>
                    <select id="tank_frequency" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                        <option value="6">6 months (High Commercial load)</option>
                        <option value="12">12 months (Annual)</option>
                        <option value="24">24 months (2 years)</option>
                        <option value="36" selected>36 months (3 yrs - 5+ occupants)</option>
                        <option value="60">60 months (5 yrs - 1-4 residential occupants)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Status</label>
                    <select id="tank_status" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                        <option value="good">Good</option>
                        <option value="needs_maintenance">Needs Maintenance</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
            </div>
            <div class="p-2.5 rounded-lg bg-teal-50/70 border border-teal-200 text-[11px] text-teal-900 flex items-start gap-2">
                <i class="fa-solid fa-circle-info text-teal-600 mt-0.5"></i>
                <span><strong>Policy Standard:</strong> Desludge every 3 years for 5+ occupants or commercial establishments; every 5 years for 1–4 residential occupants (PD 856 / RA 9275). Applies city-wide across North & South Caloocan.</span>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Notes</label>
                <textarea id="tank_notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none" placeholder="Additional notes..."></textarea>
            </div>

            <!-- PD 856 / RA 9275 Septic Compliance Verification Checklist -->
            <div class="p-3.5 bg-emerald-50/70 border border-emerald-200 rounded-xl space-y-2 text-xs text-slate-700">
                <div class="flex items-center justify-between pb-1 border-b border-emerald-200/60">
                    <span class="font-bold text-emerald-900 uppercase tracking-wide flex items-center gap-1.5 text-[11px]">
                        <i class="fa-solid fa-clipboard-check text-emerald-700"></i>
                        PD 856 / RA 9275 Septic Compliance Checklist
                    </span>
                    <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-full text-[10px] font-bold">Mandatory</span>
                </div>
                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" id="policy_chamber_check" required class="mt-0.5 w-4 h-4 rounded border-slate-300 text-brand-dark focus:ring-brand-medium">
                    <span><strong>Watertight design:</strong> Multi-chamber watertight septic tank verified (No bottomless cesspools or direct untreated discharge)</span>
                </label>
                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" id="policy_setback_check" required class="mt-0.5 w-4 h-4 rounded border-slate-300 text-brand-dark focus:ring-brand-medium">
                    <span><strong>Setback distance:</strong> Safe setback distance from drinking water wells &amp; property lines verified per PD 856 IRR</span>
                </label>
                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" id="policy_manhole_check" required class="mt-0.5 w-4 h-4 rounded border-slate-300 text-brand-dark focus:ring-brand-medium">
                    <span><strong>Desludging access:</strong> Accessible desludging manhole and inspection port confirmed unblocked</span>
                </label>
                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" id="policy_clearance_check" required class="mt-0.5 w-4 h-4 rounded border-slate-300 text-brand-dark focus:ring-brand-medium">
                    <span><strong>Sanitary clearance:</strong> Sanitary / plumbing building installation clearance verified on site</span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeModal('registerTankModal')"
                        class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold">
                    <i class="fa-solid fa-plus mr-1.5"></i> Register
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================ -->
<!-- EDIT TANK MODAL                                              -->
<!-- ============================================================ -->
<div id="editTankModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900 flex items-center gap-2"><i class="fa-solid fa-pen text-brand-medium"></i> Edit Septic Tank</h3>
            <button type="button" onclick="closeModal('editTankModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form class="p-6 space-y-4" onsubmit="saveTankEdit(event)">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" id="edit_tank_id">
            <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Owner Name</label><input type="text" id="edit_tank_owner" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm"></div>
            <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Address</label><input type="text" id="edit_tank_address" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm"></div>
            <!-- HIERARCHICAL ZONE & BARANGAY SELECTION -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Zone</label>
                    <select id="edit_tank_zone" onchange="onZoneChange('edit_tank_zone', 'edit_tank_barangay')" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                        <option value="">All Zones (Select Zone)</option>
                        <option value="Zone 1">Zone 1 (Brgy 1 to 4)</option>
                        <option value="Zone 2">Zone 2 (Brgy 5 to 24)</option>
                        <option value="Zone 3">Zone 3 (Brgy 25 to 35)</option>
                        <option value="Zone 4">Zone 4 (Brgy 36 to 48)</option>
                        <option value="Zone 5">Zone 5 (Brgy 49 to 58)</option>
                        <option value="Zone 6">Zone 6 (Brgy 59 to 76)</option>
                        <option value="Zone 7">Zone 7 (Brgy 77 to 81)</option>
                        <option value="Zone 8">Zone 8 (Brgy 82 to 85)</option>
                        <option value="Zone 9">Zone 9 (Brgy 86 to 98)</option>
                        <option value="Zone 10">Zone 10 (Brgy 99 to 116)</option>
                        <option value="Zone 11">Zone 11 (Brgy 117 to 131)</option>
                        <option value="Zone 12">Zone 12 (Brgy 132 to 140)</option>
                        <option value="Zone 13">Zone 13 (Brgy 141 to 150)</option>
                        <option value="Zone 14">Zone 14 (Brgy 151 to 160)</option>
                        <option value="Zone 15">Zone 15 (Brgy 161 to 164)</option>
                        <option value="Zone 16">Zone 16 (Brgy 165 to 193 / Bagong Silang 176-A to 176-F)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Barangay <span class="text-rose-500">*</span></label>
                    <select id="edit_tank_barangay" onchange="onBarangayChange('edit_tank_barangay', 'edit_tank_zone')" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                        <option value="">Select Barangay</option>
                        <?php echo render_barangay_options(); ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Capacity</label><select id="edit_tank_capacity" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"><option>500L</option><option>800L</option><option>1000L</option><option>1200L</option><option>1500L</option><option>2000L</option></select></div>
                <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Type</label><select id="edit_tank_type" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"><option>Concrete</option><option>Plastic</option><option>Fiberglass</option></select></div>
                <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Last Maintenance</label><input type="date" id="edit_tank_maintenance" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm"></div>
                <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Frequency (months)</label><select id="edit_tank_frequency" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"><option value="6">6 months</option><option value="12">12 months</option><option value="24">24 months</option><option value="36">36 months (3 yrs - 5+ occupants)</option><option value="60">60 months (5 yrs - 2-4 occupants)</option></select></div>
            </div>
            <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Status</label><select id="edit_tank_status" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"><option value="good">Good</option><option value="needs_maintenance">Needs Maintenance</option><option value="critical">Critical</option></select></div>
            <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Notes</label><textarea id="edit_tank_notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm"></textarea></div>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" onclick="closeModal('editTankModal')" class="px-4 py-2 border border-slate-200 rounded-lg text-sm font-semibold">Cancel</button><button type="submit" class="px-4 py-2 bg-brand-dark text-white rounded-lg text-sm font-semibold">Save Changes</button></div>
        </form>
    </div>
</div>

<!-- ============================================================ -->
<!-- VIEW TANK MODAL                                              -->
<!-- ============================================================ -->
<div id="viewTankModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900">Septic Tank Details</h3>
            <button onclick="closeModal('viewTankModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div id="tankDetailsContent" class="p-6">
            <div class="flex items-center justify-center py-10 text-slate-400 text-sm">
                <i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading...
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- HISTORY MODAL                                                -->
<!-- ============================================================ -->
<div id="historyModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-brand-medium"></i>
                Tank History
            </h3>
            <button onclick="closeModal('historyModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div id="historyContent" class="p-6">
            <div class="flex items-center justify-center py-10 text-slate-400 text-sm">
                <i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading...
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MAP MODAL                                                    -->
<!-- ============================================================ -->
<div id="mapModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-map text-brand-medium"></i>
                Location Map
            </h3>
            <button onclick="closeModal('mapModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div id="mapContent" class="p-6">
            <div class="mb-3 flex justify-between items-center text-xs text-slate-500">
                <span id="mapLocation" class="font-semibold text-slate-700">Location map</span>
                <span id="mapCoordinates" class="font-mono text-slate-400">Lat: 0, Lng: 0</span>
            </div>
            <div id="leafletMap" class="w-full h-80 rounded-xl border border-slate-200 shadow-inner z-10"></div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- SPECIFIC DATE FILTER MODAL                                   -->
<!-- ============================================================ -->
<div id="specificDateModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
            <h3 class="font-bold text-slate-900 flex items-center gap-2 text-sm">
                <i class="fa-solid fa-calendar-days text-brand-medium"></i> Filter by Maintenance Date
            </h3>
            <button onclick="closeModal('specificDateModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Quick Date Presets</label>
                <div class="grid grid-cols-3 gap-2 mb-2">
                    <button type="button" onclick="setQuickDate('today')" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 hover:border-brand-medium transition text-center">Today</button>
                    <button type="button" onclick="setQuickDate('this_month')" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 hover:border-brand-medium transition text-center">This Month</button>
                    <button type="button" onclick="setQuickDate('this_year')" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 hover:border-brand-medium transition text-center">This Year</button>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Date From</label>
                <input type="date" id="modalFilterDateFrom" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Date To</label>
                <input type="date" id="modalFilterDateTo" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div id="modalDateError" class="hidden p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-600 flex items-center gap-1.5">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>The start date cannot be after the end date.</span>
            </div>
        </div>
        <div class="flex items-center justify-between gap-2 px-6 pb-6 pt-3 border-t border-slate-100 bg-slate-50/50">
            <button type="button" onclick="clearSpecificDateFilter()" class="px-4 py-2 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 transition text-xs font-semibold">Clear Filter</button>
            <div class="flex gap-2">
                <button type="button" onclick="closeModal('specificDateModal')" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-xs font-semibold">Cancel</button>
                <button type="button" onclick="applySpecificDateFilter()" class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-xs font-semibold shadow-xs">Apply Date Filter</button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- SIPHONING POLICY & STANDARDS VIEW COMPONENT                   -->
<!-- Decoupled clean architecture component: SepticSiphoningPolicy -->
<!-- ============================================================ -->
<?php include __DIR__ . '/components/siphoning_policy_modal.php'; ?>

<!-- Toast notification -->
<div id="toast" class="hidden fixed bottom-6 right-6 z-[60] px-4 py-3 rounded-lg shadow-lg text-sm font-semibold text-white items-center gap-2">
    <i class="fa-solid fa-circle-check"></i>
    <span id="toastMessage"></span>
</div>

<!-- Leaflet CSS & JS for Interactive Map -->
<link rel="stylesheet" href="<?= site_url('assets/css/leaflet.css'); ?>" />
<script src="<?= site_url('assets/js/leaflet.js'); ?>"></script>
<script src="<?= site_url('assets/js/common.js'); ?>"></script>
<script>
    let TANKS = <?php echo json_encode(array_column($septicTanks, null, 'id'), JSON_PRETTY_PRINT | JSON_NUMERIC_CHECK); ?>;

    function openSiphoningPolicyModal() {
        openModal('siphoningPolicyModal');
    }
    window.openSiphoningPolicyModal = openSiphoningPolicyModal;

    function runSiphoningCalculator() {
        const occ = parseInt(document.getElementById('policyCalculatorOccupants')?.value || '5', 10);
        const lastDateInput = document.getElementById('policyCalculatorLastDate')?.value || '';
        const resultContainer = document.getElementById('calculatorResult');
        if (!resultContainer) return;

        const intervalMonths = occ >= 5 ? 36 : 60;
        const intervalYears = occ >= 5 ? 3 : 5;
        const householdLabel = occ >= 5 ? '5+ people in the house' : (occ === 1 ? '1 person' : '2–4 people in the house');

        if (!lastDateInput) {
            resultContainer.innerHTML = `
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-lg bg-teal-100 text-teal-800 flex items-center justify-center flex-shrink-0 font-bold text-sm">
                        <i class="fa-solid fa-calculator"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-800 text-sm">Schedule: Every ${intervalYears} Years (${intervalMonths} months)</span>
                            <span class="px-2 py-0.5 bg-teal-50 border border-teal-200 text-teal-800 rounded text-[10px] font-black">${householdLabel}</span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Please enter your <strong>Last Siphoned Date</strong> above to calculate your live status, countdown, and actionable steps.</p>
                    </div>
                </div>
            `;
            return;
        }

        const lastDate = new Date(lastDateInput);
        if (isNaN(lastDate.getTime())) return;

        // CALCULATE: Next Due = Last + 3 years (if 5+ people) ELSE + 5 years
        const nextDueDate = new Date(lastDate);
        nextDueDate.setMonth(nextDueDate.getMonth() + intervalMonths);

        const today = new Date();
        today.setHours(0, 0, 0, 0);
        nextDueDate.setHours(0, 0, 0, 0);

        // CHECK STATUS: Compare Next Due vs Today
        const diffMs = nextDueDate.getTime() - today.getTime();
        const daysLeft = Math.ceil(diffMs / (1000 * 60 * 60 * 24));
        const formattedNextDue = nextDueDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

        if (daysLeft < 0) {
            // -> IF past due = OVERDUE
            // -> Action: Red URGENT alert, "Overdue!", show Private option P3.5k-6k
            const daysOverdue = Math.abs(daysLeft);
            resultContainer.innerHTML = `
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3 p-3.5 rounded-xl bg-rose-50 border border-rose-300">
                        <div class="flex items-start gap-2.5">
                            <span class="w-7 h-7 rounded-lg bg-rose-600 text-white flex items-center justify-center flex-shrink-0 font-bold text-xs">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                            </span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 bg-rose-600 text-white rounded text-[10px] font-black uppercase tracking-wider">Overdue!</span>
                                    <span class="font-extrabold text-rose-900 text-sm">Past Due by ${daysOverdue} day${daysOverdue === 1 ? '' : 's'}</span>
                                </div>
                                <p class="text-xs text-rose-800 mt-0.5 font-medium">Next Due was: <strong>${formattedNextDue}</strong> (${intervalYears}-year cycle for ${householdLabel}).</p>
                                <p class="text-[11px] text-rose-700 mt-1">
                                    <strong>Red URGENT Alert:</strong> Tank is past scheduled capacity. Expedited service recommended.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Private Option Card (P3.5k - P6k) -->
                    <div class="p-3.5 bg-amber-50/80 border border-amber-200 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="text-xs text-slate-700">
                            <span class="font-bold text-slate-900 flex items-center gap-1.5">
                                <i class="fa-solid fa-truck-droplet text-amber-600"></i> Expedited Private Siphoning (DENR-Accredited)
                            </span>
                            <span class="text-[11px] text-slate-500 block">Prevailing commercial rate: <strong>₱3,500 to ₱6,000 per truck</strong></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="openBookServiceAction('private')" class="px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold transition flex items-center gap-1.5 shadow-xs">
                                <i class="fa-solid fa-calendar-plus"></i> Book Siphoning Now
                            </button>
                        </div>
                    </div>

                    <!-- COMPLETE -> Update Last Siphoned Date -> Loop back to START -->
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                        <span>Already had it siphoned?</span>
                        <button type="button" onclick="recordSiphoningCompletedToday()" class="text-teal-700 hover:text-teal-900 font-bold hover:underline flex items-center gap-1">
                            <i class="fa-solid fa-circle-check"></i> Mark Service Completed Today (Loop back to START) &rarr;
                        </button>
                    </div>
                </div>
            `;
        } else if (daysLeft <= 90) {
            // -> IF <=90 days left = DUE_SOON
            // -> Action: Yellow alert and "Book Soon" notice.
            resultContainer.innerHTML = `
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3 p-3.5 rounded-xl bg-amber-50 border border-amber-300">
                        <div class="flex items-start gap-2.5">
                            <span class="w-7 h-7 rounded-lg bg-amber-500 text-white flex items-center justify-center flex-shrink-0 font-bold text-xs">
                                <i class="fa-solid fa-clock"></i>
                            </span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 bg-amber-500 text-white rounded text-[10px] font-black uppercase tracking-wider">Book Soon</span>
                                    <span class="font-extrabold text-amber-900 text-sm">Due in ${daysLeft} day${daysLeft === 1 ? '' : 's'} (${formattedNextDue})</span>
                                </div>
                                <p class="text-xs text-amber-800 mt-0.5 font-medium">Within 90-day booking window for ${intervalYears}-year cycle (${householdLabel}).</p>
                                <p class="text-[11px] text-amber-700 mt-1">
                                    <strong>Yellow Alert:</strong> Book soon to schedule your free 5-year regular desludging via your water concessionaire.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Concessionaires Hotlines Card -->
                    <div class="p-3.5 bg-teal-50/70 border border-teal-200 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="text-xs text-slate-700">
                            <span class="font-bold text-teal-900 flex items-center gap-1.5">
                                <i class="fa-solid fa-phone text-teal-600"></i> Free Concessionaire Desludging
                            </span>
                            <span class="text-[11px] text-slate-500 block">Coordinate with the City sanitation office for desludging service.</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="openBookServiceAction('concessionaire')" class="px-3 py-1.5 bg-teal-700 hover:bg-teal-800 text-white rounded-lg text-xs font-bold transition">Book Service</button>
                        </div>
                    </div>

                    <!-- COMPLETE -> Update Last Siphoned Date -> Loop back to START -->
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                        <span>Already completed?</span>
                        <button type="button" onclick="recordSiphoningCompletedToday()" class="text-teal-700 hover:text-teal-900 font-bold hover:underline flex items-center gap-1">
                            <i class="fa-solid fa-circle-check"></i> Mark Service Completed Today (Loop back to START) &rarr;
                        </button>
                    </div>
                </div>
            `;
        } else {
            // -> IF >90 days left = OK
            // -> Action: Green badge, do nothing
            resultContainer.innerHTML = `
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3 p-3.5 rounded-xl bg-emerald-50 border border-emerald-300">
                        <div class="flex items-start gap-2.5">
                            <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center flex-shrink-0 font-bold text-xs">
                                <i class="fa-solid fa-check"></i>
                            </span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 bg-emerald-600 text-white rounded text-[10px] font-black uppercase tracking-wider">OK</span>
                                    <span class="font-extrabold text-emerald-900 text-sm">Compliant (${daysLeft} days remaining)</span>
                                </div>
                                <p class="text-xs text-emerald-800 mt-0.5 font-medium">Next Due: <strong>${formattedNextDue}</strong> (${intervalYears}-year cycle for ${householdLabel}).</p>
                                <p class="text-[11px] text-emerald-700 mt-1">
                                    <strong>Green Badge:</strong> Septic tank is in good condition. <strong>Do nothing at this time.</strong>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }
    }
    window.runSiphoningCalculator = runSiphoningCalculator;

    function openBookServiceAction(type) {
        if (type === 'concessionaire') {
            window.location.href = 'tel:1626';
        } else {
            window.location.href = 'services_management.php?tab=requests&service=siphoning';
        }
    }
    window.openBookServiceAction = openBookServiceAction;

    function recordSiphoningCompletedToday() {
        const todayStr = new Date().toISOString().split('T')[0];
        const dateInput = document.getElementById('policyCalculatorLastDate');
        if (dateInput) {
            dateInput.value = todayStr;
        }
        showToast('Siphoning recorded as completed! Next due date recalculated and status reset to OK.', 'success');
        runSiphoningCalculator();
    }
    window.recordSiphoningCompletedToday = recordSiphoningCompletedToday;

    function evaluateWarningSignsTriage() {
        const checkboxes = document.querySelectorAll('input[name="warning_sign_check"]:checked');
        const alertBox = document.getElementById('diagnosticTriageAlert');
        if (!alertBox) return;

        if (checkboxes.length > 0) {
            alertBox.classList.remove('hidden');
        } else {
            alertBox.classList.add('hidden');
        }
    }
    window.evaluateWarningSignsTriage = evaluateWarningSignsTriage;

    function applyOccupantSiphoningRecommendation(occupants, selectId) {
        const select = document.getElementById(selectId);
        if (!select) return;
        const occ = parseInt(occupants, 10);
        if (occ >= 5) {
            select.value = '36';
        } else if (occ > 0) {
            select.value = '60';
        }
    }
    window.applyOccupantSiphoningRecommendation = applyOccupantSiphoningRecommendation;

    // Modal functions, toast, sanitizeHTML provided by common.js

    // ============================================================
    // VIEW TANK
    // ============================================================
    function viewTank(id) {
        openModal('viewTankModal');
        const t = TANKS[id];
        if (!t) return;

        setTimeout(() => {
            const statusColors = {
                good: 'bg-emerald-100 text-emerald-700',
                needs_maintenance: 'bg-amber-100 text-amber-700',
                critical: 'bg-rose-100 text-rose-700'
            };
            // Use sanitizeHTML() to prevent XSS
            const tOwner = sanitizeHTML(t.owner_name);
            const tTankId = sanitizeHTML(t.tank_id);
            const tType = sanitizeHTML(t.type);
            const tAddress = sanitizeHTML(t.address);
            const tBarangay = sanitizeHTML(t.barangay);
            const tCap = sanitizeHTML(t.capacity);
            const tNotes = sanitizeHTML(t.notes);
            const tStatus = sanitizeHTML(t.status);
            const currentYear = new Date().getFullYear();
            const tankAge = t.installation_year ? (currentYear - t.installation_year) + ' yrs old' : 'N/A';

            const historyHtml = (t.history || []).map(h => `
                <div class="flex items-center justify-between p-2 bg-white rounded-lg border border-slate-200">
                    <div>
                        <p class="font-semibold text-slate-800 text-sm">${sanitizeHTML(h.type)}</p>
                        <p class="text-xs text-slate-500">${sanitizeHTML(h.notes)}</p>
                    </div>
                    <span class="text-xs text-slate-400">${new Date(h.date).toLocaleDateString()}</span>
                </div>
            `).join('');

            document.getElementById('tankDetailsContent').innerHTML = `
                <div class="space-y-4">
                    <div class="flex items-center gap-4 pb-4 border-b border-slate-200">
                        <div class="w-14 h-14 rounded-full bg-brand-light border border-brand-border flex items-center justify-center text-brand-dark font-bold text-xl flex-shrink-0">
                            ${tOwner.charAt(0)}
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-900">${tOwner}</h4>
                            <p class="text-sm text-slate-500">${tTankId} &bull; ${tType}</p>
                            <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold mt-1 ${statusColors[t.status] || statusColors.good}">
                                ${tStatus.replace('_', ' ').toUpperCase()}
                            </span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div><p class="text-xs text-slate-400 font-semibold">Address</p><p class="text-sm text-slate-800">${tAddress}</p></div>
                        <div><p class="text-xs text-slate-400 font-semibold">Barangay</p><p class="text-sm text-slate-800">${tBarangay}</p></div>
                        <div><p class="text-xs text-slate-400 font-semibold">Capacity</p><p class="text-sm text-slate-800 font-bold">${tCap}</p></div>
                        <div><p class="text-xs text-slate-400 font-semibold">Type & Age</p><p class="text-sm text-slate-800">${tType} (${tankAge})</p></div>
                        <div><p class="text-xs text-slate-400 font-semibold">Installed Year</p><p class="text-sm text-slate-800">${t.installation_year || 'N/A'}</p></div>
                        <div><p class="text-xs text-slate-400 font-semibold">Last Maintenance</p><p class="text-sm text-slate-800">${t.last_maintenance ? new Date(t.last_maintenance).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '<span class="text-slate-400 italic">None / Unscheduled</span>'}</p></div>
                        <div><p class="text-xs text-slate-400 font-semibold">Frequency</p><p class="text-sm text-slate-800">Every ${t.maintenance_frequency} months</p></div>
                        <div><p class="text-xs text-slate-400 font-semibold">Location</p><p class="text-sm text-slate-800 font-mono text-xs">${t.latitude}, ${t.longitude}</p></div>
                    </div>
                    ${tNotes ? `<div class="bg-slate-50 rounded-xl p-4 border border-slate-200"><h5 class="text-sm font-bold text-slate-700 mb-2">Notes</h5><p class="text-sm text-slate-800">${tNotes}</p></div>` : ''}
                    <div class="bg-emerald-50/70 rounded-xl p-4 border border-emerald-200">
                        <div class="flex items-center justify-between mb-1.5">
                            <h5 class="text-xs font-bold text-emerald-900 flex items-center gap-1.5">
                                <i class="fa-solid fa-truck-droplet text-emerald-700"></i> Desludging & Siphoning Policy Guidance
                            </h5>
                            <button type="button" onclick="openSiphoningPolicyModal()" class="text-[11px] font-bold text-teal-800 hover:text-teal-950 underline">
                                View Full Policy &rarr;
                            </button>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            <strong>Standard Desludging:</strong> Every 3 yrs (5+ occupants) or 5 yrs (2–4 occupants). 
                            Applies city-wide across North and South Caloocan.
                            Must hire DENR-accredited haulers with vacuum tanker trucks. Siphon immediately if slow draining, foul odor, or water backflow occurs.
                        </p>
                    </div>
                    <div class="bg-brand-light/40 rounded-xl p-4 border border-brand-border">
                        <h5 class="text-sm font-bold text-slate-700 mb-2"><i class="fa-solid fa-arrows-rotate mr-1" aria-hidden="true"></i>Maintenance History</h5>
                        <div class="space-y-2">${historyHtml || '<p class="text-xs text-slate-400">No history available</p>'}</div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
                        <button onclick="closeModal('viewTankModal')" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">Close</button>
                        <button onclick="scheduleServiceForTank('${sanitizeAttr(t.tank_id)}')" class="px-4 py-2 bg-brand-medium text-white rounded-lg hover:bg-brand-dark transition text-sm font-semibold"><i class="fa-solid fa-calendar-plus mr-1.5"></i> Schedule Service</button>
                        <button onclick="closeModal('viewTankModal'); viewMap(${Number(t.latitude) || 14.6538}, ${Number(t.longitude) || 120.9820}, ${JSON.stringify(t.owner_name || 'Septic Tank')})" class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold"><i class="fa-solid fa-map mr-1.5"></i> View Map</button>
                    </div>
                </div>
            `;
        }, 300);
    }

    function scheduleServiceForTank(tankId) {
        window.location.href = `maintenance.php?tank_id=${encodeURIComponent(tankId)}`;
    }

    // ============================================================
    // VIEW HISTORY
    // ============================================================
    function viewHistory(id) {
        openModal('historyModal');
        const t = TANKS[id];
        if (!t) return;

        setTimeout(() => {
            const tOwner = sanitizeHTML(t.owner_name);
            const tTankId = sanitizeHTML(t.tank_id);
            const historyHtml = (t.history || []).map(h => `
                <div class="flex items-center justify-between p-3 bg-white rounded-lg border border-slate-200">
                    <div>
                        <p class="font-semibold text-slate-800 text-sm">${sanitizeHTML(h.type)}</p>
                        <p class="text-xs text-slate-500">${sanitizeHTML(h.notes)}</p>
                    </div>
                    <span class="text-xs text-slate-400">${new Date(h.date).toLocaleDateString()}</span>
                </div>
            `).join('');

            document.getElementById('historyContent').innerHTML = `
                <div class="space-y-4">
                    <div class="flex items-center gap-3 p-3 bg-brand-light/40 rounded-xl border border-brand-border">
                        <div>
                            <p class="font-semibold text-slate-800 text-sm">${tOwner}</p>
                            <p class="text-xs text-slate-400">${tTankId}</p>
                        </div>
                        <span class="ml-auto text-xs text-slate-500">${(t.history || []).length} records</span>
                    </div>
                    <div class="space-y-2">${historyHtml || '<p class="text-xs text-slate-400">No history records.</p>'}</div>
                </div>
            `;
        }, 300);
    }

    // ============================================================
    // CALOOCAN ALL ZONES & BARANGAYS CONFIGURATION (ZONES 1-16, 193 BARANGAYS)
    // ============================================================
    const CALOOCAN_ZONES = {
        'Zone 1':  [1, 2, 3, 4],
        'Zone 2':  [5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24],
        'Zone 3':  [25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35],
        'Zone 4':  [36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48],
        'Zone 5':  [49, 50, 51, 52, 53, 54, 55, 56, 57, 58],
        'Zone 6':  [59, 60, 61, 62, 63, 64, 65, 66, 67, 68, 69, 70, 71, 72, 73, 74, 75, 76],
        'Zone 7':  [77, 78, 79, 80, 81],
        'Zone 8':  [82, 83, 84, 85],
        'Zone 9':  [86, 87, 88, 89, 90, 91, 92, 93, 94, 95, 96, 97, 98],
        'Zone 10': [99, 100, 101, 102, 103, 104, 105, 106, 107, 108, 109, 110, 111, 112, 113, 114, 115, 116],
        'Zone 11': [117, 118, 119, 120, 121, 122, 123, 124, 125, 126, 127, 128, 129, 130, 131],
        'Zone 12': [132, 133, 134, 135, 136, 137, 138, 139, 140],
        'Zone 13': [141, 142, 143, 144, 145, 146, 147, 148, 149, 150],
        'Zone 14': [151, 152, 153, 154, 155, 156, 157, 158, 159, 160],
        'Zone 15': [161, 162, 163, 164],
        'Zone 16': [165, 166, 167, 168, 169, 170, 171, 172, 173, 174, 175, 176, '176-A', '176-B', '176-C', '176-D', '176-E', '176-F', 177, 178, 179, 180, 181, 182, 183, 184, 185, 186, 187, 188, 189, 190, 191, 192, 193]
    };

    const ALL_CALOOCAN_BRGYS = Object.values(CALOOCAN_ZONES).flat();

    function getZoneForBarangay(barangayName) {
        if (!barangayName) return '';
        const match = String(barangayName).match(/\b(\d{1,3}(?:-[A-F])?)\b/i);
        if (!match) return '';
        const rawCode = match[1].toUpperCase();
        const codeOrNum = /^\d+$/.test(rawCode) ? parseInt(rawCode, 10) : rawCode;
        for (const [zone, brgys] of Object.entries(CALOOCAN_ZONES)) {
            if (brgys.includes(codeOrNum) || brgys.includes(rawCode)) return zone;
        }
        return '';
    }

    function populateBarangayDropdown(selectId, targetZone = '', selectedValue = '') {
        const select = document.getElementById(selectId);
        if (!select) return;
        
        const defaultText = selectId.startsWith('filter') ? 'All Barangays' : 'Select Barangay';
        select.innerHTML = '<option value="">' + defaultText + '</option>';
        
        const brgysToRender = (targetZone && CALOOCAN_ZONES[targetZone])
            ? CALOOCAN_ZONES[targetZone]
            : ALL_CALOOCAN_BRGYS;
            
        const seen = new Set();
        brgysToRender.forEach(item => {
            const val = String(item).startsWith('Barangay ') ? String(item) : `Barangay ${item}`;
            if (seen.has(val)) return;
            seen.add(val);
            const opt = document.createElement('option');
            opt.value = val;
            opt.textContent = val;
            if (val === selectedValue || String(item) === selectedValue) opt.selected = true;
            select.appendChild(opt);
        });
        
        if (selectedValue) {
            select.value = selectedValue;
        }
    }

    function onZoneChange(zoneSelectId, barangaySelectId) {
        const zoneSelect = document.getElementById(zoneSelectId);
        const zone = zoneSelect ? zoneSelect.value.trim() : '';
        populateBarangayDropdown(barangaySelectId, zone, '');
    }

    function onBarangayChange(barangaySelectId, zoneSelectId) {
        const barangaySelect = document.getElementById(barangaySelectId);
        const zoneSelect = document.getElementById(zoneSelectId);
        if (!barangaySelect || !zoneSelect) return;
        
        const zone = getZoneForBarangay(barangaySelect.value);
        if (zone && zoneSelect.value !== zone) {
            zoneSelect.value = zone;
        }
    }

    function onFilterZoneChange() {
        const filterZone = document.getElementById('filterZone')?.value || '';
        populateBarangayDropdown('filterBarangay', filterZone, '');
        filterTanks();
    }

    function openRegisterTankModal() {
        const form = document.getElementById('registerTankForm');
        if (form) form.reset();
        const zoneSelect = document.getElementById('tank_zone');
        if (zoneSelect) zoneSelect.value = '';
        populateBarangayDropdown('tank_barangay', '', '');
        openModal('registerTankModal');
    }
    window.openRegisterTankModal = openRegisterTankModal;

    // Initialize all barangay dropdowns immediately and on DOM ready
    function initBarangayDropdowns() {
        populateBarangayDropdown('filterBarangay');
        populateBarangayDropdown('tank_barangay');
        populateBarangayDropdown('edit_tank_barangay');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBarangayDropdowns);
    } else {
        initBarangayDropdowns();
    }

    // ============================================================
    // VIEW MAP
    // ============================================================
    // Leaflet map instance
    let _leafletMapInstance = null;
    let _leafletMarker = null;

    function viewMap(lat, lng, owner) {
        const safeLat = (lat !== undefined && lat !== null && !isNaN(Number(lat))) ? Number(lat) : 14.6538;
        const safeLng = (lng !== undefined && lng !== null && !isNaN(Number(lng))) ? Number(lng) : 120.9820;
        const safeOwner = (owner || 'Septic Tank');

        document.getElementById('mapLocation').textContent = sanitizeHTML(safeOwner) + "'s Septic Tank Location";
        document.getElementById('mapCoordinates').textContent = 'Lat: ' + safeLat.toFixed(4) + ', Lng: ' + safeLng.toFixed(4);
        openModal('mapModal');

        setTimeout(() => {
            if (typeof L === 'undefined') return;
            const container = document.getElementById('leafletMap');
            if (!container) return;

            // Custom Vector HTML / SVG Pin - Completely avoids broken external PNG 404 images
            const customPinIcon = L.divIcon({
                className: 'custom-septic-marker',
                html: `<div style="width:36px; height:36px; background:linear-gradient(135deg, #0B4F4A, #14807A); border:3px solid #ffffff; border-radius:50%; box-shadow:0 4px 12px rgba(11,79,74,0.45); display:flex; align-items:center; justify-content:center; color:#ffffff; font-size:15px; transform:translate(-2px, -2px);"><i class="fa-solid fa-location-dot"></i></div>`,
                iconSize: [36, 36],
                iconAnchor: [18, 18],
                popupAnchor: [0, -20]
            });

            if (!_leafletMapInstance) {
                _leafletMapInstance = L.map('leafletMap').setView([safeLat, safeLng], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(_leafletMapInstance);
                _leafletMarker = L.marker([safeLat, safeLng], { icon: customPinIcon }).addTo(_leafletMapInstance);
            } else {
                _leafletMapInstance.setView([safeLat, safeLng], 15);
                if (_leafletMarker) {
                    _leafletMarker.setIcon(customPinIcon);
                    _leafletMarker.setLatLng([safeLat, safeLng]);
                } else {
                    _leafletMarker = L.marker([safeLat, safeLng], { icon: customPinIcon }).addTo(_leafletMapInstance);
                }
            }
            if (_leafletMarker) {
                _leafletMarker.bindPopup(`
                    <div style="font-family:inherit; padding:4px;">
                        <strong style="color:#0B4F4A; font-size:13px;">${sanitizeHTML(safeOwner)}</strong><br>
                        <span style="font-size:11px; color:#64748b;">Septic Tank Verified Location</span>
                    </div>
                `).openPopup();
            }
            _leafletMapInstance.invalidateSize();
        }, 200);
    }

    // ============================================================
    // EDIT TANK
    // ============================================================
    function editTank(id) {
        const tank = TANKS[id];
        if (!tank) return;
        document.getElementById('edit_tank_id').value = tank.id;
        document.getElementById('edit_tank_owner').value = tank.owner_name;
        document.getElementById('edit_tank_address').value = tank.address;
        
        const zone = getZoneForBarangay(tank.barangay);
        document.getElementById('edit_tank_zone').value = zone;
        populateBarangayDropdown('edit_tank_barangay', zone, tank.barangay);

        document.getElementById('edit_tank_capacity').value = tank.capacity;
        document.getElementById('edit_tank_type').value = tank.type;
        document.getElementById('edit_tank_maintenance').value = tank.last_maintenance;
        document.getElementById('edit_tank_frequency').value = tank.maintenance_frequency;
        document.getElementById('edit_tank_status').value = tank.status;
        document.getElementById('edit_tank_notes').value = tank.notes || '';
        openModal('editTankModal');
    }

    function renderTankCardHtml(tank) {
        const statusColors = {
            good: 'bg-emerald-100 text-emerald-700',
            needs_maintenance: 'bg-amber-100 text-amber-700',
            critical: 'bg-rose-100 text-rose-700'
        };
        const badgeClass = statusColors[tank.status] || statusColors.good;
        const statusLabel = sanitizeHTML((tank.status || 'good').replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()));
        const ownerName = sanitizeHTML(tank.owner_name || '');
        const initials = sanitizeHTML((tank.owner_name || 'TK').substring(0, 2).toUpperCase());
        const tankId = sanitizeHTML(tank.tank_id || '');
        const address = sanitizeHTML(tank.address || '');
        const type = sanitizeHTML(tank.type || '');
        const capacity = sanitizeHTML(tank.capacity || '');
        const barangayClean = sanitizeHTML((tank.barangay || '').replace('Barangay ', ''));
        const lastMaint = tank.last_maintenance ? new Date(tank.last_maintenance).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }) : '<span class="text-slate-400 italic">None / Unscheduled</span>';
        const lat = (tank.latitude && !isNaN(tank.latitude)) ? Number(tank.latitude) : 14.6538;
        const lng = (tank.longitude && !isNaN(tank.longitude)) ? Number(tank.longitude) : 120.9820;
        const ownerEscaped = JSON.stringify(tank.owner_name || 'Septic Tank');

        return `
            <!-- Header -->
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-full bg-brand-light border border-brand-border flex items-center justify-center text-brand-dark font-bold text-sm flex-shrink-0">
                        ${initials}
                    </div>
                    <div>
                        <p class="font-semibold text-slate-800 text-sm">${ownerName}</p>
                        <p class="text-xs text-slate-400">${tankId}</p>
                    </div>
                </div>
                <span class="px-2 py-1 rounded-full text-xs font-semibold ${badgeClass}">
                    ${statusLabel}
                </span>
            </div>
            
            <!-- Details -->
            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-500">Address</span>
                    <span class="text-slate-800 text-xs text-right">${address}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Type</span>
                    <span class="text-slate-800 text-xs">${type}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Capacity</span>
                    <span class="text-slate-800 text-xs font-semibold">${capacity}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Last Maintenance</span>
                    <span class="text-slate-800 text-xs">${lastMaint}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Barangay</span>
                    <span class="text-slate-800 text-xs">${barangayClean}</span>
                </div>
            </div>
            
            <!-- Location -->
            <div class="mt-2 pt-2 border-t border-slate-100 flex items-center gap-2 text-xs text-slate-400">
                <span>${lat}, ${lng}</span>
                <button onclick="viewMap(${lat}, ${lng}, ${ownerEscaped})" 
                        class="ml-auto text-brand-medium hover:text-brand-dark transition">
                    <i class="fa-solid fa-map"></i> View Map
                </button>
            </div>
            
            <!-- Actions -->
            <div class="mt-3 pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button onclick="viewTank(${tank.id})"
                        class="px-3 py-1.5 text-xs font-semibold text-brand-medium hover:bg-brand-light rounded-lg transition">
                    <i class="fa-solid fa-eye mr-1"></i> View
                </button>
                <button onclick="editTank(${tank.id})"
                        class="px-3 py-1.5 text-xs font-semibold text-slate-500 hover:bg-slate-100 rounded-lg transition">
                    <i class="fa-solid fa-pen mr-1"></i> Edit
                </button>
                <button onclick="viewHistory(${tank.id})"
                        class="px-3 py-1.5 text-xs font-semibold text-blue-600 hover:bg-blue-50 rounded-lg transition">
                    <i class="fa-solid fa-clock-rotate-left mr-1"></i> History
                </button>
            </div>
        `;
    }

    function renderTankRowHtml(tank) {
        const statusClasses = {
            good: 'bg-emerald-50 text-emerald-700 border-emerald-200',
            needs_maintenance: 'bg-amber-50 text-amber-700 border-amber-200',
            critical: 'bg-rose-50 text-rose-700 border-rose-200'
        };
        const dotColors = {
            good: 'bg-emerald-500',
            needs_maintenance: 'bg-amber-500',
            critical: 'bg-rose-500'
        };
        const statusKey = tank.status || 'good';
        const badgeClass = statusClasses[statusKey] || statusClasses.good;
        const dotColor = dotColors[statusKey] || dotColors.good;
        const statusLabel = sanitizeHTML((statusKey).replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()));
        const ownerName = sanitizeHTML(tank.owner_name || '');
        const initials = sanitizeHTML((tank.owner_name || 'TK').substring(0, 2).toUpperCase());
        const tankId = sanitizeHTML(tank.tank_id || '');
        const address = sanitizeHTML(tank.address || '');
        const type = sanitizeHTML(tank.type || 'Standard');
        const capacity = sanitizeHTML(tank.capacity || '');
        const barangay = sanitizeHTML(tank.barangay || '');
        const lastMaint = tank.last_maintenance ? new Date(tank.last_maintenance).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }) : '<span class="text-slate-400 italic">None / Unscheduled</span>';
        const freqHtml = tank.maintenance_frequency ? `<span class="text-[10px] text-slate-400">Every ${Number(tank.maintenance_frequency)} mos</span>` : '';
        const lat = (tank.latitude && !isNaN(tank.latitude)) ? Number(tank.latitude) : 14.6538;
        const lng = (tank.longitude && !isNaN(tank.longitude)) ? Number(tank.longitude) : 120.9820;
        const ownerEscaped = JSON.stringify(tank.owner_name || 'Septic Tank');

        return `
            <td class="py-3.5 px-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-brand-light border border-brand-border flex items-center justify-center text-brand-dark font-bold text-xs flex-shrink-0">
                        ${initials}
                    </div>
                    <div>
                        <p class="font-bold text-slate-900 text-sm hover:text-brand-dark cursor-pointer" onclick="viewTank(${tank.id})">${ownerName}</p>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span class="font-mono text-[11px] text-slate-500 font-semibold">${tankId}</span>
                            <span class="text-slate-300">•</span>
                            <span class="text-[11px] text-slate-400 truncate max-w-[200px]">${address}</span>
                        </div>
                    </div>
                </div>
            </td>
            <td class="py-3.5 px-4 whitespace-nowrap">
                <div class="flex flex-col">
                    <span class="font-semibold text-slate-800 text-xs">${barangay}</span>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <button onclick="viewMap(${lat}, ${lng}, ${ownerEscaped})" 
                                class="text-[11px] text-brand-medium hover:text-brand-dark flex items-center gap-1 transition">
                            <i class="fa-solid fa-location-dot text-[10px]"></i> View Map
                        </button>
                    </div>
                </div>
            </td>
            <td class="py-3.5 px-4 whitespace-nowrap">
                <div class="flex flex-col">
                    <span class="text-slate-800 font-medium">${type}</span>
                    <span class="text-[11px] text-slate-500 font-semibold">${capacity}</span>
                </div>
            </td>
            <td class="py-3.5 px-4 whitespace-nowrap">
                <div class="flex flex-col">
                    <span class="text-slate-800 font-medium">${lastMaint}</span>
                    ${freqHtml}
                </div>
            </td>
            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border ${badgeClass}">
                    <span class="w-1.5 h-1.5 rounded-full mr-1.5 ${dotColor}"></span>
                    ${statusLabel}
                </span>
            </td>
            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                <div class="inline-flex items-center justify-end gap-1">
                    <button onclick="viewTank(${tank.id})" title="View Details"
                            class="p-1.5 text-slate-500 hover:text-brand-dark hover:bg-slate-100 rounded-lg transition">
                        <i class="fa-solid fa-eye text-xs"></i>
                    </button>
                    <button onclick="editTank(${tank.id})" title="Edit Tank"
                            class="p-1.5 text-slate-500 hover:text-amber-600 hover:bg-slate-100 rounded-lg transition">
                        <i class="fa-solid fa-pen text-xs"></i>
                    </button>
                    <button onclick="viewHistory(${tank.id})" title="Maintenance History"
                            class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-slate-100 rounded-lg transition">
                        <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                    </button>
                </div>
            </td>
        `;
    }

    function updateOrInsertTankCard(tank) {
        if (!tank || !tank.id) return;
        TANKS[tank.id] = tank;
        const grid = document.getElementById('tanksGrid');
        const tableBody = document.getElementById('tanksTableBody');
        let card = document.getElementById('tank-card-' + tank.id);
        let row = document.getElementById('tank-row-' + tank.id);
        const borderClass = tank.status === 'critical' ? 'border-l-4 border-l-rose-500' : (tank.status === 'needs_maintenance' ? 'border-l-4 border-l-amber-500' : 'border-l-4 border-l-emerald-500');

        // Update / Insert Card
        if (card) {
            card.className = `tank-card bg-white rounded-xl shadow-xs border border-slate-200 p-4 hover:shadow-md transition-all duration-200 ${borderClass}`;
            card.setAttribute('data-owner', (tank.owner_name || '').toLowerCase());
            card.setAttribute('data-id', tank.tank_id || '');
            card.setAttribute('data-status', tank.status || '');
            card.setAttribute('data-type', tank.type || '');
            card.setAttribute('data-barangay', tank.barangay || '');
            card.setAttribute('data-maintenance-date', tank.last_maintenance || '');
            card.innerHTML = renderTankCardHtml(tank);
        } else if (grid) {
            card = document.createElement('div');
            card.id = 'tank-card-' + tank.id;
            card.className = `tank-card bg-white rounded-xl shadow-xs border border-slate-200 p-4 hover:shadow-md transition-all duration-200 ${borderClass}`;
            card.setAttribute('data-owner', (tank.owner_name || '').toLowerCase());
            card.setAttribute('data-id', tank.tank_id || '');
            card.setAttribute('data-row-id', tank.id);
            card.setAttribute('data-status', tank.status || '');
            card.setAttribute('data-type', tank.type || '');
            card.setAttribute('data-barangay', tank.barangay || '');
            card.setAttribute('data-maintenance-date', tank.last_maintenance || '');
            card.innerHTML = renderTankCardHtml(tank);
            grid.insertBefore(card, grid.firstChild);
        }

        // Update / Insert Table Row
        if (row) {
            row.setAttribute('data-owner', (tank.owner_name || '').toLowerCase());
            row.setAttribute('data-id', tank.tank_id || '');
            row.setAttribute('data-status', tank.status || '');
            row.setAttribute('data-type', tank.type || '');
            row.setAttribute('data-barangay', tank.barangay || '');
            row.setAttribute('data-maintenance-date', tank.last_maintenance || '');
            row.innerHTML = renderTankRowHtml(tank);
        } else if (tableBody) {
            row = document.createElement('tr');
            row.id = 'tank-row-' + tank.id;
            row.className = 'tank-row hover:bg-slate-50/70 transition';
            row.setAttribute('data-owner', (tank.owner_name || '').toLowerCase());
            row.setAttribute('data-id', tank.tank_id || '');
            row.setAttribute('data-row-id', tank.id);
            row.setAttribute('data-status', tank.status || '');
            row.setAttribute('data-type', tank.type || '');
            row.setAttribute('data-barangay', tank.barangay || '');
            row.setAttribute('data-maintenance-date', tank.last_maintenance || '');
            row.innerHTML = renderTankRowHtml(tank);
            tableBody.insertBefore(row, tableBody.firstChild);
        }

        const countSpan = document.getElementById('visibleTanksCount');
        if (countSpan) countSpan.textContent = document.querySelectorAll('.tank-card').length;
    }

    async function saveTankEdit(event) {
        event.preventDefault();
        try {
            const id = document.getElementById('edit_tank_id').value;
            const payload = {
                owner_name: document.getElementById('edit_tank_owner').value.trim(),
                address: document.getElementById('edit_tank_address').value.trim(),
                barangay: document.getElementById('edit_tank_barangay').value,
                capacity: document.getElementById('edit_tank_capacity').value,
                type: document.getElementById('edit_tank_type').value,
                last_maintenance: document.getElementById('edit_tank_maintenance').value,
                maintenance_frequency: Number(document.getElementById('edit_tank_frequency').value),
                status: document.getElementById('edit_tank_status').value,
                notes: document.getElementById('edit_tank_notes').value.trim()
            };

            const csrfToken = window.CrudAjax ? window.CrudAjax.getCsrfToken() : '<?php echo csrf_token(); ?>';
            const res = await fetch(`../../api/septic_tanks.php?id=${id}&action=update`, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ ...payload, csrf_token: csrfToken })
            });
            const json = await res.json();
            if (json.success) {
                closeModal('editTankModal');
                const updatedRecord = json.record || json.data || { ...TANKS[id], ...payload, id: Number(id) };
                updateOrInsertTankCard(updatedRecord);
                showToast('Septic tank updated successfully!', 'success');
            } else {
                showToast(json.message || 'Failed to update tank', 'danger');
            }
        } catch (err) {
            console.error('saveTankEdit error:', err);
            showToast('An error occurred: ' + err.message, 'danger');
        }
    }

    // ============================================================
    // REGISTER TANK
    // ============================================================
    async function saveTankRegistration(event) {
        event.preventDefault();
        try {
            const owner = document.getElementById('tank_owner').value.trim();
            const address = document.getElementById('tank_address').value.trim();
            const barangay = document.getElementById('tank_barangay').value;
            if (!owner || !address || !barangay) {
                showToast('Owner name, address, and barangay are required.', 'warning');
                return;
            }
            const chamberCheck = document.getElementById('policy_chamber_check')?.checked;
            const setbackCheck = document.getElementById('policy_setback_check')?.checked;
            const manholeCheck = document.getElementById('policy_manhole_check')?.checked;
            const clearanceCheck = document.getElementById('policy_clearance_check')?.checked;
            if (!chamberCheck || !setbackCheck || !manholeCheck || !clearanceCheck) {
                showToast('Please confirm all 4 mandatory PD 856 / RA 9275 septic compliance items before registering.', 'warning');
                return;
            }
            const payload = {
                owner_name: owner,
                address: address,
                barangay: barangay,
                capacity: document.getElementById('tank_capacity').value,
                type: document.getElementById('tank_type').value,
                installation_year: document.getElementById('tank_year')?.value ? Number(document.getElementById('tank_year').value) : null,
                maintenance_frequency: Number(document.getElementById('tank_frequency').value),
                status: document.getElementById('tank_status').value,
                notes: document.getElementById('tank_notes')?.value?.trim() || ''
            };

            const csrfToken = window.CrudAjax ? window.CrudAjax.getCsrfToken() : '<?php echo csrf_token(); ?>';
            const res = await fetch('../../api/septic_tanks.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ ...payload, csrf_token: csrfToken })
            });
            const json = await res.json();
            if (json.success) {
                const newRecord = json.record || json.data || { ...payload, id: Date.now() };
                updateOrInsertTankCard(newRecord);
                showToast('Septic tank registered successfully!', 'success');
                closeModal('registerTankModal');
                const form = document.getElementById('registerTankForm');
                if (form) form.reset();
            } else {
                showToast(json.message || 'Failed to register tank', 'danger');
            }
        } catch (err) {
            console.error('saveTankRegistration error:', err);
            showToast('An error occurred: ' + err.message, 'danger');
        }
    }

    // Export Septic Tanks to CSV
    function exportTanksCSV() {
        try {
            const headers = ['Tank ID', 'Owner Name', 'Address', 'Barangay', 'Capacity', 'Type', 'Installed Year', 'Last Maintenance', 'Status'];
            const rows = Object.values(TANKS).map(t => [
                t.tank_id, t.owner_name, t.address, t.barangay,
                t.capacity, t.type, t.installation_year, t.last_maintenance, t.status
            ]);
            const csvContent = [headers, ...rows].map(r =>
                r.map(v => '"' + String(v ?? '').replace(/"/g, '""') + '"').join(',')
            ).join('\n');
            const blob = new Blob(['\uFEFF' + csvContent], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'septic_tanks_' + new Date().toISOString().slice(0, 10) + '.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            showToast('Exported to ' + a.download, 'success');
        } catch (err) {
            showToast('Export failed: ' + err.message, 'danger');
        }
    }

    // ============================================================
    // SEARCH & FILTER
    // ============================================================
    let activeDateFrom = '';
    let activeDateTo = '';

    document.getElementById('searchTank').addEventListener('input', filterTanks);
    document.getElementById('filterStatus').addEventListener('change', filterTanks);
    document.getElementById('filterType').addEventListener('change', filterTanks);
    document.getElementById('filterBarangay').addEventListener('change', filterTanks);

    // ============================================================
    // SPECIFIC DATE FILTER MODAL HANDLERS
    // ============================================================
    function openSpecificDateModal() {
        document.getElementById('modalFilterDateFrom').value = activeDateFrom;
        document.getElementById('modalFilterDateTo').value = activeDateTo;
        document.getElementById('modalDateError').classList.add('hidden');
        openModal('specificDateModal');
    }

    function setQuickDate(preset) {
        const now = new Date();
        const pad = n => String(n).padStart(2, '0');
        const todayStr = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;

        if (preset === 'today') {
            document.getElementById('modalFilterDateFrom').value = todayStr;
            document.getElementById('modalFilterDateTo').value = todayStr;
        } else if (preset === 'this_month') {
            const firstDay = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-01`;
            const lastDayObj = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            const lastDay = `${lastDayObj.getFullYear()}-${pad(lastDayObj.getMonth() + 1)}-${pad(lastDayObj.getDate())}`;
            document.getElementById('modalFilterDateFrom').value = firstDay;
            document.getElementById('modalFilterDateTo').value = lastDay;
        } else if (preset === 'this_year') {
            document.getElementById('modalFilterDateFrom').value = `${now.getFullYear()}-01-01`;
            document.getElementById('modalFilterDateTo').value = `${now.getFullYear()}-12-31`;
        }
        document.getElementById('modalDateError').classList.add('hidden');
    }

    function applySpecificDateFilter() {
        const fromVal = document.getElementById('modalFilterDateFrom').value;
        const toVal = document.getElementById('modalFilterDateTo').value;
        const errorEl = document.getElementById('modalDateError');

        if (fromVal && toVal && fromVal > toVal) {
            errorEl.classList.remove('hidden');
            return;
        }

        errorEl.classList.add('hidden');
        activeDateFrom = fromVal;
        activeDateTo = toVal;
        updateSpecificDateButtonState();
        closeModal('specificDateModal');
        filterTanks();
    }

    function clearSpecificDateFilter() {
        activeDateFrom = '';
        activeDateTo = '';
        document.getElementById('modalFilterDateFrom').value = '';
        document.getElementById('modalFilterDateTo').value = '';
        document.getElementById('modalDateError').classList.add('hidden');
        updateSpecificDateButtonState();
        closeModal('specificDateModal');
        filterTanks();
    }

    function updateSpecificDateButtonState() {
        const label = document.getElementById('specificDateLabel');
        const badge = document.getElementById('dateFilterBadge');
        const btn = document.getElementById('specificDateBtn');

        if (activeDateFrom || activeDateTo) {
            if (activeDateFrom && activeDateTo) {
                if (activeDateFrom === activeDateTo) {
                    label.textContent = activeDateFrom;
                } else {
                    const d1 = new Date(activeDateFrom + 'T00:00:00');
                    const d2 = new Date(activeDateTo + 'T00:00:00');
                    const m1 = d1.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                    const m2 = d2.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                    label.textContent = `${m1} – ${m2}`;
                }
            } else if (activeDateFrom) {
                const d1 = new Date(activeDateFrom + 'T00:00:00');
                label.textContent = `From ${d1.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}`;
            } else {
                const d2 = new Date(activeDateTo + 'T00:00:00');
                label.textContent = `Until ${d2.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}`;
            }
            badge.classList.remove('hidden');
            btn.classList.add('border-brand-medium', 'text-brand-dark', 'bg-brand-light/30');
            btn.classList.remove('border-slate-200');
        } else {
            label.textContent = 'Specific Date';
            badge.classList.add('hidden');
            btn.classList.remove('border-brand-medium', 'text-brand-dark', 'bg-brand-light/30');
            btn.classList.add('border-slate-200');
        }
    }

    // ============================================================
    // VIEW MODE SWITCHER (Table Grid vs Box Grid)
    // ============================================================
    function switchViewMode(mode) {
        const tableContainer = document.getElementById('tanksTableContainer');
        const gridContainer = document.getElementById('tanksGrid');
        const tableBtn = document.getElementById('viewModeTableBtn');
        const boxBtn = document.getElementById('viewModeBoxBtn');

        if (!tableContainer || !gridContainer || !tableBtn || !boxBtn) return;

        if (mode === 'box') {
            tableContainer.style.display = 'none';
            gridContainer.style.display = 'grid';

            boxBtn.className = 'flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition shadow-xs bg-white text-slate-800';
            const boxIcon = boxBtn.querySelector('i');
            if (boxIcon) boxIcon.className = 'fa-solid fa-grip text-xs text-brand-medium';

            tableBtn.className = 'flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-500 hover:text-slate-800 transition';
            const tableIcon = tableBtn.querySelector('i');
            if (tableIcon) tableIcon.className = 'fa-solid fa-table-list text-xs text-slate-400';

            try { localStorage.setItem('septic_view_mode', 'box'); } catch (e) {}
        } else {
            // Default: Table Grid
            tableContainer.style.display = 'block';
            gridContainer.style.display = 'none';

            tableBtn.className = 'flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition shadow-xs bg-white text-slate-800';
            const tableIcon = tableBtn.querySelector('i');
            if (tableIcon) tableIcon.className = 'fa-solid fa-table-list text-xs text-brand-medium';

            boxBtn.className = 'flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-500 hover:text-slate-800 transition';
            const boxIcon = boxBtn.querySelector('i');
            if (boxIcon) boxIcon.className = 'fa-solid fa-grip text-xs text-slate-400';

            try { localStorage.setItem('septic_view_mode', 'table'); } catch (e) {}
        }
    }

    function filterTanks() {
        const search = document.getElementById('searchTank').value.trim().toLowerCase();
        const status = document.getElementById('filterStatus').value;
        const type = document.getElementById('filterType').value;
        const zone = document.getElementById('filterZone')?.value || '';
        const barangay = document.getElementById('filterBarangay').value;
        const dateFrom = activeDateFrom;
        const dateTo = activeDateTo;
        let visibleCount = 0;

        document.querySelectorAll('.tank-card').forEach(card => {
            const owner = card.dataset.owner || '';
            const id = (card.dataset.id || '').toLowerCase();
            const cardStatus = card.dataset.status;
            const cardType = card.dataset.type;
            const cardBarangay = card.dataset.barangay;
            const maintenanceDate = card.dataset.maintenanceDate || '';

            const matchesSearch = owner.includes(search) || id.includes(search);
            const matchesStatus = !status || cardStatus === status;
            const matchesType = !type || cardType === type;
            const matchesZone = !zone || getZoneForBarangay(cardBarangay) === zone;
            const matchesBarangay = !barangay || cardBarangay === barangay || cardBarangay.includes(barangay);
            const matchesDateFrom = !dateFrom || (maintenanceDate && maintenanceDate >= dateFrom);
            const matchesDateTo = !dateTo || (maintenanceDate && maintenanceDate <= dateTo);
            const isVisible = matchesSearch && matchesStatus && matchesType && matchesZone && matchesBarangay && matchesDateFrom && matchesDateTo;

            card.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });

        document.querySelectorAll('.tank-row').forEach(row => {
            const owner = row.dataset.owner || '';
            const id = (row.dataset.id || '').toLowerCase();
            const rowStatus = row.dataset.status;
            const rowType = row.dataset.type;
            const rowBarangay = row.dataset.barangay;
            const maintenanceDate = row.dataset.maintenanceDate || '';

            const matchesSearch = owner.includes(search) || id.includes(search);
            const matchesStatus = !status || rowStatus === status;
            const matchesType = !type || rowType === type;
            const matchesZone = !zone || getZoneForBarangay(rowBarangay) === zone;
            const matchesBarangay = !barangay || rowBarangay === barangay || rowBarangay.includes(barangay);
            const matchesDateFrom = !dateFrom || (maintenanceDate && maintenanceDate >= dateFrom);
            const matchesDateTo = !dateTo || (maintenanceDate && maintenanceDate <= dateTo);
            const isVisible = matchesSearch && matchesStatus && matchesType && matchesZone && matchesBarangay && matchesDateFrom && matchesDateTo;

            row.style.display = isVisible ? '' : 'none';
        });

        const countSpan = document.getElementById('visibleTanksCount');
        if (countSpan) countSpan.textContent = visibleCount;

        const currentMode = localStorage.getItem('septic_view_mode') || 'table';
        if (visibleCount === 0) {
            document.getElementById('tanksTableContainer').style.display = 'none';
            document.getElementById('tanksGrid').style.display = 'none';
            document.getElementById('emptyState').style.display = 'flex';
        } else {
            document.getElementById('emptyState').style.display = 'none';
            if (currentMode === 'table') {
                document.getElementById('tanksTableContainer').style.display = 'block';
                document.getElementById('tanksGrid').style.display = 'none';
            } else {
                document.getElementById('tanksTableContainer').style.display = 'none';
                document.getElementById('tanksGrid').style.display = 'grid';
            }
        }
    }

    function resetFilters() {
        document.getElementById('searchTank').value = '';
        document.getElementById('filterStatus').value = '';
        document.getElementById('filterType').value = '';
        if (document.getElementById('filterZone')) document.getElementById('filterZone').value = '';
        populateBarangayDropdown('filterBarangay');
        activeDateFrom = '';
        activeDateTo = '';
        updateSpecificDateButtonState();
        document.querySelectorAll('.tank-card').forEach(card => card.style.display = '');
        document.querySelectorAll('.tank-row').forEach(row => row.style.display = '');
        
        const total = document.querySelectorAll('.tank-card').length;
        const countSpan = document.getElementById('visibleTanksCount');
        if (countSpan) countSpan.textContent = total;

        document.getElementById('emptyState').style.display = 'none';
        const currentMode = localStorage.getItem('septic_view_mode') || 'table';
        switchViewMode(currentMode);
    }

    // Initialize Default View Mode: Table Grid
    document.addEventListener('DOMContentLoaded', function() {
        try {
            const savedMode = localStorage.getItem('septic_view_mode') || 'table';
            switchViewMode(savedMode);
        } catch (e) {
            switchViewMode('table');
        }
    });
</script>

<?php include_once '../../includes/footer.php'; ?>
