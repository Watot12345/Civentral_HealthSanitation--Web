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
// 1. PHP BACKEND - Include headers & dependencies
// ============================================================
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
requireDepartmentAccess('sanitation permits');
require_once __DIR__ . '/../../includes/data-mask.php';
require_once __DIR__ . '/../../app/helpers/HealthPolicy.php';

$requireOrBeforeRelease = method_exists('HealthPolicy', 'requireOrBeforePermitRelease')
    ? HealthPolicy::requireOrBeforePermitRelease()
    : HealthPolicy::requireOfficialReceiptBeforeRelease();
$inspectionTiming = HealthPolicy::inspectionTiming();
$inspectionTimingLabel = $inspectionTiming === 'pre_issuance'
    ? 'Inspection Mode: Pre-Issuance Required'
    : 'Inspection Mode: Post-Issuance (JMC 01 s. 2021)';

$title = 'Permit Applications';
?>
<!-- ============================================================ -->
<!-- 2. HTML + PHP EMBEDDED + Tailwind CSS                       -->
<!-- ============================================================ -->

<div class="flex-1 px-6 pt-[26px] pb-20 mb-10 flex flex-col min-h-0 overflow-hidden">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h2 class="text-2xl font-black text-slate-900 tracking-tight">Permit Applications</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?php echo $inspectionTiming === 'pre_issuance' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-brand-light text-brand-dark border border-brand-border'; ?>">
                    <i class="fa-solid fa-clipboard-check mr-1"></i><?php echo htmlspecialchars($inspectionTimingLabel); ?>
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">Manage sanitation permit applications under PD 856 (Code on Sanitation of the Philippines)</p>
        </div>
        <div class="flex gap-3">
            <button onclick="ModalSystem.open('newPermitModal')"
                    class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition-colors text-sm font-semibold flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-plus text-xs"></i> New Application
            </button>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- MODERN KPI CARDS - Loaded dynamically via API               -->
    <!-- ============================================================ -->
    <div id="statsContainer" class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-6">
        <!-- Stats loaded via JavaScript -->
        <div class="col-span-full flex items-center justify-center py-8 text-slate-400">
            <i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading statistics...
        </div>
    </div>

    <!-- Search & Filter -->
    <div class="bg-white rounded-xl shadow-xs p-4 border border-slate-200 mb-6">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                <input type="text"
                       id="searchPermit"
                       placeholder="Search by applicant, ID, or business type..."
                       class="w-full pl-9 pr-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm transition">
            </div>
            <div class="flex gap-2 flex-wrap items-center">
                <select id="filterStatus" class="px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm bg-white">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="under_review">Under Review</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                    <option value="expired">Expired</option>
                </select>
                <select id="filterType" class="px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm bg-white">
                    <option value="">All Business Categories</option>
                    <option value="Food & Water Establishment">Food &amp; Water Establishment</option>
                    <option value="Personal Care & Service">Personal Care &amp; Service</option>
                    <option value="Non-Food / Public Accommodation">Non-Food / Public Accommodation</option>
                </select>
                <button type="button" onclick="openSpecificDateModal()" id="specificDateBtn"
                        class="px-3.5 py-2 border border-slate-200 rounded-lg text-sm bg-white text-slate-700 hover:bg-slate-50 transition flex items-center gap-2">
                    <i class="fa-solid fa-calendar-days text-slate-400"></i>
                    <span id="specificDateLabel">Specific Date</span>
                    <span id="dateFilterBadge" class="hidden px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-brand-light text-brand-dark border border-brand-border">Active</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Permits Table -->
    <div class="bg-white rounded-xl shadow-xs border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Permit ID</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Applicant</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Business Type</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Address</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Fee</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Date Applied</th>
                        <th class="px-4 py-3 text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody id="permitTableBody">
                    <tr id="loadingRow">
                        <td colspan="8" class="px-4 py-10 text-center text-slate-400">
                            <i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading permits...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Empty state -->
        <div id="emptyState" class="hidden flex-col items-center justify-center py-14 text-center w-full">
            <div id="emptyIcon" class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center mb-3 mx-auto">
                <i class="fa-solid fa-file-circle-xmark text-slate-400"></i>
            </div>
            <p id="emptyTitle" class="text-sm font-semibold text-slate-600">No permits match your filters</p>
            <p id="emptySubtitle" class="text-xs text-slate-400 mt-1">Try adjusting your search or clearing filters</p>
            <button id="emptyResetBtn" onclick="resetFilters()" class="mt-3 text-xs font-semibold text-brand-medium hover:text-brand-dark">Clear all filters</button>
        </div>

        <!-- Pagination -->
        <div id="paginationContainer" class="px-4 py-3 border-t border-slate-200 flex flex-col sm:flex-row justify-between items-center gap-3 bg-slate-50">
            <p id="paginationInfo" class="text-xs text-slate-500">Loading...</p>
            <div id="paginationButtons" class="flex gap-1">
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- NEW PERMIT APPLICATION MODAL                                 -->
<!-- ============================================================ -->
<div id="newPermitModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-file-pen text-brand-medium"></i>
                New Permit Application
            </h3>
            <button onclick="ModalSystem.close('newPermitModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="newPermitForm" class="p-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Applicant Name</label>
                    <input type="text" id="permit_applicant" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Owner Name</label>
                    <input type="text" id="permit_owner" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Business Category (PD 856)</label>
                <select id="permit_type" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                    <option value="">Select Business Category</option>
                    <option value="Food & Water Establishment">Food &amp; Water Establishment (Eatery, Bakery, Stall, Water Refilling)</option>
                    <option value="Personal Care & Service">Personal Care &amp; Service (Salon, Barbershop, Laundry, Clinic)</option>
                    <option value="Non-Food / Public Accommodation">Non-Food / Public Accommodation (Sari-Sari Store, Retail, Boarding House)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Address</label>
                <input type="text" id="permit_address" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Contact</label>
                    <input type="text" id="permit_contact" required minlength="11" maxlength="12" pattern="^(09|639)[0-9]{9}$" inputmode="numeric" placeholder="09XXXXXXXXX or 639XXXXXXXXX" class="permit-contact w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Email</label>
                    <input type="email" id="permit_email" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1 flex items-center justify-between">
                    <span>Fee (₱)</span>
                    <span class="text-[10px] text-brand-medium font-medium lowercase flex items-center gap-1">
                        <i class="fa-solid fa-scale-balanced"></i> from fee structure
                    </span>
                </label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm font-semibold">₱</span>
                    <input type="number" id="permit_fee" required step="0.01" min="0" readonly
                           placeholder="Select Business Type to calculate fee"
                           class="w-full pl-8 pr-3 py-2 border border-slate-200 rounded-lg text-sm bg-slate-50 text-slate-800 font-bold focus:outline-none cursor-not-allowed">
                </div>
                <div id="permit_fee_breakdown" class="hidden mt-2 p-2.5 bg-brand-light/70 rounded-xl border border-brand-border/70 text-xs text-brand-dark flex items-start gap-2">
                    <i class="fa-solid fa-circle-info mt-0.5 text-brand-medium"></i>
                    <div>
                        <span class="font-semibold" id="permit_fee_category">Food Establishment</span>
                        <div class="text-[11px] text-slate-600 mt-0.5" id="permit_fee_math">Base Fee: ₱1,500.00 + Inspection Fee: ₱500.00 = <strong>Total: ₱2,000.00</strong></div>
                    </div>
                </div>

                <!-- Dynamic Mandatory Category Requirements & Reference Record Container -->
                <div id="permit_requirements_container" class="hidden mt-3 p-3.5 bg-slate-50 rounded-xl border border-slate-200">
                    <div class="flex items-center justify-between mb-1.5 pb-1.5 border-b border-slate-200/60">
                        <span class="text-xs font-bold text-slate-800 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa-solid fa-folder-open text-brand-medium"></i>
                            Mandatory Category Requirements & Document Records
                        </span>
                        <span id="permit_req_count" class="text-[10px] font-bold px-2 py-0.5 bg-brand-light text-brand-dark rounded-full border border-brand-border"></span>
                    </div>
                    <p class="text-[11px] text-slate-500 mb-2">
                        Specify certificate ID/serial # or indicate physical photocopy on-file for easy tracking in Document Records:
                    </p>
                    <div id="permit_requirements_list" class="space-y-2 text-xs">
                        <!-- Rendered dynamically on business type select -->
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Notes</label>
                <textarea id="permit_notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none" placeholder="Additional notes..."></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="ModalSystem.close('newPermitModal')"
                        class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold">
                    <i class="fa-solid fa-file-pen mr-1.5"></i> Submit Application
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================ -->
<!-- VIEW PERMIT MODAL                                            -->
<!-- ============================================================ -->
<div id="viewPermitModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900">Permit Application Details</h3>
            <button onclick="ModalSystem.close('viewPermitModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div id="permitDetailsContent" class="p-6">
            <div class="flex items-center justify-center py-10 text-slate-400 text-sm">
                <i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading...
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- ASSIGN TO INSPECTOR MODAL                                    -->
<!-- ============================================================ -->
<div id="assignInspectorModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-user-check text-brand-medium"></i>
                <span id="assignModalTitle">Assign to Inspector</span>
            </h3>
            <button onclick="ModalSystem.close('assignInspectorModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="assignInspectorForm" class="p-6 space-y-4">
            <input type="hidden" id="assign_permit_id">
            
            <div class="p-3.5 bg-brand-light/50 rounded-xl border border-brand-border/70 flex items-start gap-3">
                <div class="w-10 h-10 rounded-lg bg-white border border-brand-border flex items-center justify-center text-brand-dark flex-shrink-0">
                    <i class="fa-solid fa-building text-base"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p id="assignApplicant" class="font-bold text-slate-900 text-sm truncate">Loading...</p>
                    <div class="flex items-center gap-2 mt-0.5 text-xs text-slate-500 flex-wrap">
                        <span id="assignPermitCode" class="font-mono text-brand-dark font-semibold">Loading...</span>
                        <span>•</span>
                        <span id="assignBusinessType" class="text-slate-600">Business Type</span>
                    </div>
                    <p id="assignAddress" class="text-xs text-slate-500 mt-1 truncate"></p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">
                    Select Inspector <span class="text-rose-500">*</span>
                </label>
                <select id="assign_inspector_id" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                    <option value="">Loading inspectors...</option>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">
                        Inspection Date <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" id="assign_inspection_date" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">
                        Scheduled Time
                    </label>
                    <input type="time" id="assign_inspection_time" value="09:00" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Notes / Instructions for Inspector</label>
                <textarea id="assign_notes" rows="3" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none" placeholder="Special instructions, hazard notes, specific sanitation areas to inspect..."></textarea>
            </div>

            <div class="p-3 rounded-xl bg-blue-50/70 border border-blue-100 text-xs text-blue-800 flex items-start gap-2.5">
                <i class="fa-solid fa-circle-info mt-0.5 text-blue-500 flex-shrink-0"></i>
                <div>
                    <span>Assigning an inspector moves this permit to <strong class="text-blue-900">Under Review</strong> and automatically schedules the inspection in the <a href="inspections.php" target="_blank" class="underline font-semibold hover:text-blue-950">Inspections sub-feature</a>.</span>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="ModalSystem.close('assignInspectorModal')"
                        class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">
                    Cancel
                </button>
                <button type="submit" id="btnSubmitAssign"
                        class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold flex items-center gap-1.5 shadow-sm">
                    <i class="fa-solid fa-calendar-check text-xs"></i> <span>Assign & Schedule</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================ -->
<!-- EDIT PERMIT MODAL                                            -->
<!-- ============================================================ -->
<div id="editPermitModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-brand-medium"></i>
                Edit Permit Application
            </h3>
            <button onclick="ModalSystem.close('editPermitModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="editPermitForm" class="p-6 space-y-4">
            <input type="hidden" id="edit_permit_id">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Applicant Name</label>
                    <input type="text" id="edit_applicant" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Owner Name</label>
                    <input type="text" id="edit_owner" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Business Category (PD 856)</label>
                <select id="edit_type" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                    <option value="">Select Business Category</option>
                    <option value="Food & Water Establishment">Food &amp; Water Establishment (Eatery, Bakery, Stall, Water Refilling)</option>
                    <option value="Personal Care & Service">Personal Care &amp; Service (Salon, Barbershop, Laundry, Clinic)</option>
                    <option value="Non-Food / Public Accommodation">Non-Food / Public Accommodation (Sari-Sari Store, Retail, Boarding House)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Address</label>
                <input type="text" id="edit_address" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Contact</label>
                    <input type="text" id="edit_contact" required minlength="11" maxlength="12" pattern="^(09|639)[0-9]{9}$" inputmode="numeric" placeholder="09XXXXXXXXX or 639XXXXXXXXX" class="permit-contact w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Email</label>
                    <input type="email" id="edit_email" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1 flex items-center justify-between">
                    <span>Fee (₱)</span>
                    <span class="text-[10px] text-brand-medium font-medium lowercase flex items-center gap-1">
                        <i class="fa-solid fa-scale-balanced"></i> from fee structure
                    </span>
                </label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm font-semibold">₱</span>
                    <input type="number" id="edit_fee" required step="0.01" min="0" readonly
                           placeholder="Select Business Type to calculate fee"
                           class="w-full pl-8 pr-3 py-2 border border-slate-200 rounded-lg text-sm bg-slate-50 text-slate-800 font-bold focus:outline-none cursor-not-allowed">
                </div>
                <div id="edit_fee_breakdown" class="hidden mt-2 p-2.5 bg-brand-light/70 rounded-xl border border-brand-border/70 text-xs text-brand-dark flex items-start gap-2">
                    <i class="fa-solid fa-circle-info mt-0.5 text-brand-medium"></i>
                    <div>
                        <span class="font-semibold" id="edit_fee_category">Food Establishment</span>
                        <div class="text-[11px] text-slate-600 mt-0.5" id="edit_fee_math">Base Fee: ₱1,500.00 + Inspection Fee: ₱500.00 = <strong>Total: ₱2,000.00</strong></div>
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Notes</label>
                <textarea id="edit_notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none" placeholder="Additional notes..."></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="ModalSystem.close('editPermitModal')"
                        class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================ -->
<!-- SPECIFIC DATE MODAL                                          -->
<!-- ============================================================ -->
<div id="specificDateModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-calendar-days text-brand-medium"></i>
                Specific Date
            </h3>
            <button onclick="ModalSystem.close('specificDateModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">From</label>
                <input type="date" id="modalFilterDateFrom" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">To</label>
                <input type="date" id="modalFilterDateTo" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div id="modalDateError" class="hidden p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-600 flex items-center gap-1.5">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>The start date cannot be after the end date.</span>
            </div>
        </div>
        <div class="flex items-center justify-between gap-2 px-6 pb-6 pt-2 border-t border-slate-100">
            <button type="button" onclick="clearSpecificDateFilter()"
                    class="px-4 py-2 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 transition text-sm font-semibold">
                Clear
            </button>
            <div class="flex gap-2">
                <button type="button" onclick="ModalSystem.close('specificDateModal')"
                        class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">
                    Cancel
                </button>
                <button type="button" onclick="applySpecificDateFilter()"
                        class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold">
                    Apply Filter
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- RECORD TREASURY OFFICIAL RECEIPT (O.R.) MODAL                -->
<!-- ============================================================ -->
<div id="recordTreasuryORModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-building-columns text-brand-medium"></i>
                Record City Treasurer's Office Official Receipt
            </h3>
            <button onclick="ModalSystem.close('recordTreasuryORModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-6 space-y-4">
            <input type="hidden" id="treasury_or_permit_id">
            <div class="p-3.5 bg-brand-light/50 rounded-xl border border-brand-border/70 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-bold text-brand-dark uppercase tracking-wide" id="treasury_or_permit_code">SAN-0000</p>
                    <p class="text-sm font-bold text-slate-900" id="treasury_or_applicant">Applicant Name</p>
                    <p class="text-xs text-slate-500" id="treasury_or_business_type">Business Type</p>
                </div>
                <div class="text-right">
                    <p class="text-[10px] text-slate-500 uppercase font-semibold">Assessed Fee</p>
                    <p class="text-lg font-black text-brand-dark" id="treasury_or_amount_display">₱0.00</p>
                </div>
            </div>
            <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-[11px] text-amber-800 flex items-start gap-2">
                <i class="fa-solid fa-scale-balanced text-amber-600 mt-0.5"></i>
                <span>Per RA 7160 (Local Government Code), all sanitation permit fees are paid directly at the <strong>City Treasurer's Office — Authorized Collecting Officer</strong>. Issue an Order of Payment first, then record the Official Receipt (O.R.) number below.</span>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Payment Channel (City Treasurer's Office)</label>
                <select id="treasury_or_method" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                    <option value="City Treasurer Window (Cash)">City Treasurer Window (Cash)</option>
                    <option value="Manager's / Cashier's Check (CTO)">Manager's / Cashier's Check (CTO)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Official Receipt (O.R.) Number <span class="text-rose-500">*</span></label>
                <input type="text" id="treasury_or_number" required placeholder="Enter exact O.R. # from City Treasurer's Office" autocomplete="off" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm font-mono focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                <p class="text-[11px] text-slate-400 mt-1">Must match the physical Official Receipt issued by the City Treasurer's Office (never auto-generated).</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Exact Amount Paid (₱) <span class="text-rose-500">*</span></label>
                    <input type="number" id="treasury_or_amount_input" required step="0.01" min="0.01" placeholder="0.00" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm font-semibold focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">O.R. Date <span class="text-rose-500">*</span></label>
                    <input type="date" id="treasury_or_date" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Payer Name on O.R. <span class="text-rose-500">*</span></label>
                <input type="text" id="treasury_or_payer_name" required placeholder="Exact name printed on Official Receipt" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Remarks</label>
                <input type="text" id="treasury_or_notes" placeholder="Optional verification notes (e.g. Window #, Collecting Officer)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="printOrderOfPayment(document.getElementById('treasury_or_permit_id').value)"
                        class="px-3 py-2 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 transition text-xs font-semibold flex items-center gap-1.5">
                    <i class="fa-solid fa-print"></i> Print Order of Payment
                </button>
                <div class="flex gap-2">
                    <button type="button" onclick="ModalSystem.close('recordTreasuryORModal')"
                            class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">
                        Cancel
                    </button>
                    <button type="button" onclick="submitTreasuryOR()"
                            class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold flex items-center gap-1.5">
                        <i class="fa-solid fa-check-double text-xs"></i> Save O.R.
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- TOAST SYSTEM                                                 -->
<!-- ============================================================ -->
<?php include_once __DIR__ . '/../../includes/toast.php'; ?>

<!-- ============================================================ -->
<!-- JAVASCRIPT - API-Driven Application                         -->
<!-- ============================================================ -->
<script>
const INSPECTION_TIMING = <?php echo json_encode($inspectionTiming); ?>;
// ============================================================
// API CONFIGURATION
// ============================================================
const API_BASE = '../../api/permits.php';
const REQUIRE_OR_BEFORE_RELEASE = <?php echo $requireOrBeforeRelease ? 'true' : 'false'; ?>;
let currentPage = 1;
const PAGE_LIMIT = 5;
let totalPages = 1;
let totalRecords = 0;
let permitsCache = {};
let activeDateFrom = '';
let activeDateTo = '';

// ============================================================
// OFFICIAL SANITATION REQUIREMENTS MATRIX (PD 856 Regulated Establishments)
// Includes the 4 Core Required Documents:
//   1. Valid ID
//   2. Barangay Clearance
//   3. DTI/SEC Registration
//   4. Sanitary Compliance / Water-Pest Certificate
// ============================================================
const CORE_SANITATION_DOCS = [
    'Valid ID',
    'Barangay Clearance',
    'DTI/SEC Registration',
    'Sanitary Compliance / Water-Pest Certificate'
];

const SANITATION_REQUIREMENTS_MATRIX = {
    'Food & Water Establishment': [
        ...CORE_SANITATION_DOCS,
        'Certificate of Water Potability (Drinking Water & Ice)',
        'Health Certificates for Food & Non-Food Handlers'
    ],
    'Personal Care & Service': [
        ...CORE_SANITATION_DOCS,
        'Tool Sterilization & Hygiene Compliance Record',
        'Health Certificates for Service Staff / Attendants'
    ],
    'Non-Food / Public Accommodation': [
        ...CORE_SANITATION_DOCS,
        'Solid Waste Segregation & Basic Sanitary Compliance',
        'Health Certificates for Employees / Caretakers'
    ]
};

const FEE_STRUCTURE = {
    'Food & Water Establishment': { base_fee: 1500, inspection_fee: 500, total: 2000 },
    'Personal Care & Service': { base_fee: 1000, inspection_fee: 400, total: 1400 },
    'Non-Food / Public Accommodation': { base_fee: 1200, inspection_fee: 400, total: 1600 }
};

function normalizeBusinessCategory(businessType) {
    const raw = (businessType || '').trim();
    if (!raw) return '';
    if (SANITATION_REQUIREMENTS_MATRIX[raw]) return raw;
    const lower = raw.toLowerCase();
    if (/(food|restaurant|eatery|water|refill|market|meat|poultry|fish|bakery|bakeshop|canteen|carinderia)/.test(lower)) {
        return 'Food & Water Establishment';
    }
    if (/(salon|barber|spa|massage|service|clinic|pharmacy|facial|skin|laundry|funeral)/.test(lower)) {
        return 'Personal Care & Service';
    }
    return 'Non-Food / Public Accommodation';
}

async function initFeeStructure() {
    try {
        const res = await fetch('../../api/payments.php?fee_structure=true');
        const json = await res.json();
        if (json && json.success && Array.isArray(json.data)) {
            json.data.forEach(item => {
                FEE_STRUCTURE[item.category] = {
                    base_fee: parseFloat(item.base_fee) || 0,
                    inspection_fee: parseFloat(item.inspection_fee) || 0,
                    total: parseFloat(item.total) || 0
                };
            });
        }
    } catch (e) {
        // Fallback to built-in fee schedule
    }
}

function updateFeeFromStructure(typeSelectId, feeInputId, breakdownContainerId, categorySpanId, mathDivId) {
    const typeSelect = document.getElementById(typeSelectId);
    const feeInput = document.getElementById(feeInputId);
    const breakdown = document.getElementById(breakdownContainerId);
    const catSpan = document.getElementById(categorySpanId);
    const mathDiv = document.getElementById(mathDivId);

    if (!typeSelect || !feeInput) return;

    const selectedType = normalizeBusinessCategory(typeSelect.value);
    const feeData = FEE_STRUCTURE[selectedType] || FEE_STRUCTURE['Non-Food / Public Accommodation'];

    if (selectedType) {
        feeInput.value = feeData.total.toFixed(2);
        if (breakdown && catSpan && mathDiv) {
            catSpan.textContent = selectedType;
            mathDiv.innerHTML = `Base Fee: ₱${feeData.base_fee.toLocaleString('en-US', {minimumFractionDigits: 2})} + Inspection Fee: ₱${feeData.inspection_fee.toLocaleString('en-US', {minimumFractionDigits: 2})} = <strong>Total: ₱${feeData.total.toLocaleString('en-US', {minimumFractionDigits: 2})}</strong>`;
            breakdown.classList.remove('hidden');
        }
    } else {
        feeInput.value = '';
        if (breakdown) {
            breakdown.classList.add('hidden');
        }
    }

    renderRequirementsChecklist(selectedType);
}

function renderRequirementsChecklist(businessType) {
    const reqContainer = document.getElementById('permit_requirements_container');
    const reqList = document.getElementById('permit_requirements_list');
    const reqCount = document.getElementById('permit_req_count');

    if (!reqContainer || !reqList) return;

    if (!businessType) {
        reqContainer.classList.add('hidden');
        return;
    }

    const normalizedType = normalizeBusinessCategory(businessType);
    const requirements = SANITATION_REQUIREMENTS_MATRIX[normalizedType] || SANITATION_REQUIREMENTS_MATRIX['Non-Food / Public Accommodation'];

    reqList.innerHTML = requirements.map((req, idx) => `
        <div id="req_card_${idx}" class="p-2.5 bg-slate-50 rounded-lg border border-slate-200 shadow-2xs space-y-1.5 transition-all">
            <div class="flex items-center justify-between gap-2 font-semibold text-slate-800 text-xs">
                <span id="req_doc_title_${idx}" class="text-slate-700">${escapeHtml(req)}</span>
                <span id="req_status_badge_${idx}" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 flex-shrink-0"><i class="fa-solid fa-circle-xmark mr-1" aria-hidden="true"></i>Missing</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-0.5">
                <div>
                    <select name="req_doc_state_${idx}"
                            id="req_doc_state_${idx}"
                            onchange="updateReqDocState(${idx})"
                            class="req-doc-state-select w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white font-semibold focus:ring-1 focus:ring-brand-medium outline-none">
                        <option value="Missing" selected>Missing</option>
                        <option value="Received">Received</option>
                        <option value="Verified">Verified</option>
                        <option value="To Follow">To Follow</option>
                    </select>
                </div>
                <div>
                    <input type="text"
                           name="req_doc_id_${idx}"
                           id="req_doc_id_${idx}"
                           data-req-title="${escapeHtml(req)}"
                           placeholder="Cert / Serial Ref ID (optional)"
                           class="req-doc-ref-input w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white focus:ring-1 focus:ring-brand-medium outline-none font-mono">
                </div>
                <div>
                    <select name="req_doc_type_${idx}"
                            id="req_doc_type_${idx}"
                            onchange="toggleDropZone(${idx})"
                            class="req-doc-type-select w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-slate-50 focus:ring-1 focus:ring-brand-medium outline-none">
                        <option value="Not Provided Yet" selected>Not Provided Yet</option>
                        <option value="Physical Copy (Photocopy On-File)">Physical Copy (Photocopy On-File)</option>
                        <option value="Digital Upload">Digital Upload (Drag & Drop File)</option>
                        <option value="To Follow">To Follow</option>
                    </select>
                </div>
            </div>

            <!-- Drag & Drop File Upload Box (Triggered on Digital Upload) -->
            <div id="dropzone_container_${idx}" class="hidden mt-2 p-3 border-2 border-dashed border-brand-medium/40 rounded-xl bg-brand-light/20 hover:bg-brand-light/50 transition text-center cursor-pointer relative group">
                <input type="file"
                       id="req_doc_file_${idx}"
                       class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                       accept=".pdf,.png,.jpg,.jpeg,.doc,.docx"
                       onchange="handleFileDropSelect(${idx}, this.files)">
                <div id="dropzone_prompt_${idx}" class="space-y-1">
                    <i class="fa-solid fa-cloud-arrow-up text-brand-medium text-lg group-hover:scale-110 transition-transform"></i>
                    <p class="text-xs font-semibold text-slate-700">Drag & Drop digital file here or <span class="text-brand-dark underline font-bold">Browse File</span></p>
                    <p class="text-[10px] text-slate-400">Supports PDF, PNG, JPG, DOCX (Max 10MB)</p>
                </div>
                <div id="dropzone_file_preview_${idx}" class="hidden flex items-center justify-between bg-white p-2 rounded-lg border border-brand-border text-xs text-brand-dark font-semibold">
                    <span class="flex items-center gap-1.5 truncate max-w-[220px]" id="dropzone_file_name_${idx}">
                        <i class="fa-solid fa-file-check text-brand-medium"></i> No file selected
                    </span>
                    <button type="button" onclick="clearDropzoneFile(${idx}, event)" class="text-rose-500 hover:text-rose-700 text-xs px-1.5 py-0.5 rounded hover:bg-rose-50 z-20">
                        <i class="fa-solid fa-xmark"></i> Remove
                    </button>
                </div>
            </div>
        </div>
    `).join('');

    if (reqCount) {
        reqCount.textContent = `${requirements.length} Required Documents (All Missing by Default)`;
    }

    reqContainer.classList.remove('hidden');
}

function updateReqDocState(idx) {
    const stateSelect = document.getElementById(`req_doc_state_${idx}`);
    const card = document.getElementById(`req_card_${idx}`);
    const badge = document.getElementById(`req_status_badge_${idx}`);
    const typeSelect = document.getElementById(`req_doc_type_${idx}`);
    const dropzone = document.getElementById(`dropzone_container_${idx}`);
    if (!stateSelect || !card || !badge) return;

    const state = stateSelect.value;
    if (state === 'Verified') {
        card.className = 'p-2.5 bg-white rounded-lg border border-emerald-200 shadow-2xs space-y-1.5 transition-all';
        badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 flex-shrink-0';
        badge.innerHTML = '<i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>Verified';
        if (typeSelect && (typeSelect.value === 'Not Provided Yet' || typeSelect.value === 'To Follow')) {
            typeSelect.value = 'Physical Copy (Photocopy On-File)';
        }
    } else if (state === 'Received') {
        card.className = 'p-2.5 bg-white rounded-lg border border-blue-200 shadow-2xs space-y-1.5 transition-all';
        badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 flex-shrink-0';
        badge.innerHTML = '<i class="fa-solid fa-inbox mr-1" aria-hidden="true"></i>Received';
        if (typeSelect && (typeSelect.value === 'Not Provided Yet' || typeSelect.value === 'To Follow')) {
            typeSelect.value = 'Physical Copy (Photocopy On-File)';
        }
    } else if (state === 'To Follow') {
        card.className = 'p-2.5 bg-amber-50/50 rounded-lg border border-amber-200 shadow-2xs space-y-1.5 transition-all';
        badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 flex-shrink-0';
        badge.innerHTML = '<i class="fa-solid fa-clock mr-1" aria-hidden="true"></i>To Follow';
        if (typeSelect) typeSelect.value = 'To Follow';
        if (dropzone) dropzone.classList.add('hidden');
    } else {
        card.className = 'p-2.5 bg-slate-50 rounded-lg border border-slate-200 shadow-2xs space-y-1.5 transition-all';
        badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 flex-shrink-0';
        badge.innerHTML = '<i class="fa-solid fa-circle-xmark mr-1" aria-hidden="true"></i>Missing';
        if (typeSelect) typeSelect.value = 'Not Provided Yet';
        if (dropzone) dropzone.classList.add('hidden');
    }
}

function toggleDropZone(idx) {
    const typeSelect = document.getElementById(`req_doc_type_${idx}`);
    const dropzone = document.getElementById(`dropzone_container_${idx}`);
    const stateSelect = document.getElementById(`req_doc_state_${idx}`);
    if (!typeSelect || !dropzone) return;

    if (typeSelect.value === 'Digital Upload') {
        dropzone.classList.remove('hidden');
        if (stateSelect && (stateSelect.value === 'Missing' || stateSelect.value === 'To Follow')) {
            stateSelect.value = 'Received';
            updateReqDocState(idx);
        }
    } else {
        dropzone.classList.add('hidden');
        if (typeSelect.value === 'To Follow' && stateSelect && stateSelect.value !== 'To Follow') {
            stateSelect.value = 'To Follow';
            updateReqDocState(idx);
        } else if (typeSelect.value === 'Not Provided Yet' && stateSelect && stateSelect.value !== 'Missing') {
            stateSelect.value = 'Missing';
            updateReqDocState(idx);
        }
    }
}

function handleFileDropSelect(idx, files) {
    if (!files || !files.length) return;
    const file = files[0];
    const prompt = document.getElementById(`dropzone_prompt_${idx}`);
    const preview = document.getElementById(`dropzone_file_preview_${idx}`);
    const fileNameSpan = document.getElementById(`dropzone_file_name_${idx}`);
    const refInput = document.getElementById(`req_doc_id_${idx}`);

    if (prompt && preview && fileNameSpan) {
        prompt.classList.add('hidden');
        preview.classList.remove('hidden');
        preview.classList.add('flex');
        fileNameSpan.innerHTML = `<i class="fa-solid fa-file-circle-check text-brand-medium mr-1"></i> ${escapeHtml(file.name)}`;
    }

    if (refInput && !refInput.value.trim()) {
        refInput.value = 'DIGITAL: ' + file.name;
    }
}

function clearDropzoneFile(idx, event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    const fileInput = document.getElementById(`req_doc_file_${idx}`);
    const prompt = document.getElementById(`dropzone_prompt_${idx}`);
    const preview = document.getElementById(`dropzone_file_preview_${idx}`);
    const refInput = document.getElementById(`req_doc_id_${idx}`);

    if (fileInput) fileInput.value = '';
    if (prompt && preview) {
        prompt.classList.remove('hidden');
        preview.classList.add('hidden');
        preview.classList.remove('flex');
    }
    if (refInput && refInput.value.startsWith('DIGITAL: ')) {
        refInput.value = '';
    }
}

// ============================================================
// STATUS COLOR MAP
// ============================================================
const STATUS_COLORS = {
    pending: 'bg-amber-100 text-amber-700',
    under_review: 'bg-blue-100 text-blue-700',
    approved: 'bg-emerald-100 text-emerald-700',
    rejected: 'bg-rose-100 text-rose-700',
    expired: 'bg-slate-100 text-slate-500'
};

const STATUS_LABELS = {
    pending: 'Pending',
    under_review: 'Under Review',
    approved: 'Approved',
    rejected: 'Rejected',
    expired: 'Expired'
};

// ============================================================
// API HELPER
// ============================================================
async function apiRequest(url, options = {}) {
    const csrfToken = window.CrudAjax ? window.CrudAjax.getCsrfToken() : '';
    const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        ...(csrfToken ? { 'X-CSRF-Token': csrfToken } : {}),
        ...(options.headers || {})
    };
    try {
        const response = await fetch(url, {
            ...options,
            headers
        });
        const data = await response.json();
        if (!data.success) {
            throw new Error(data.message || 'API request failed');
        }
        return data;
    } catch (err) {
        console.error('API Error:', err);
        throw err;
    }
}

// ============================================================
// LOAD STATS
// ============================================================
async function loadStats() {
    try {
        const result = await apiRequest(API_BASE + '?action=summary');
        const stats = result.data;
        
        document.getElementById('statsContainer').innerHTML = `
            <!-- Card 1: Total Applications -->
            <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
                <div class="absolute -top-12 -right-12 w-24 h-24 bg-blue-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
                <div class="relative">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                            <i class="fa-solid fa-file-lines text-lg"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-black text-slate-900">${stats.total}</p>
                            <p class="text-xs font-medium text-slate-500">Total Applications</p>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <span class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-clipboard-list mr-1" aria-hidden="true"></i>All permits</span>
                        <span class="text-[10px] text-slate-400">${stats.approved} approved</span>
                    </div>
                </div>
            </div>

            <!-- Card 2: Pending -->
            <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
                <div class="absolute -top-12 -right-12 w-24 h-24 bg-amber-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
                <div class="relative">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-amber-200">
                            <i class="fa-solid fa-clock text-lg"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-black text-amber-600">${stats.pending}</p>
                            <p class="text-xs font-medium text-slate-500">Pending</p>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <span class="px-2 py-0.5 bg-amber-100 text-amber-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-hourglass-half mr-1" aria-hidden="true"></i>Awaiting</span>
                        <span class="text-[10px] text-slate-400">Initial review</span>
                    </div>
                </div>
            </div>

            <!-- Card 3: Under Review -->
            <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
                <div class="absolute -top-12 -right-12 w-24 h-24 bg-blue-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
                <div class="relative">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                            <i class="fa-solid fa-clipboard-list text-lg"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-black text-blue-600">${stats.under_review}</p>
                            <p class="text-xs font-medium text-slate-500">Under Review</p>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <span class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-magnifying-glass mr-1" aria-hidden="true"></i>In progress</span>
                        <span class="text-[10px] text-slate-400">Being evaluated</span>
                    </div>
                </div>
            </div>

            <!-- Card 4: Approved -->
            <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
                <div class="absolute -top-12 -right-12 w-24 h-24 bg-emerald-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
                <div class="relative">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-emerald-200">
                            <i class="fa-solid fa-check-circle text-lg"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-black text-emerald-600">${stats.approved}</p>
                            <p class="text-xs font-medium text-slate-500">Approved</p>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>Granted</span>
                        <span class="text-[10px] text-slate-400">Permits issued</span>
                    </div>
                </div>
            </div>

            <!-- Card 5: Rejected -->
            <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
                <div class="absolute -top-12 -right-12 w-24 h-24 bg-rose-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
                <div class="relative">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 bg-gradient-to-br from-rose-500 to-rose-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-rose-200">
                            <i class="fa-solid fa-circle-xmark text-lg"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-black text-rose-600">${stats.rejected}</p>
                            <p class="text-xs font-medium text-slate-500">Rejected</p>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <span class="px-2 py-0.5 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-circle-xmark mr-1" aria-hidden="true"></i>Denied</span>
                        <span class="text-[10px] text-slate-400">Non-compliant</span>
                    </div>
                </div>
            </div>

            <!-- Card 6: Expired -->
            <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
                <div class="absolute -top-12 -right-12 w-24 h-24 bg-slate-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
                <div class="relative">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 bg-gradient-to-br from-slate-500 to-slate-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-slate-200">
                            <i class="fa-solid fa-calendar-xmark text-lg"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-black text-slate-600">${stats.expired}</p>
                            <p class="text-xs font-medium text-slate-500">Expired</p>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <span class="px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold"><i class="fa-solid fa-calendar-xmark mr-1" aria-hidden="true"></i>Overdue</span>
                        <span class="text-[10px] text-slate-400">Needs renewal</span>
                    </div>
                </div>
            </div>
        `;

        const totalRevEl = document.getElementById('totalRevenue');
        if (totalRevEl && stats.total_revenue !== undefined) {
            totalRevEl.textContent = '₱' + Number(stats.total_revenue).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    } catch (err) {
        document.getElementById('statsContainer').innerHTML = `
            <div class="col-span-full flex items-center justify-center py-8 text-rose-500">
                <i class="fa-solid fa-exclamation-circle mr-2"></i> Failed to load statistics
            </div>
        `;
    }
}

// ============================================================
// LOAD PERMITS
// ============================================================
async function loadPermits(page = 1) {
    window._lastPermitFetchTime = Date.now();
    currentPage = page;
    const search = document.getElementById('searchPermit').value.trim();
    const status = document.getElementById('filterStatus').value;
    const type = document.getElementById('filterType').value;
    const dateFrom = activeDateFrom;
    const dateTo = activeDateTo;

    if (dateFrom && dateTo && dateFrom > dateTo) {
        ModalSystem.toast.error('The start date cannot be after the end date');
        return;
    }

    let url = API_BASE + '?page=' + page + '&limit=' + PAGE_LIMIT;
    if (search) url += '&q=' + encodeURIComponent(search);
    if (status) url += '&status=' + encodeURIComponent(status);
    if (type) url += '&type=' + encodeURIComponent(type);
    if (dateFrom) url += '&date_from=' + encodeURIComponent(dateFrom);
    if (dateTo) url += '&date_to=' + encodeURIComponent(dateTo);

    try {
        const result = await apiRequest(url);
        const permits = result.data || [];
        totalPages = result.total_pages || 1;
        totalRecords = result.total || 0;

        // Cache permits by ID
        permits.forEach(p => { permitsCache[p.id] = p; });

        renderTable(permits);
        renderPagination();
    } catch (err) {
        document.getElementById('permitTableBody').innerHTML = `
            <tr>
                <td colspan="8" class="px-4 py-10 text-center text-rose-500">
                    <i class="fa-solid fa-exclamation-circle mr-2"></i> Failed to load permits: ${err.message}
                </td>
            </tr>
        `;
    }
}

function getPrimaryPermitAction(p) {
    const status = (p.status || 'pending').toLowerCase();
    if (!p.paid && (status === 'pending' || status === 'under_review')) {
        return `<button onclick="openRecordTreasuryORModal(${p.id})"
                        class="px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-lg text-[11px] font-semibold transition flex items-center gap-1 whitespace-nowrap"
                        title="Issue Order of Payment or record City Treasurer O.R.">
                    <i class="fa-solid fa-building-columns text-[10px]"></i> Record O.R.
                </button>`;
    }
    if (status === 'pending') {
        return `<button onclick="openAssignInspectorModal(${p.id})"
                        class="px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-[11px] font-semibold transition flex items-center gap-1 whitespace-nowrap"
                        title="Assign a Sanitation Inspector and schedule inspection">
                    <i class="fa-solid fa-user-check text-[10px]"></i> Assign Inspector
                </button>`;
    }
    if (status === 'under_review') {
        return `<button onclick="openAssignInspectorModal(${p.id})"
                        class="px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-[11px] font-semibold transition flex items-center gap-1 whitespace-nowrap"
                        title="Reassign or reschedule inspection">
                    <i class="fa-solid fa-clipboard-check text-[10px]"></i> Inspection
                </button>`;
    }
    if (status === 'rejected') {
        return `<button onclick="reapplyPermit(${p.id})"
                        class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-[11px] font-semibold transition flex items-center gap-1 whitespace-nowrap"
                        title="Create a new application from this record">
                    <i class="fa-solid fa-file-circle-plus text-[10px]"></i> Re-apply
                </button>`;
    }
    return `<button onclick="viewPermit(${p.id})"
                    class="px-2.5 py-1 bg-brand-light/70 hover:bg-brand-light text-brand-dark border border-brand-border rounded-lg text-[11px] font-semibold transition flex items-center gap-1 whitespace-nowrap"
                    title="View Permit Details">
                <i class="fa-solid fa-eye text-[10px]"></i> View
            </button>`;
}

// ============================================================
// RENDER TABLE
// ============================================================
function renderTable(permits) {
    const tbody = document.getElementById('permitTableBody');
    const emptyState = document.getElementById('emptyState');
    const emptyIcon = document.getElementById('emptyIcon');
    const emptyTitle = document.getElementById('emptyTitle');
    const emptySubtitle = document.getElementById('emptySubtitle');
    const emptyResetBtn = document.getElementById('emptyResetBtn');
    const search = document.getElementById('searchPermit').value.trim();
    const status = document.getElementById('filterStatus').value;
    const type = document.getElementById('filterType').value;
    const dateFrom = activeDateFrom;
    const dateTo = activeDateTo;

    const hasActiveFilters = Boolean(search || status || type || dateFrom || dateTo);

    if (permits.length === 0) {
        tbody.innerHTML = '';
        emptyState.classList.remove('hidden');

        if (hasActiveFilters) {
            emptyIcon.innerHTML = '<i class="fa-solid fa-file-circle-xmark text-slate-400"></i>';
            emptyTitle.textContent = 'No permits match your filters';
            emptySubtitle.textContent = 'Try adjusting your search or clearing filters';
            emptyResetBtn.classList.remove('hidden');
        } else {
            emptyIcon.innerHTML = '<i class="fa-solid fa-inbox text-slate-400"></i>';
            emptyTitle.textContent = 'No applications found';
            emptySubtitle.textContent = 'There are no permit applications yet. Click "New Application" to add one.';
            emptyResetBtn.classList.add('hidden');
        }
        return;
    }

    emptyState.classList.add('hidden');

    tbody.innerHTML = permits.map(p => {
        const statusColor = STATUS_COLORS[p.status] || STATUS_COLORS.pending;
        const statusLabel = STATUS_LABELS[p.status] || p.status;
        const dateApplied = p.created_at ? new Date(p.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', timeZone: 'Asia/Manila' }) : 'N/A';
        const paidBadge = p.paid
            ? '<span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold text-emerald-600 bg-emerald-50 border border-emerald-200/60"><i class="fa-solid fa-check mr-1" aria-hidden="true"></i>Paid</span>'
            : '<span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold text-rose-600 bg-rose-50 border border-rose-200/60"><i class="fa-solid fa-xmark mr-1" aria-hidden="true"></i>Unpaid</span>';

        const maskedApplicant = maskName(p.applicant);
        const maskedOwner = maskName(p.owner_name);
        const isVerifiedCitizen = Boolean(p.is_verified_citizen) || (Number(p.citizen_user_id) > 0);
        const verifiedCitizenBadge = isVerifiedCitizen
            ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold mt-1 bg-sky-100 text-sky-800 border border-sky-200" title="Linked to Verified CIVentral Citizen Account"><i class="fa-solid fa-circle-check text-sky-600"></i> Verified Citizen</span>'
            : '';

        return `
        <tr class="border-b border-slate-100 hover:bg-brand-light/40 transition-colors permit-row"
            data-id="${p.id}">
            <td class="px-4 py-3 font-mono text-xs text-brand-dark font-semibold">${escapeHtml(p.permit_id || '')}</td>
            <td class="px-4 py-3">
                <div>
                    <p class="font-semibold text-slate-800 text-sm maskable" data-real="${escapeHtml(p.applicant || '')}" data-masked="${escapeHtml(maskedApplicant)}">${escapeHtml(p.applicant || '')}</p>
                    <p class="text-xs text-slate-400 maskable" data-real="${escapeHtml(p.owner_name || '')}" data-masked="${escapeHtml(maskedOwner)}">${escapeHtml(p.owner_name || '')}</p>
                    ${verifiedCitizenBadge}
                </div>
            </td>
            <td class="px-4 py-3 text-slate-600 text-xs">${escapeHtml(p.business_type || '')}</td>
            <td class="px-4 py-3 text-slate-600 text-xs">${escapeHtml(p.address || '')}</td>
            <td class="px-4 py-3">
                <span class="text-xs font-semibold text-slate-700">₱${Number(p.fee).toLocaleString('en-US', { minimumFractionDigits: 2 })}</span>
                ${paidBadge}
            </td>
            <td class="px-4 py-3">
                <span class="px-2 py-1 rounded-full text-xs font-semibold ${statusColor}">
                    ${statusLabel}
                </span>
            </td>
            <td class="px-4 py-3 text-slate-500 text-xs">${escapeHtml(dateApplied)}</td>
            <td class="px-4 py-3">
                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                    <!-- Primary Status-Based Next Action -->
                    ${getPrimaryPermitAction(p)}

                    <!-- Secondary Actions -->
                    ${(p.status !== 'approved' && p.status !== 'expired') ? `
                        <button onclick="viewPermit(${p.id})"
                                class="p-1.5 text-brand-medium hover:bg-brand-light rounded-lg transition" title="View Details" aria-label="View Details">
                            <i class="fa-solid fa-eye text-sm"></i>
                        </button>
                    ` : ''}

                    ${(!p.paid && p.status === 'pending') ? `
                        <button onclick="openAssignInspectorModal(${p.id})"
                                class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Assign to Inspector" aria-label="Assign to Inspector">
                            <i class="fa-solid fa-user-check text-sm"></i>
                        </button>
                    ` : ''}

                    <!-- Edit Application -->
                    <button onclick="editPermit(${p.id})"
                            class="p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 rounded-lg transition" title="Edit Application" aria-label="Edit Application">
                        <i class="fa-solid fa-pen text-sm"></i>
                    </button>

                    <!-- Cancel Application (Pending only) -->
                    ${p.status === 'pending' ? `
                        <button onclick="cancelPermit(${p.id})"
                                class="p-1.5 text-rose-400 hover:bg-rose-50 hover:text-rose-600 rounded-lg transition" title="Cancel Application" aria-label="Cancel Application">
                            <i class="fa-solid fa-ban text-sm"></i>
                        </button>
                    ` : ''}
                </div>
            </td>
        </tr>`;
    }).join('');
}

// ============================================================
// RENDER PAGINATION
// ============================================================
function renderPagination() {
    const start = ((currentPage - 1) * PAGE_LIMIT) + 1;
    const end = Math.min(currentPage * PAGE_LIMIT, totalRecords);

    document.getElementById('paginationInfo').textContent =
        totalRecords > 0
            ? `Showing ${start} to ${end} of ${totalRecords} applications`
            : 'No applications found';

    const container = document.getElementById('paginationButtons');
    let html = '';

    html += `<button onclick="changePage(${currentPage - 1})"
        class="px-3 py-1.5 rounded-lg text-sm ${currentPage <= 1 ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100'}"
        ${currentPage <= 1 ? 'disabled' : ''}>
        <i class="fa-solid fa-chevron-left text-xs"></i>
    </button>`;

    for (let i = 1; i <= totalPages; i++) {
        html += `<button onclick="changePage(${i})"
            class="px-3 py-1.5 rounded-lg text-sm font-medium ${i === currentPage ? 'bg-brand-dark text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100'}">
            ${i}
        </button>`;
    }

    html += `<button onclick="changePage(${currentPage + 1})"
        class="px-3 py-1.5 rounded-lg text-sm ${currentPage >= totalPages ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100'}"
        ${currentPage >= totalPages ? 'disabled' : ''}>
        <i class="fa-solid fa-chevron-right text-xs"></i>
    </button>`;

    container.innerHTML = html;
}

// ============================================================
// CHANGE PAGE
// ============================================================
function changePage(page) {
    if (page < 1 || page > totalPages) return;
    loadPermits(page);
}

// ============================================================
// SEARCH & FILTER
// ============================================================
document.getElementById('searchPermit').addEventListener('input', debounce(() => loadPermits(1), 300));
document.getElementById('filterStatus').addEventListener('change', () => loadPermits(1));
document.getElementById('filterType').addEventListener('change', () => loadPermits(1));

// Business Type to Fee Structure Listeners
document.getElementById('permit_type').addEventListener('change', function() {
    updateFeeFromStructure('permit_type', 'permit_fee', 'permit_fee_breakdown', 'permit_fee_category', 'permit_fee_math');
});

document.getElementById('edit_type').addEventListener('change', function() {
    updateFeeFromStructure('edit_type', 'edit_fee', 'edit_fee_breakdown', 'edit_fee_category', 'edit_fee_math');
});

// Specific Date Modal Functions
function openSpecificDateModal() {
    const errorEl = document.getElementById('modalDateError');
    if (errorEl) errorEl.classList.add('hidden');
    document.getElementById('modalFilterDateFrom').value = activeDateFrom;
    document.getElementById('modalFilterDateTo').value = activeDateTo;
    ModalSystem.open('specificDateModal');
}

function applySpecificDateFilter() {
    const fromVal = document.getElementById('modalFilterDateFrom').value;
    const toVal = document.getElementById('modalFilterDateTo').value;
    const errorEl = document.getElementById('modalDateError');

    if (fromVal && toVal && fromVal > toVal) {
        if (errorEl) errorEl.classList.remove('hidden');
        return;
    }
    if (errorEl) errorEl.classList.add('hidden');

    activeDateFrom = fromVal;
    activeDateTo = toVal;
    updateSpecificDateButtonState();
    ModalSystem.close('specificDateModal');
    loadPermits(1);
}

function clearSpecificDateFilter() {
    document.getElementById('modalFilterDateFrom').value = '';
    document.getElementById('modalFilterDateTo').value = '';
    activeDateFrom = '';
    activeDateTo = '';
    const errorEl = document.getElementById('modalDateError');
    if (errorEl) errorEl.classList.add('hidden');
    updateSpecificDateButtonState();
    ModalSystem.close('specificDateModal');
    loadPermits(1);
}

function updateSpecificDateButtonState() {
    const label = document.getElementById('specificDateLabel');
    const badge = document.getElementById('dateFilterBadge');
    const btn = document.getElementById('specificDateBtn');

    if (activeDateFrom || activeDateTo) {
        if (activeDateFrom && activeDateTo) {
            label.textContent = `${activeDateFrom} - ${activeDateTo}`;
        } else if (activeDateFrom) {
            label.textContent = `From ${activeDateFrom}`;
        } else {
            label.textContent = `Until ${activeDateTo}`;
        }
        if (badge) badge.classList.remove('hidden');
        if (btn) {
            btn.classList.add('border-brand-medium', 'text-brand-dark', 'bg-brand-light/30');
            btn.classList.remove('border-slate-200');
        }
    } else {
        label.textContent = 'Specific Date';
        if (badge) badge.classList.add('hidden');
        if (btn) {
            btn.classList.remove('border-brand-medium', 'text-brand-dark', 'bg-brand-light/30');
            btn.classList.add('border-slate-200');
        }
    }
}

document.addEventListener('input', event => {
    if (event.target.matches('.permit-contact')) {
        event.target.value = event.target.value.replace(/\D/g, '').slice(0, 12);
    }
});

function resetFilters() {
    document.getElementById('searchPermit').value = '';
    document.getElementById('filterStatus').value = '';
    document.getElementById('filterType').value = '';
    activeDateFrom = '';
    activeDateTo = '';
    document.getElementById('modalFilterDateFrom').value = '';
    document.getElementById('modalFilterDateTo').value = '';
    const errorEl = document.getElementById('modalDateError');
    if (errorEl) errorEl.classList.add('hidden');
    updateSpecificDateButtonState();
    loadPermits(1);
}

// ============================================================
// DEBOUNCE UTILITY
// ============================================================
function debounce(fn, delay) {
    let timer;
    return function(...args) {
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(this, args), delay);
    };
}

// ============================================================
// HTML ESCAPE
// ============================================================
function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

// ============================================================
// DATA MASKING HELPER
// ============================================================
function maskName(name) {
    if (!name) return '';
    return name.split(' ').map(function(p) {
        if (!p) return '';
        return p.charAt(0).toUpperCase() + '*'.repeat(Math.max(0, p.length - 1));
    }).join(' ');
}

// ============================================================
// VIEW PERMIT
// ============================================================
async function viewPermit(id) {
    ModalSystem.open('viewPermitModal');
    document.getElementById('permitDetailsContent').innerHTML = `
        <div class="flex items-center justify-center py-10 text-slate-400 text-sm">
            <i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading...
        </div>
    `;

    try {
        const result = await apiRequest(API_BASE + '?id=' + id);
        const p = result.data;
        permitsCache[p.id] = p;

        const statusColor = STATUS_COLORS[p.status] || STATUS_COLORS.pending;
        const statusLabel = STATUS_LABELS[p.status] || p.status;
        const dateApplied = p.created_at ? new Date(p.created_at).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric', timeZone: 'Asia/Manila' }) : 'N/A';
        const dateApproved = p.approved_date ? new Date(p.approved_date).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric', timeZone: 'Asia/Manila' }) : 'Not yet';
        const expiryDate = p.expiry_date ? new Date(p.expiry_date).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric', timeZone: 'Asia/Manila' }) : 'N/A';

        const maskedApplicant = maskName(p.applicant);
        const maskedOwner = maskName(p.owner_name);
        const maskedContact = p.contact ? p.contact.slice(0, 4) + '*****' : '';

        // Rejection reason display
        let rejectionHtml = '';
        if (p.status === 'rejected' && p.rejection_reason) {
            rejectionHtml = `
                <div class="col-span-2 bg-rose-50 rounded-xl p-4 border border-rose-200">
                    <h5 class="text-sm font-bold text-rose-700 mb-2">Rejection Reason</h5>
                    <p class="text-sm text-rose-800">${escapeHtml(p.rejection_reason)}</p>
                </div>
            `;
        }

        document.getElementById('permitDetailsContent').innerHTML = `
            <div class="space-y-4">
                <div class="flex items-center gap-4 pb-4 border-b border-slate-200">
                    <div class="w-14 h-14 rounded-full bg-brand-light border border-brand-border flex items-center justify-center text-brand-dark font-bold text-xl flex-shrink-0">
                        ${p.applicant ? p.applicant.charAt(0).toUpperCase() : '?'}
                    </div>
                    <div>
                        <h4 class="text-lg font-bold text-slate-900 maskable" data-real="${escapeHtml(p.applicant || '')}" data-masked="${escapeHtml(maskedApplicant)}">${escapeHtml(p.applicant || '')}</h4>
                        <p class="text-sm text-slate-500">${escapeHtml(p.permit_id || '')} • ${escapeHtml(p.business_type || '')}</p>
                        <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold mt-1 ${statusColor}">
                            ${statusLabel.toUpperCase()}
                        </span>
                        ${(Boolean(p.is_verified_citizen) || (Number(p.citizen_user_id) > 0)) ? '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold mt-1 ml-1 bg-sky-100 text-sky-800 border border-sky-200" title="Linked to Verified CIVentral Citizen Account"><i class="fa-solid fa-circle-check text-sky-600"></i> Verified Citizen</span>' : ''}
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-slate-400 font-semibold">Owner</p>
                        <p class="text-sm text-slate-800 maskable" data-real="${escapeHtml(p.owner_name || '')}" data-masked="${escapeHtml(maskedOwner)}">${escapeHtml(p.owner_name || '')}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 font-semibold">Contact</p>
                        <p class="text-sm text-slate-800 maskable" data-real="${escapeHtml(p.contact || '')}" data-masked="${escapeHtml(maskedContact)}">${escapeHtml(p.contact || '')}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 font-semibold">Email</p>
                        <p class="text-sm text-slate-800">${escapeHtml(p.email || 'N/A')}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 font-semibold">Address</p>
                        <p class="text-sm text-slate-800">${escapeHtml(p.address || '')}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 font-semibold">Fee</p>
                        <p class="text-sm text-slate-800 font-bold">₱${Number(p.fee).toLocaleString('en-US', { minimumFractionDigits: 2 })}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 font-semibold">Payment</p>
                        <p class="mt-0.5">${p.paid ? `<span class="px-2 py-0.5 rounded text-xs font-bold bg-emerald-50 text-emerald-600 border border-emerald-200/60"><i class="fa-solid fa-check mr-1" aria-hidden="true"></i>Paid via ${escapeHtml(p.payment_method || 'N/A')}</span>` : `<span class="px-2 py-0.5 rounded text-xs font-bold bg-rose-50 text-rose-600 border border-rose-200/60"><i class="fa-solid fa-xmark mr-1" aria-hidden="true"></i>Unpaid</span>`}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 font-semibold">Date Applied</p>
                        <p class="text-sm text-slate-800">${escapeHtml(dateApplied)}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 font-semibold">Date Approved</p>
                        <p class="text-sm text-slate-800">${escapeHtml(dateApproved)}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 font-semibold">Expiry Date</p>
                        <p class="text-sm text-slate-800">${escapeHtml(expiryDate)}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 font-semibold">Inspector</p>
                        <p class="text-sm text-slate-800">${escapeHtml(p.inspector_id ? 'Inspector #' + p.inspector_id : 'Not assigned')}</p>
                    </div>
                    ${rejectionHtml}
                </div>
                ${(() => {
                    const categoryReqs = SANITATION_REQUIREMENTS_MATRIX[normalizeBusinessCategory(p.business_type)] || SANITATION_REQUIREMENTS_MATRIX['Non-Food / Public Accommodation'] || [];
                    if (!categoryReqs.length) return '';
                    const parsedDocs = {};
                    if (p.notes && p.notes.includes('[DOCUMENT REQUIREMENTS RECORD]')) {
                        p.notes.split(/\r?\n/).forEach(line => {
                            const m = line.trim().match(/^•?\s*\[(MISSING|TO_FOLLOW|TO FOLLOW|PENDING|RECEIVED|VERIFIED|SUBMITTED)\]\s*(.+?):\s*Ref#\s*([^\(]+?)(?:\s*\((.+)\))?$/i);
                            if (m) {
                                const rawState = m[1].toUpperCase().replace(/\s+/g, '_');
                                const normState = rawState === 'VERIFIED' ? 'Verified'
                                    : (rawState === 'RECEIVED' || rawState === 'SUBMITTED') ? 'Received'
                                    : (rawState === 'TO_FOLLOW' || rawState === 'PENDING') ? 'To Follow'
                                    : 'Missing';
                                parsedDocs[m[2].trim().toLowerCase()] = {
                                    state: normState,
                                    refId: (m[3] || '').trim(),
                                    mode: (m[4] || '').trim()
                                };
                            }
                        });
                    }
                    const stateBadgeMap = {
                        'Verified': 'bg-emerald-100 text-emerald-700 border-emerald-200',
                        'Received': 'bg-blue-100 text-blue-700 border-blue-200',
                        'To Follow': 'bg-amber-100 text-amber-700 border-amber-200',
                        'Missing': 'bg-rose-100 text-rose-700 border-rose-200'
                    };
                    return `
                        <div class="col-span-2 bg-slate-50 rounded-xl p-4 border border-slate-200 mt-2 space-y-2">
                            <div class="flex items-center justify-between">
                                <h5 class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1.5">
                                    <i class="fa-solid fa-folder-open text-brand-medium"></i>
                                    Document Requirements & Verification Status
                                </h5>
                                <a href="documents.php?q=${encodeURIComponent(p.applicant || '')}" class="text-[11px] font-bold text-brand-medium hover:text-brand-dark flex items-center gap-1">
                                    <i class="fa-solid fa-search"></i> Find in Documents
                                </a>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-slate-100/80 text-slate-500 font-bold uppercase text-[10px]">
                                        <tr>
                                            <th class="px-2.5 py-1.5">Requirement Item</th>
                                            <th class="px-2.5 py-1.5">Status</th>
                                            <th class="px-2.5 py-1.5">Submission Mode</th>
                                            <th class="px-2.5 py-1.5">Document / Cert Ref ID</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200">
                                        ${categoryReqs.map((r) => {
                                            const rec = parsedDocs[r.trim().toLowerCase()] || null;
                                            const state = rec ? rec.state : 'Missing';
                                            const badgeClass = stateBadgeMap[state] || stateBadgeMap['Missing'];
                                            const mode = rec && rec.mode ? rec.mode : 'Not submitted yet';
                                            const refId = rec && rec.refId && rec.refId !== 'NONE' ? rec.refId : '—';
                                            return `
                                            <tr>
                                                <td class="px-2.5 py-2 font-medium text-slate-800">${escapeHtml(r)}</td>
                                                <td class="px-2.5 py-2">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${badgeClass}">
                                                        ${escapeHtml(state)}
                                                    </span>
                                                </td>
                                                <td class="px-2.5 py-2 text-slate-600 text-[11px]">${escapeHtml(mode)}</td>
                                                <td class="px-2.5 py-2 font-mono text-slate-700 font-semibold">${escapeHtml(refId)}</td>
                                            </tr>`;
                                        }).join('')}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    `;
                })()}
                ${p.notes ? `
                    <div class="bg-brand-light/40 rounded-xl p-4 border border-brand-border">
                        <h5 class="text-sm font-bold text-slate-700 mb-2">Notes</h5>
                        <p class="text-sm text-slate-800">${escapeHtml(p.notes)}</p>
                    </div>
                ` : ''}
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
                    <button onclick="ModalSystem.close('viewPermitModal')" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">Close</button>
                    ${!p.paid ? `
                        <button onclick="ModalSystem.close('viewPermitModal'); openRecordTreasuryORModal(${p.id})" class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 transition text-sm font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-building-columns text-xs"></i> Record Treasury O.R.
                        </button>
                    ` : ''}
                    ${p.status === 'pending' ? `
                        <button onclick="ModalSystem.close('viewPermitModal'); openAssignInspectorModal(${p.id})" class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-user-check text-xs"></i> Assign to Inspector
                        </button>
                    ` : ''}
                    ${p.status === 'under_review' ? `
                        <a href="inspections.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-clipboard-list text-xs"></i> View in Inspections
                        </a>
                    ` : ''}
                    ${p.status === 'rejected' ? `
                        <button onclick="ModalSystem.close('viewPermitModal'); reapplyPermit(${p.id})" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition text-sm font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-file-circle-plus text-xs"></i> Re-apply
                        </button>
                    ` : ''}
                </div>
            </div>
        `;
    } catch (err) {
        document.getElementById('permitDetailsContent').innerHTML = `
            <div class="flex items-center justify-center py-10 text-rose-500 text-sm">
                <i class="fa-solid fa-exclamation-circle mr-2"></i> ${err.message}
            </div>
        `;
    }
}

// ============================================================
// CITY TREASURER'S OFFICE ORDER OF PAYMENT & O.R. RECORDING
// ============================================================
function openRecordTreasuryORModal(permitId) {
    const p = permitsCache[permitId];
    if (!p) return;

    document.getElementById('treasury_or_permit_id').value = p.id;
    document.getElementById('treasury_or_permit_code').textContent = p.permit_id || 'SAN';
    document.getElementById('treasury_or_applicant').textContent = p.applicant || 'N/A';
    document.getElementById('treasury_or_business_type').textContent = p.business_type || 'Non-Food / Public Accommodation';
    const fee = parseFloat(p.fee || 0);
    document.getElementById('treasury_or_amount_display').textContent = '₱' + fee.toLocaleString('en-US', { minimumFractionDigits: 2 });
    // Never auto-generate a fake O.R. number: keep empty unless a real recorded O.R. already exists
    document.getElementById('treasury_or_number').value = p.payment_reference || p.reference_number || '';
    document.getElementById('treasury_or_amount_input').value = fee > 0 ? fee.toFixed(2) : '';
    document.getElementById('treasury_or_date').value = new Date().toISOString().slice(0, 10);
    document.getElementById('treasury_or_payer_name').value = p.owner_name || p.applicant || '';
    document.getElementById('treasury_or_notes').value = '';

    ModalSystem.open('recordTreasuryORModal');
}

async function submitTreasuryOR() {
    const permitId = document.getElementById('treasury_or_permit_id').value;
    if (!permitId) return;

    const p = permitsCache[permitId];
    const assessedFee = p ? parseFloat(p.fee || 0) : 0;
    const method = document.getElementById('treasury_or_method').value;
    const orNum = document.getElementById('treasury_or_number').value.trim();
    const amountPaid = parseFloat(document.getElementById('treasury_or_amount_input').value || '0');
    const orDate = document.getElementById('treasury_or_date').value.trim();
    const payerName = document.getElementById('treasury_or_payer_name').value.trim();
    const notes = document.getElementById('treasury_or_notes').value.trim();

    if (!orNum || orNum.length < 4) {
        ModalSystem.toast.error('Please enter the valid Official Receipt (O.R.) number issued by the City Treasurer\'s Office.');
        return;
    }
    if (!amountPaid || amountPaid <= 0) {
        ModalSystem.toast.error('Please enter the exact amount paid printed on the Official Receipt.');
        return;
    }
    if (assessedFee > 0 && Math.abs(amountPaid - assessedFee) > 0.01) {
        ModalSystem.toast.error(`Amount paid (₱${amountPaid.toFixed(2)}) must match the assessed permit fee (₱${assessedFee.toFixed(2)}).`);
        return;
    }
    if (!orDate) {
        ModalSystem.toast.error('Please select the Official Receipt date.');
        return;
    }
    if (!payerName) {
        ModalSystem.toast.error('Please enter the payer name printed on the Official Receipt.');
        return;
    }

    const confirmSummary = `Confirm recording Official Receipt ${orNum} for ₱${amountPaid.toLocaleString('en-US', { minimumFractionDigits: 2 })} (Payer: ${payerName}, Date: ${orDate})? This marks the permit fee as verified against the City Treasurer's Office.`;

    const executeSave = async () => {
        try {
            const verificationNote = [
                `Official Receipt verified against City Treasurer's Office (${method})`,
                `Payer: ${payerName}`,
                `O.R. Date: ${orDate}`,
                notes ? `Notes: ${notes}` : ''
            ].filter(Boolean).join(' | ');

            await apiRequest('../../api/payments.php', {
                method: 'POST',
                body: JSON.stringify({
                    permit_id: parseInt(permitId, 10),
                    amount: amountPaid,
                    method: 'cash',
                    reference_number: orNum,
                    notes: verificationNote
                })
            });

            if (permitsCache[permitId]) {
                permitsCache[permitId].paid = 1;
                permitsCache[permitId].payment_method = method;
                permitsCache[permitId].payment_reference = orNum;
                permitsCache[permitId].reference_number = orNum;
            }

            ModalSystem.close('recordTreasuryORModal');
            ModalSystem.toast.success('Official Receipt (' + orNum + ') recorded and verified!');
            window._lastLocalPermitAction = Date.now();
            loadStats();
            loadPermits(currentPage);

            if (typeof window.broadcastSanitationChange === 'function') {
                window.broadcastSanitationChange('permits', { action: 'paid', id: permitId });
            }
        } catch (err) {
            ModalSystem.toast.error('Failed to record Official Receipt: ' + err.message);
        }
    };

    if (typeof ModalSystem !== 'undefined' && typeof ModalSystem.confirm === 'function') {
        ModalSystem.confirm(confirmSummary, executeSave, { title: 'Confirm Treasury O.R. Verification' });
    } else if (window.confirm(confirmSummary)) {
        await executeSave();
    }
}

function printOrderOfPayment(permitId) {
    const p = permitsCache[permitId];
    if (!p) return;

    const feeStr = '₱' + Number(p.fee || 0).toLocaleString('en-US', { minimumFractionDigits: 2 });
    const nowStr = new Date().toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'short' });
    const opNum = `OP-${new Date().getFullYear()}-${String(p.id).padStart(5, '0')}`;

    const printWindow = window.open('', '_blank', 'width=520,height=680');
    if (!printWindow) {
        window.print();
        return;
    }

    const htmlContent = `<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Order of Payment - ${escapeHtml(opNum)}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; max-width: 460px; margin: 20px auto; padding: 24px; border: 1px solid #cbd5e1; border-radius: 14px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px dashed #cbd5e1; padding-bottom: 14px; margin-bottom: 14px; }
        .line { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f1f5f9; font-size: 12px; }
        .total { padding: 12px 16px; background: #0f172a; color: #fff; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; margin-top: 14px; font-weight: 800; }
        .footer { margin-top: 20px; padding-top: 14px; text-align: center; border-top: 2px dashed #cbd5e1; font-size: 11px; color: #475569; }
    </style>
</head>
<body>
    <div class="header">
        <p style="font-size:10px; text-transform:uppercase; letter-spacing:2px; color:#64748b; margin:0;">Republic of the Philippines • City of Caloocan</p>
        <h3 style="margin:4px 0 2px; font-size:15px;">CITY HEALTH & SANITATION DEPARTMENT</h3>
        <p style="margin:0; font-size:12px; font-weight:700; color:#0f766e;">ORDER OF PAYMENT (RA 7160 / PD 856)</p>
    </div>
    <div class="line"><span>Order of Payment No.:</span><strong>${escapeHtml(opNum)}</strong></div>
    <div class="line"><span>Date Issued:</span><span>${escapeHtml(nowStr)}</span></div>
    <div class="line"><span>Permit Application ID:</span><strong>${escapeHtml(p.permit_id || 'SAN')}</strong></div>
    <div class="line"><span>Payor / Establishment:</span><strong>${escapeHtml(p.applicant || 'N/A')}</strong></div>
    <div class="line"><span>Business Category:</span><span>${escapeHtml(p.business_type || 'N/A')}</span></div>
    <div class="line"><span>Regulatory Fee Assessment:</span><strong>${escapeHtml(feeStr)}</strong></div>
    <div class="total"><span>AMOUNT TO PAY AT TREASURY</span><span>${escapeHtml(feeStr)}</span></div>
    <div class="footer">
        <p style="margin:0 0 6px; font-weight:700; color:#0f172a;">Payable Exclusively At:</p>
        <p style="margin:0; font-weight:800; color:#0f766e;">City Treasurer's Office — Authorized Collecting Officer</p>
        <p style="margin:6px 0 0; font-size:10px; color:#64748b;">Present the Official Receipt (O.R.) back to the Sanitation Division prior to permit release.</p>
    </div>
    <script>window.onload = function() { window.print(); };<\/script>
</body>
</html>`;

    printWindow.document.open();
    printWindow.document.write(htmlContent);
    printWindow.document.close();
}

// ============================================================
// ASSIGN TO INSPECTOR
// ============================================================
let assignPermitId = null;

function extractCleanInspectorNotes(notesStr) {
    if (!notesStr) return '';
    if (notesStr.includes('[DOCUMENT REQUIREMENTS RECORD]')) {
        const parts = notesStr.split('[DOCUMENT REQUIREMENTS RECORD]');
        let afterPart = parts[1] || '';
        const cleanLines = afterPart.split('\n').filter(l => {
            const trimmed = l.trim();
            return trimmed.length > 0 && !trimmed.startsWith('•') && !trimmed.startsWith('[SUBMITTED]') && !trimmed.startsWith('[PENDING]');
        });
        return cleanLines.join('\n').trim();
    }
    return notesStr.trim();
}

let cachedInspectorsList = null;
let isFetchingInspectors = false;

async function fetchInspectorsList() {
    if (cachedInspectorsList && cachedInspectorsList.length > 0) return cachedInspectorsList;

    try {
        const stored = sessionStorage.getItem('sanitation_inspectors_list');
        if (stored) {
            const parsed = JSON.parse(stored);
            if (Array.isArray(parsed) && parsed.length > 0) {
                cachedInspectorsList = parsed;
                return cachedInspectorsList;
            }
        }
    } catch (e) {}

    if (isFetchingInspectors) return [];
    isFetchingInspectors = true;
    try {
        const result = await apiRequest('../../api/employees.php');
        const employees = result.data || [];
        const inspectors = employees.filter(emp => {
            const roleDesc = (emp.role_description || '').trim().toLowerCase();
            const isActive = !emp.status || emp.status.toLowerCase() === 'active';
            return roleDesc.includes('inspector') && isActive;
        });
        cachedInspectorsList = inspectors.length > 0 ? inspectors : employees.filter(emp => {
            const roleDesc = (emp.role_description || '').trim().toLowerCase();
            return roleDesc.includes('inspector');
        });
        try {
            sessionStorage.setItem('sanitation_inspectors_list', JSON.stringify(cachedInspectorsList));
        } catch (e) {}
    } catch (err) {
        console.warn('Failed to fetch inspectors, using fallback:', err);
        cachedInspectorsList = [{ id: 10, full_name: 'Liza Cruz', role_description: 'Inspector' }];
    } finally {
        isFetchingInspectors = false;
    }
    return cachedInspectorsList;
}

function renderInspectorDropdown(selectedId) {
    const select = document.getElementById('assign_inspector_id');
    if (!select) return;

    if (!cachedInspectorsList) {
        select.innerHTML = '<option value="">Loading inspectors...</option>';
        return;
    }

    if (cachedInspectorsList.length === 0) {
        select.innerHTML = '<option value="">No inspectors found</option>';
        return;
    }

    let html = '<option value="">Select Inspector</option>';
    cachedInspectorsList.forEach(emp => {
        const name = emp.full_name || emp.name || 'Employee #' + emp.id;
        const roleDesc = emp.role_description ? ` (${emp.role_description})` : ' (Inspector)';
        const isSelected = emp.id == selectedId ? 'selected' : '';
        html += `<option value="${emp.id}" ${isSelected}>${escapeHtml(name)}${escapeHtml(roleDesc)}</option>`;
    });
    select.innerHTML = html;
}

async function openAssignInspectorModal(id) {
    assignPermitId = id;
    
    // 1. Fast retrieval from memory cache if available, else fetch
    let p = permitsCache[id];
    if (!p) {
        try {
            const result = await apiRequest(API_BASE + '?id=' + id);
            p = result.data;
            permitsCache[p.id] = p;
        } catch (err) {
            ModalSystem.toast.error('Failed to load permit details: ' + err.message);
            return;
        }
    }

    // 2. Verify all mandatory PD 856 requirements are submitted before assigning inspector
    if (p.notes && p.notes.includes('[PENDING]')) {
        ModalSystem.toast.error('Cannot assign inspector yet: All mandatory PD 856 documentary requirements must be submitted and verified first.');
        return;
    }

    // 3. Immediately populate permit fields
    document.getElementById('assign_permit_id').value = p.id;
    document.getElementById('assignApplicant').textContent = p.applicant || 'N/A';
    document.getElementById('assignPermitCode').textContent = p.permit_id || 'N/A';
    document.getElementById('assignBusinessType').textContent = p.business_type || 'General';
    document.getElementById('assignAddress').innerHTML = p.address ? '<i class="fa-solid fa-location-dot mr-1" aria-hidden="true"></i>' + escapeHtml(p.address) : '';
    document.getElementById('assign_notes').value = extractCleanInspectorNotes(p.notes);

    // Modal title and button based on status
    const isReassign = p.status === 'under_review';
    document.getElementById('assignModalTitle').textContent = isReassign ? 'Reassign Inspector' : 'Assign to Inspector';
    const submitBtn = document.getElementById('btnSubmitAssign');
    if (submitBtn) {
        submitBtn.innerHTML = isReassign
            ? '<i class="fa-solid fa-calendar-check text-xs"></i> <span>Update Assignment</span>'
            : '<i class="fa-solid fa-calendar-check text-xs"></i> <span>Assign & Schedule</span>';
    }

    // Set default inspection date (today, or tomorrow if after 5 PM)
    const dateInput = document.getElementById('assign_inspection_date');
    const now = new Date();
    const minDate = now.toISOString().split('T')[0];
    dateInput.min = minDate;
    
    if (p.inspection_date) {
        dateInput.value = p.inspection_date;
    } else {
        const defaultDate = new Date();
        if (now.getHours() >= 17) {
            defaultDate.setDate(defaultDate.getDate() + 1);
        }
        dateInput.value = defaultDate.toISOString().split('T')[0];
    }

    // 4. Render inspector dropdown from cache immediately (0ms)
    renderInspectorDropdown(p.inspector_id);

    // 5. Open modal INSTANTLY
    ModalSystem.open('assignInspectorModal');

    // 6. If inspectors not cached yet, fetch asynchronously in background and populate
    if (!cachedInspectorsList) {
        fetchInspectorsList().then(() => {
            renderInspectorDropdown(p.inspector_id);
        });
    }
}

document.getElementById('assignInspectorForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const id = document.getElementById('assign_permit_id').value || assignPermitId;
    if (!id) return;

    const inspectorId = document.getElementById('assign_inspector_id').value;
    const scheduledDate = document.getElementById('assign_inspection_date').value;
    const scheduledTime = document.getElementById('assign_inspection_time').value;
    const notes = document.getElementById('assign_notes').value.trim();

    if (!inspectorId) {
        ModalSystem.toast.error('Please select an inspector.');
        return;
    }

    if (!scheduledDate) {
        ModalSystem.toast.error('Please choose a scheduled inspection date.');
        return;
    }

    const submitBtn = document.getElementById('btnSubmitAssign');
    const origHtml = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Saving...';
    }

    try {
        const result = await apiRequest(API_BASE + '?id=' + id + '&action=assign-inspector', {
            method: 'POST',
            body: JSON.stringify({
                inspector_id: inspectorId,
                scheduled_date: scheduledDate,
                scheduled_time: scheduledTime,
                notes: notes
            })
        });

        ModalSystem.close('assignInspectorModal');
        ModalSystem.toast.success(result.message || 'Inspector assigned and scheduled in Inspections module!');
        window._lastLocalPermitAction = Date.now();
        loadPermits(currentPage);
        loadStats();
    } catch (err) {
        ModalSystem.toast.error('Failed to assign inspector: ' + err.message);
    } finally {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origHtml;
        }
    }
});

// Backward-compatibility alias
window.reviewPermit = openAssignInspectorModal;

// ============================================================
// SAVE PERMIT (New Application)
// ============================================================
document.getElementById('newPermitForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const data = {
        applicant: document.getElementById('permit_applicant').value.trim(),
        owner_name: document.getElementById('permit_owner').value.trim(),
        business_type: document.getElementById('permit_type').value,
        address: document.getElementById('permit_address').value.trim(),
        contact: document.getElementById('permit_contact').value.trim(),
        email: document.getElementById('permit_email').value.trim(),
        fee: parseFloat(document.getElementById('permit_fee').value) || 0,
        notes: document.getElementById('permit_notes').value.trim() || null
    };

    const docRefInputs = document.querySelectorAll('.req-doc-ref-input');
    const docRecords = [];
    docRefInputs.forEach((input, idx) => {
        const title = input.getAttribute('data-req-title') || '';
        const val = input.value.trim();
        const stateSelect = document.getElementById(`req_doc_state_${idx}`);
        const docState = stateSelect ? stateSelect.value : 'Missing';
        const stateToken = docState.toUpperCase().replace(/\s+/g, '_');
        const typeSelect = document.getElementById(`req_doc_type_${idx}`);
        const submissionType = typeSelect ? typeSelect.value : 'Not Provided Yet';
        const fileInput = document.getElementById(`req_doc_file_${idx}`);
        const uploadedFile = fileInput && fileInput.files && fileInput.files.length ? fileInput.files[0].name : null;

        if (title) {
            docRecords.push({
                title: title,
                state_token: stateToken,
                ref_id: val || (uploadedFile ? 'DIGITAL: ' + uploadedFile : 'NONE'),
                submission_type: uploadedFile ? `Digital Upload (${uploadedFile})` : submissionType
            });
        }
    });

    let finalNotes = data.notes || '';
    if (docRecords.length > 0) {
        const reqSummary = '[DOCUMENT REQUIREMENTS RECORD]\n' + docRecords.map(r => `• [${r.state_token}] ${r.title}: Ref# ${r.ref_id} (${r.submission_type})`).join('\n');
        finalNotes = finalNotes ? `${reqSummary}\n\n${finalNotes}` : reqSummary;
    }
    data.notes = finalNotes;

    if (!data.applicant || !data.owner_name || !data.business_type || !data.address || !data.contact || data.fee <= 0) {
        ModalSystem.toast.error('Please fill in all required fields');
        return;
    }
    if (!/^(09\d{9}|639\d{9})$/.test(data.contact)) {
        ModalSystem.toast.error('Contact number must be a valid Philippine mobile number (e.g. 09171234567 or 639171234567)');
        return;
    }

    try {
        const result = await apiRequest(API_BASE, {
            method: 'POST',
            body: JSON.stringify(data)
        });

        ModalSystem.close('newPermitModal');
        document.getElementById('newPermitForm').reset();
        const newBreakdown = document.getElementById('permit_fee_breakdown');
        if (newBreakdown) newBreakdown.classList.add('hidden');
        ModalSystem.toast.success(result.message || 'Permit application submitted successfully!');
        window._lastLocalPermitAction = Date.now();
        loadPermits(1);
        loadStats();
        if (typeof window.broadcastSanitationChange === 'function') {
            window.broadcastSanitationChange('permits', { action: 'created', id: result.data?.id });
        }
    } catch (err) {
        ModalSystem.toast.error('Failed to submit application: ' + err.message);
    }
});

// ============================================================
// EDIT PERMIT
// ============================================================
async function editPermit(id) {
    try {
        const result = await apiRequest(API_BASE + '?id=' + id);
        const p = result.data;
        permitsCache[p.id] = p;

        document.getElementById('edit_permit_id').value = p.id;
        document.getElementById('edit_applicant').value = p.applicant;
        document.getElementById('edit_owner').value = p.owner_name;
        document.getElementById('edit_type').value = normalizeBusinessCategory(p.business_type);
        document.getElementById('edit_address').value = p.address;
        document.getElementById('edit_contact').value = p.contact;
        document.getElementById('edit_email').value = p.email || '';
        document.getElementById('edit_notes').value = p.notes || '';

        // Calculate and reflect fee based on fee structure
        updateFeeFromStructure('edit_type', 'edit_fee', 'edit_fee_breakdown', 'edit_fee_category', 'edit_fee_math');
        if (!document.getElementById('edit_fee').value && p.fee) {
            document.getElementById('edit_fee').value = p.fee;
        }

        ModalSystem.open('editPermitModal');
    } catch (err) {
        ModalSystem.toast.error('Failed to load permit: ' + err.message);
    }
}

document.getElementById('editPermitForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const id = document.getElementById('edit_permit_id').value;
    const data = {
        applicant: document.getElementById('edit_applicant').value.trim(),
        owner_name: document.getElementById('edit_owner').value.trim(),
        business_type: document.getElementById('edit_type').value,
        address: document.getElementById('edit_address').value.trim(),
        contact: document.getElementById('edit_contact').value.trim(),
        email: document.getElementById('edit_email').value.trim(),
        fee: parseFloat(document.getElementById('edit_fee').value) || 0,
        notes: document.getElementById('edit_notes').value.trim() || null
    };

    if (!data.applicant || !data.owner_name || !data.business_type || !data.address || !data.contact || data.fee <= 0) {
        ModalSystem.toast.error('Please fill in all required fields');
        return;
    }
    if (!/^(09\d{9}|639\d{9})$/.test(data.contact)) {
        ModalSystem.toast.error('Contact number must be a valid Philippine mobile number (e.g. 09171234567 or 639171234567)');
        return;
    }

    try {
        const result = await apiRequest(API_BASE + '?id=' + id + '&action=update', {
            method: 'POST',
            body: JSON.stringify(data)
        });

        ModalSystem.close('editPermitModal');
        ModalSystem.toast.success(result.message || 'Permit updated successfully!');
        window._lastLocalPermitAction = Date.now();
        loadPermits(currentPage);
        loadStats();
        if (typeof window.broadcastSanitationChange === 'function') {
            window.broadcastSanitationChange('permits', { action: 'updated', id: id });
        }
    } catch (err) {
        ModalSystem.toast.error('Failed to update permit: ' + err.message);
    }
});

// ============================================================
// CANCEL PERMIT
// ============================================================
function cancelPermit(id) {
    ModalSystem.confirm(
        'Are you sure you want to cancel this permit application? This action cannot be undone.',
        async function() {
            try {
                const result = await apiRequest(API_BASE + '?id=' + id + '&action=cancel', {
                    method: 'POST'
                });

                ModalSystem.toast.success(result.message || 'Permit application cancelled successfully');
                window._lastLocalPermitAction = Date.now();
                loadPermits(currentPage);
                loadStats();
                if (typeof window.broadcastSanitationChange === 'function') {
                    window.broadcastSanitationChange('permits', { action: 'cancelled', id: id });
                }
            } catch (err) {
                ModalSystem.toast.error('Failed to cancel permit: ' + err.message);
            }
        },
        {
            title: 'Cancel Permit Application',
            confirmText: 'Yes, Cancel Permit',
            type: 'danger'
        }
    );
}

// Backward-compatibility alias
window.deletePermit = cancelPermit;

// ============================================================
// RE-APPLY REJECTED PERMIT
// ============================================================
async function reapplyPermit(id) {
    try {
        const result = await apiRequest(API_BASE + '?id=' + id);
        const p = result.data;

        document.getElementById('newPermitForm').reset();
        document.getElementById('permit_applicant').value = p.applicant || '';
        document.getElementById('permit_owner').value = p.owner_name || '';
        document.getElementById('permit_type').value = normalizeBusinessCategory(p.business_type);
        document.getElementById('permit_address').value = p.address || '';
        document.getElementById('permit_contact').value = p.contact || '';
        document.getElementById('permit_email').value = p.email || '';
        document.getElementById('permit_notes').value = p.rejection_reason
            ? 'Re-application after rejection. Previous reason: ' + p.rejection_reason
            : 'Re-application after rejection.';

        updateFeeFromStructure('permit_type', 'permit_fee', 'permit_fee_breakdown', 'permit_fee_category', 'permit_fee_math');
        if (!document.getElementById('permit_fee').value && p.fee) {
            document.getElementById('permit_fee').value = p.fee;
        }

        ModalSystem.open('newPermitModal');
    } catch (err) {
        ModalSystem.toast.error('Failed to prepare re-application: ' + err.message);
    }
}

// ============================================================
// REALTIME SYNCHRONIZATION (SUPABASE CDC & BROADCAST HUB)
// ============================================================
function isPermitAppModalOpen() {
    return ['newPermitModal', 'editPermitModal', 'viewPermitModal', 'assignInspectorModal'].some(id => {
        const el = document.getElementById(id);
        return el && !el.classList.contains('hidden');
    });
}

function setupRealtimePermitAppSync() {
    // Debounced and deduplicated refresh to prevent storm of parallel requests
    const debouncedRefresh = debounce(() => {
        // If this tab performed an action within the last 1500ms, skip duplicate broadcast reaction
        if (window._lastLocalPermitAction && (Date.now() - window._lastLocalPermitAction < 1500)) {
            return;
        }
        loadStats();
        if (!isPermitAppModalOpen()) {
            loadPermits(currentPage);
        }
    }, 350);

    const onRealtimeUpdate = (e) => {
        debouncedRefresh();
    };

    window.addEventListener('sanitationPermitsUpdated', onRealtimeUpdate);
    window.addEventListener('realtimeUpdate', (e) => {
        if (!e.detail || !e.detail.module || e.detail.module === 'permits' || e.detail.module === 'inspections') {
            onRealtimeUpdate(e);
        }
    });

    document.addEventListener('visibilitychange', () => {
        // Only refresh if tab is visible, modal is closed, and cached data is older than 45 seconds
        if (!document.hidden && !isPermitAppModalOpen()) {
            const lastFetch = window._lastPermitFetchTime || 0;
            if (Date.now() - lastFetch > 45000) {
                loadStats();
                loadPermits(currentPage);
            }
        }
    });

    // 60s background heartbeat sync (throttled to avoid unnecessary CPU/network wakeups)
    setInterval(() => {
        if (!document.hidden && !isPermitAppModalOpen()) {
            const lastFetch = window._lastPermitFetchTime || 0;
            if (Date.now() - lastFetch > 45000) {
                loadStats();
                loadPermits(currentPage);
            }
        }
    }, 60000);
}

// ============================================================
// INITIALIZATION
// ============================================================
document.addEventListener('DOMContentLoaded', function() {
    loadStats();
    loadPermits(1);
    setupRealtimePermitAppSync();

    // Defer non-critical inspector prefetching until after table renders
    if ('requestIdleCallback' in window) {
        requestIdleCallback(() => {
            fetchInspectorsList();
        });
    } else {
        setTimeout(fetchInspectorsList, 1200);
    }
});
</script>

<?php include_once '../../includes/footer.php'; ?>
