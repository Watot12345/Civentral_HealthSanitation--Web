<?php
// modules/surveillence/outbreak_command.php
// Pure Epidemiological Surveillance & Outbreak Early Warning Dashboard
// Scope: Statistical Anomaly Analysis, 2-SD Moving Baseline Alerts & 12-Week Epidemic Curves.
// Spatial GIS Mapping is strictly centralized in mapping.php.

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../config/paths.php';
require_once __DIR__ . '/../../app/services/AlertService.php';

use App\Services\AlertService;

requireDepartmentAccess('health surveillance');

$alertService = AlertService::getInstance();

// Synchronize thresholds on page load
try {
    $alertService->syncThresholdBreaches();
} catch (\Throwable $e) {}

$activeAlerts = $alertService->getActiveAlerts();
$trendData    = $alertService->get12WeekTrendData();

// Calculate summary KPI stats
$totalAlertsCount = count($activeAlerts);
$criticalAlertsCount = 0;
$watchCount = 0;
$totalSpikeCases = 0;

foreach ($activeAlerts as $a) {
    if ($a['plain_status'] === 'Outbreak Alert' || $a['severity'] === 'Critical') {
        $criticalAlertsCount++;
    } elseif ($a['plain_status'] === 'Watch') {
        $watchCount++;
    }
    $totalSpikeCases += (int)$a['cases'];
}

// Load case counts
$totalCases = 0;
try {
    $cases = Database::getInstance()->select('surveillance_cases', [], ['limit' => 2000]);
    $totalCases = count($cases);
} catch (\Throwable $e) {}

$alertsJson = json_encode($activeAlerts);
$trendsJson = json_encode($trendData);
?>

<div class="flex-1 px-6 pt-[26px] pb-20 mb-10 flex flex-col min-h-0 overflow-y-auto space-y-6">
    
    <!-- Page Header & Action Controls -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <h2 class="text-2xl font-black text-slate-900 tracking-tight">Outbreak Surveillance & Early Warning</h2>
                <span class="px-3 py-1 bg-brand-light text-brand-dark rounded-full text-xs font-bold flex items-center gap-1.5 shadow-xs">
                    <i class="fa-solid fa-shield-virus"></i> Local Surveillance Jurisdiction
                </span>
            </div>
            <p class="text-sm text-slate-500">Epidemiological anomaly engine and 2-SD moving baseline surveillance monitoring</p>
        </div>

        <!-- Quick Navigation Actions -->
        <div class="flex items-center gap-2.5">
            <a href="<?= site_url('modules/surveillence/mapping.php') ?>" class="px-3.5 py-2 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl text-xs font-semibold transition shadow-2xs flex items-center gap-1.5">
                <i class="fa-solid fa-map-location-dot text-brand-dark"></i> Geospatial Map
            </a>
            <a href="<?= site_url('modules/surveillence/case_reports.php') ?>" class="px-3.5 py-2 bg-brand-dark text-white rounded-xl text-xs font-semibold hover:bg-brand-medium transition shadow-2xs flex items-center gap-1.5">
                <i class="fa-solid fa-file-medical"></i> Case Intake
            </a>
        </div>
    </div>

    <!-- KPI STATS CARDS (MATCHING MAPPING.PHP PREMIUM DESIGN) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Outbreak Alerts -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-xs border border-slate-200 p-5 hover:shadow-md transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-red-100 rounded-full opacity-40 group-hover:scale-110 transition"></div>
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 bg-gradient-to-br from-red-600 to-red-800 rounded-xl flex items-center justify-center text-white shadow-md shadow-red-200">
                    <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                </div>
                <div>
                    <p class="text-2xl font-black text-slate-900" id="kpi_critical_alerts"><?= $criticalAlertsCount ?></p>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Outbreak Alerts</p>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2">
                <span class="px-2 py-0.5 <?= $criticalAlertsCount > 0 ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'; ?> rounded-full text-[10px] font-bold">
                    <?= $criticalAlertsCount > 0 ? '<i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>Exceeds 2-SD Baseline' : '<i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>Baseline Clear'; ?>
                </span>
            </div>
        </div>

        <!-- 2. Active Watch Signals -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-xs border border-slate-200 p-5 hover:shadow-md transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-amber-100 rounded-full opacity-40 group-hover:scale-110 transition"></div>
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 bg-gradient-to-br from-amber-500 to-amber-700 rounded-xl flex items-center justify-center text-white shadow-md shadow-amber-200">
                    <i class="fa-solid fa-binoculars text-lg"></i>
                </div>
                <div>
                    <p class="text-2xl font-black text-slate-900" id="kpi_watch_alerts"><?= $watchCount ?></p>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Active Watch Signals</p>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2">
                <span class="px-2 py-0.5 <?= $watchCount > 0 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-50 text-slate-600 border border-slate-200'; ?> rounded-full text-[10px] font-bold">
                    <?= $watchCount > 0 ? '<i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i>Elevated Cluster Activity' : '<i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>No Active Watch'; ?>
                </span>
            </div>
        </div>

        <!-- 3. Monitored Cases -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-xs border border-slate-200 p-5 hover:shadow-md transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-teal-100 rounded-full opacity-40 group-hover:scale-110 transition"></div>
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 bg-gradient-to-br from-teal-500 to-teal-700 rounded-xl flex items-center justify-center text-white shadow-md shadow-teal-200">
                    <i class="fa-solid fa-notes-medical text-lg"></i>
                </div>
                <div>
                    <p class="text-2xl font-black text-slate-900" id="kpi_total_cases"><?= number_format($totalCases) ?></p>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Monitored Cases</p>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2">
                <span class="px-2 py-0.5 bg-teal-50 text-teal-700 border border-teal-200 rounded-full text-[10px] font-bold">
                    Active Surveillance Registry
                </span>
            </div>
        </div>

        <!-- 4. Surveillance Zones -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-xs border border-slate-200 p-5 hover:shadow-md transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-indigo-100 rounded-full opacity-40 group-hover:scale-110 transition"></div>
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center text-white shadow-md shadow-indigo-200">
                    <i class="fa-solid fa-map-location-dot text-lg"></i>
                </div>
                <div>
                    <p class="text-2xl font-black text-slate-900">16 Zones</p>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Surveillance Zones</p>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2">
                <span class="px-2 py-0.5 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-full text-[10px] font-bold">
                    193 Monitored Barangays
                </span>
            </div>
        </div>
    </div>

    <!-- MAIN DASHBOARD TABS -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <!-- TAB BUTTONS -->
        <div class="flex border-b border-slate-200 bg-slate-50/50 px-6 pt-3 gap-2">
            <button onclick="switchCommandTab('alerts')" id="tab_btn_alerts" class="px-4 py-2.5 text-xs font-bold rounded-t-xl transition flex items-center gap-2 border-b-2 border-brand-dark text-brand-dark bg-white shadow-sm">
                <i class="fa-solid fa-bell"></i>
                <span>Active Alerts Feed</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-red-100 text-red-700 font-black" id="tab_alert_badge"><?= $totalAlertsCount ?></span>
            </button>
            <button onclick="switchCommandTab('curves')" id="tab_btn_curves" class="px-4 py-2.5 text-xs font-semibold rounded-t-xl transition flex items-center gap-2 border-b-2 border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-100/60">
                <i class="fa-solid fa-chart-line"></i>
                <span>12-Week Disease Trends</span>
            </button>
        </div>

        <!-- TAB 1: ACTIVE ALERTS FEED (DEFAULT) -->
        <div id="tab_panel_alerts" class="p-6 space-y-4">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Live Surveillance Threshold Signals</h3>
                    <p class="text-xs text-slate-400">Plain-language status feeds evaluated against dynamic 2-SD moving baselines.</p>
                </div>
                <div class="flex items-center gap-2">
                    <input type="text" id="alertSearchInput" oninput="filterAlertsTable()" placeholder="Search disease or zone..." class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-brand-medium/40 w-64 bg-slate-50/50">
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full text-left text-xs" id="alertsTable">
                    <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Alert Code</th>
                            <th class="px-4 py-3">Tracked Disease</th>
                            <th class="px-4 py-3">Geographic Zone</th>
                            <th class="px-4 py-3">Public Health Status</th>
                            <th class="px-4 py-3">Cases vs Threshold</th>
                            <th class="px-4 py-3">Detected At</th>
                            <th class="px-4 py-3 text-right">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700" id="alertsTableBody">
                        <?php if (empty($activeAlerts)): ?>
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center text-slate-400">
                                    <i class="fa-solid fa-shield-halved text-3xl mb-2 opacity-30 text-emerald-500 block"></i>
                                    <span>All monitored zones are within normal baseline thresholds (0 Active Outbreak Spikes).</span>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($activeAlerts as $alert): ?>
                                <tr class="hover:bg-slate-50/80 transition" data-disease="<?= strtolower($alert['disease']) ?>" data-zone="<?= strtolower($alert['zone']) ?>">
                                    <td class="px-4 py-3.5 font-mono text-[11px] font-bold text-slate-500">
                                        <?= htmlspecialchars($alert['alert_code']) ?>
                                    </td>
                                    <td class="px-4 py-3.5 font-bold text-slate-900 flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full <?= $alert['dot_color'] ?>"></span>
                                        <?= htmlspecialchars($alert['disease']) ?>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="font-semibold text-slate-800"><?= htmlspecialchars($alert['zone']) ?></span>
                                        <span class="text-[10px] text-slate-400 block"><?= htmlspecialchars($alert['barangay']) ?></span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border <?= $alert['badge_class'] ?>">
                                            <?= htmlspecialchars($alert['plain_status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-2">
                                            <span class="font-black text-slate-900 text-sm"><?= (int)$alert['cases'] ?></span>
                                            <span class="text-slate-400">/ <?= (int)$alert['threshold'] ?> threshold</span>
                                            <?php if ($alert['variance'] > 0): ?>
                                                <span class="text-[10px] font-bold text-red-600 bg-red-50 px-1.5 py-0.5 rounded">+<?= (int)$alert['variance'] ?> spike</span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-[10px] font-mono text-slate-400 mt-0.5">
                                            12-wk baseline: μ = <?= number_format((float)($alert['mean_12wk'] ?? 0), 2) ?>, σ = <?= number_format((float)($alert['sd_12wk'] ?? 0), 2) ?> · Formula: μ + 2σ
                                        </p>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-500 text-[11px]">
                                        <?= function_exists('format_ph_datetime') ? format_ph_datetime($alert['created_at']) : date('M d, Y h:i A', strtotime($alert['created_at'])) ?>
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        <button onclick="viewAlertDetails(<?= htmlspecialchars(json_encode($alert), ENT_QUOTES) ?>)" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5">
                                            <i class="fa-solid fa-eye text-[11px]"></i> Details
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: 12-WEEK DISEASE TRENDS -->
        <div id="tab_panel_curves" class="hidden p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Longitudinal Disease Trends (12-Week Moving Window)</h3>
                    <p class="text-xs text-slate-400">Weekly incident patterns for reportable conditions across all monitored zones.</p>
                </div>
            </div>
            <div class="w-full h-[420px] p-4 bg-slate-50/50 rounded-xl border border-slate-200">
                <canvas id="epiCurvesChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- ALERT DETAILS MODAL (READ-ONLY WITH STATISTICAL EVIDENCE & CASE LINE-LIST) -->
<div id="alertDetailsModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-brand-light text-brand-dark flex items-center justify-center font-bold">
                    <i class="fa-solid fa-circle-info"></i>
                </div>
                <h3 class="font-bold text-slate-900" id="detailModalTitle">Epidemiological Alert Details</h3>
            </div>
            <button onclick="ModalSystem.close('alertDetailsModal')" class="w-8 h-8 rounded-lg hover:bg-slate-200 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-6 space-y-4 text-xs overflow-y-auto flex-1" id="detailModalContent">
            <!-- Dynamic content populated by JS -->
        </div>
        <div class="flex justify-end px-6 py-4 border-t border-slate-100 bg-slate-50/50 shrink-0">
            <button type="button" onclick="ModalSystem.close('alertDetailsModal')" class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-xs font-semibold">
                Close
            </button>
        </div>
    </div>
</div>

<!-- CHART.JS SCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    let ACTIVE_ALERTS = <?= $alertsJson ?>;
    let TREND_DATA    = <?= $trendsJson ?>;
    let chartInstance = null;

    function switchCommandTab(tabKey) {
        ['alerts', 'curves'].forEach(k => {
            const btn = document.getElementById('tab_btn_' + k);
            const panel = document.getElementById('tab_panel_' + k);
            if (btn && panel) {
                if (k === tabKey) {
                    panel.classList.remove('hidden');
                    btn.className = 'px-4 py-2.5 text-xs font-bold rounded-t-xl transition flex items-center gap-2 border-b-2 border-brand-dark text-brand-dark bg-white shadow-sm';
                } else {
                    panel.classList.add('hidden');
                    btn.className = 'px-4 py-2.5 text-xs font-semibold rounded-t-xl transition flex items-center gap-2 border-b-2 border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-100/60';
                }
            }
        });

        if (tabKey === 'curves') {
            setTimeout(initEpiCurves, 100);
        }
    }

    function initEpiCurves() {
        if (chartInstance) return;
        const ctx = document.getElementById('epiCurvesChart');
        if (!ctx) return;

        chartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: TREND_DATA.labels,
                datasets: [
                    {
                        label: 'Dengue Cases',
                        data: TREND_DATA.series.Dengue || [],
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5
                    },
                    {
                        label: 'Leptospirosis Cases',
                        data: TREND_DATA.series.Leptospirosis || [],
                        borderColor: '#f97316',
                        backgroundColor: 'rgba(249, 115, 22, 0.05)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2
                    },
                    {
                        label: 'Influenza Cases',
                        data: TREND_DATA.series.Influenza || [],
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.05)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    function viewAlertDetails(alert) {
        document.getElementById('detailModalTitle').textContent = `${alert.disease} (${alert.alert_code})`;
        
        const isOutbreak = alert.plain_status.includes('Outbreak') || alert.severity === 'Critical';
        const protocolText = isOutbreak 
            ? '<i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i><strong>Outbreak Escalation Protocol</strong>: Case volume has crossed the +2 Standard Deviation upper epidemic threshold. Recommended action: Active field contact investigation, water/vector sampling in ' + escapeHtml(alert.zone) + ', and heightened syndromic monitoring.'
            : '<i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i><strong>Active Surveillance Watch Protocol</strong>: Early cluster signal (+1 Standard Deviation above baseline). Recommended action: Intensify sentinel surveillance, verify triage entries, and monitor for additional cases in ' + escapeHtml(alert.zone) + '.';

        const mean12 = Number(alert.mean_12wk ?? 0).toFixed(2);
        const sd12 = Number(alert.sd_12wk ?? 0).toFixed(2);
        const currentCases = Number(alert.current_cases ?? alert.cases ?? 0);
        const thresholdVal = Number(alert.threshold ?? 3);
        const formulaStr = alert.formula_used || `DOH PIDSR C-SUM (Mean + 2 SD): μ = ${mean12}, σ = ${sd12} → max(3, round(${mean12} + 2 × ${sd12})) = ${thresholdVal}`;
        const evidenceList = Array.isArray(alert.evidence_cases) ? alert.evidence_cases : [];

        const evidenceRowsHtml = evidenceList.length > 0
            ? evidenceList.map(ev => `
                <tr class="border-b border-slate-100 hover:bg-slate-50/80">
                    <td class="px-3 py-2 font-mono font-bold text-[11px] text-brand-dark">${escapeHtml(ev.case_code || '—')}</td>
                    <td class="px-3 py-2 font-semibold text-slate-800">${escapeHtml(ev.patient_name || 'Anonymous')}</td>
                    <td class="px-3 py-2 text-slate-600">${Number(ev.age || 0)}y / ${escapeHtml(ev.gender || '—')}</td>
                    <td class="px-3 py-2 text-slate-600">${escapeHtml(ev.barangay || alert.zone)}</td>
                    <td class="px-3 py-2 font-mono text-[11px] text-slate-500">${escapeHtml(ev.onset_date || '—')}</td>
                    <td class="px-3 py-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">${escapeHtml(ev.status || 'Reported')}</span>
                    </td>
                </tr>
            `).join('')
            : `<tr><td colspan="6" class="px-3 py-6 text-center text-slate-400">No matching case reports found in registry for ${escapeHtml(alert.disease)} in ${escapeHtml(alert.zone)}.</td></tr>`;

        const content = `
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-200 text-xs">
                <div><span class="text-slate-400 font-bold uppercase text-[10px]">Tracked Disease</span><p class="font-black text-slate-900 text-sm mt-0.5">${escapeHtml(alert.disease)}</p></div>
                <div><span class="text-slate-400 font-bold uppercase text-[10px]">Surveillance Zone</span><p class="font-black text-slate-900 text-sm mt-0.5">${escapeHtml(alert.zone)}</p></div>
                <div><span class="text-slate-400 font-bold uppercase text-[10px]">Active Cases</span><p class="font-black text-slate-900 text-sm mt-0.5">${currentCases} Recorded</p></div>
                <div><span class="text-slate-400 font-bold uppercase text-[10px]">Computed Threshold</span><p class="font-black text-slate-900 text-sm mt-0.5">${thresholdVal} Cases</p></div>
            </div>

            <!-- Statistical Calculation Breakdown -->
            <div class="p-3.5 bg-brand-light/40 border border-brand-border rounded-xl space-y-2">
                <p class="text-[11px] font-bold text-brand-dark uppercase tracking-wider flex items-center gap-1.5">
                    <i class="fa-solid fa-square-root-variable"></i>
                    DOH PIDSR C-SUM Statistical Calculation Breakdown
                </p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                    <div class="bg-white p-2.5 rounded-lg border border-slate-200">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">12-Week Mean (μ)</span>
                        <span class="font-mono font-black text-slate-800 text-sm">${mean12}</span>
                    </div>
                    <div class="bg-white p-2.5 rounded-lg border border-slate-200">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">12-Week SD (σ)</span>
                        <span class="font-mono font-black text-slate-800 text-sm">${sd12}</span>
                    </div>
                    <div class="bg-white p-2.5 rounded-lg border border-slate-200">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">Computed Threshold</span>
                        <span class="font-mono font-black text-brand-dark text-sm">${thresholdVal}</span>
                    </div>
                    <div class="bg-white p-2.5 rounded-lg border border-slate-200">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">Current 7-Day Count</span>
                        <span class="font-mono font-black text-red-600 text-sm">${currentCases}</span>
                    </div>
                </div>
                <p class="text-[11px] font-mono text-slate-600 bg-white px-2.5 py-1.5 rounded border border-slate-200">
                    <strong>Formula Used:</strong> ${escapeHtml(formulaStr)}
                </p>
            </div>
            
            <div class="space-y-1.5">
                <span class="text-slate-400 font-bold uppercase text-[10px]">Current Public Health Status</span>
                <div class="p-2.5 rounded-xl border ${alert.badge_class} font-bold text-xs flex items-center justify-between">
                    <span>${alert.plain_status}</span>
                    <span class="text-[11px] font-semibold">${alert.severity} Severity</span>
                </div>
            </div>

            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600 leading-relaxed">
                ${protocolText}
            </div>

            <!-- Evidence Case Reports Line-List -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-slate-700 font-bold uppercase text-[11px] flex items-center gap-1.5">
                        <i class="fa-solid fa-list-check text-brand-medium"></i>
                        Evidence Case Reports Line-List (${evidenceList.length} matching records)
                    </span>
                </div>
                <div class="border border-slate-200 rounded-xl max-h-48 overflow-y-auto bg-white">
                    <table class="w-full text-left text-[11px]">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold sticky top-0">
                            <tr>
                                <th class="px-3 py-2">Case Code</th>
                                <th class="px-3 py-2">Patient Name</th>
                                <th class="px-3 py-2">Age / Sex</th>
                                <th class="px-3 py-2">Barangay</th>
                                <th class="px-3 py-2">Onset Date</th>
                                <th class="px-3 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${evidenceRowsHtml}
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                <a href="<?= site_url('modules/surveillence/mapping.php') ?>" class="px-3 py-2 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-lg font-semibold transition flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-map-location-dot text-brand-dark"></i> View on GIS Map
                </a>
                <a href="<?= site_url('modules/surveillence/case_reports.php') ?>" class="px-3 py-2 bg-brand-dark text-white rounded-lg font-semibold hover:bg-brand-medium transition flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-file-medical"></i> Open Case Registry
                </a>
            </div>
        `;
        document.getElementById('detailModalContent').innerHTML = content;
        ModalSystem.open('alertDetailsModal');
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function filterAlertsTable() {
        const query = (document.getElementById('alertSearchInput')?.value || '').toLowerCase();
        const rows = document.querySelectorAll('#alertsTableBody tr');
        rows.forEach(r => {
            const disease = r.dataset.disease || '';
            const zone = r.dataset.zone || '';
            if (disease.includes(query) || zone.includes(query)) {
                r.style.display = '';
            } else {
                r.style.display = 'none';
            }
        });
    }

    const debouncedFilterAlerts = (typeof debounce === 'function') 
        ? debounce(filterAlertsTable, 180) 
        : filterAlertsTable;

    // 15-Second Background Polling Heartbeat
    setInterval(() => {
        fetch('<?= site_url("modules/surveillence/api/alerts.php?action=heartbeat") ?>')
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('kpi_critical_alerts').textContent = data.critical_count;
                    document.getElementById('tab_alert_badge').textContent = data.total_active;
                }
            })
            .catch(() => {});
    }, 15000);
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
