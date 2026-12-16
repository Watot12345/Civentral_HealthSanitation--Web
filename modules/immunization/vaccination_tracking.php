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
requireDepartmentAccess('immunization & nutrition');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Models/TriageQueue.php';
require_once __DIR__ . '/../../app/Models/Patient.php';
require_once __DIR__ . '/../../app/Models/Triage.php';

$db = Database::getInstance();

// Fetch Active Patients Waiting for Immunization Visits
$triageQueueModel = new TriageQueue();
$patientModel = new Patient();
$triageModel = new Triage();

$immunizationVisitsRaw = [];
try {
    // 1. Triage Check-in queue (matches 'immuniz', 'vaccin', 'vax')
    $immunizationVisitsRaw = $triageQueueModel->getVisitsByReason('Immunization', false);
} catch (\Throwable $e) {
    error_log('Error fetching immunization visits from queue: ' . $e->getMessage());
}

// 2. Clinical Assessment Intake (patients who completed triage assessment and are sent to Immunization Lead or reason is vaccine/immunization)
$triageAssessedRaw = [];
try {
    $allAssessments = $triageModel->all(['order' => 'created_at.desc']);
    foreach ($allAssessments as $ass) {
        $st = strtolower($ass['status'] ?? 'pending');
        if (!in_array($st, ['sent_to_doctor', 'triaged', 'in_triage', 'waiting', 'pending'], true)) {
            continue;
        }

        $docAssigned = strtolower($ass['doctor_assigned'] ?? '');
        $sym = strtolower($ass['symptoms'] ?? '');
        $notes = strtolower($ass['notes'] ?? '');

        $isImmAssigned = str_contains($docAssigned, 'immuniz') || str_contains($docAssigned, 'grace mendoza');
        $isImmReason = str_contains($sym, 'vaccin') || str_contains($sym, 'immuniz') || str_contains($sym, 'vax')
                    || str_contains($notes, 'vaccin') || str_contains($notes, 'immuniz');

        if ($isImmAssigned || $isImmReason) {
            $triageAssessedRaw[] = $ass;
        }
    }
} catch (\Throwable $e) {
    error_log('Error fetching triaged immunization assessments: ' . $e->getMessage());
}

$immunizationVisits = [];
$seenPatientIds = [];

// Priority 1: Add patients who completed clinical intake and are sent to the Immunization Station / Coordinator
foreach ($triageAssessedRaw as $ass) {
    $pId = (int)($ass['patient_id'] ?? 0);
    if ($pId <= 0 || isset($seenPatientIds[$pId])) continue;
    $seenPatientIds[$pId] = true;

    $p = null;
    try { $p = $patientModel->find($pId); } catch (\Throwable $e) {}

    $name = 'Patient #' . $pId;
    $pCode = 'P-' . $pId;
    if ($p) {
        $firstName = $p['first_name'] ?? '';
        $lastName = $p['last_name'] ?? '';
        $name = trim($firstName . ' ' . $lastName) ?: ($p['name'] ?? $name);
        $pCode = $p['patient_id'] ?? $pCode;
    }

    $parts = explode(' ', $name);
    $initials = '';
    foreach ($parts as $part) {
        if (!empty($part)) $initials .= strtoupper($part[0]);
    }

    $checkInTime = isset($ass['created_at']) ? date('h:i A', strtotime($ass['created_at'])) : date('h:i A');

    $immunizationVisits[] = [
        'id'            => 'ass_' . ($ass['id'] ?? $pId),
        'patient_id'    => $pId,
        'patient_name'  => $name,
        'patient_code'  => $pCode,
        'avatar'        => substr($initials, 0, 2) ?: 'P',
        'check_in_time' => $checkInTime,
        'reason'        => !empty($ass['symptoms']) ? $ass['symptoms'] : 'Vaccination Intake',
        'status'        => $ass['status'] ?? 'sent_to_doctor',
        'stage'         => 'Assessed & Ready',
        'weight'        => $ass['weight'] ?? null,
        'temperature'   => $ass['temperature'] ?? null,
        'notes'         => $ass['notes'] ?? ''
    ];
}

// Priority 2: Add patients waiting in the check-in queue who have not yet had triage assessment
foreach ($immunizationVisitsRaw as $v) {
    $pId = (int)($v['patient_id'] ?? 0);
    if ($pId <= 0 || isset($seenPatientIds[$pId])) continue;
    $seenPatientIds[$pId] = true;

    $p = null;
    try { $p = $patientModel->find($pId); } catch (\Throwable $e) {}

    $name = 'Patient #' . $pId;
    $pCode = 'P-' . $pId;
    if ($p) {
        $firstName = $p['first_name'] ?? '';
        $lastName = $p['last_name'] ?? '';
        $name = trim($firstName . ' ' . $lastName) ?: ($p['name'] ?? $name);
        $pCode = $p['patient_id'] ?? $pCode;
    }

    $parts = explode(' ', $name);
    $initials = '';
    foreach ($parts as $part) {
        if (!empty($part)) $initials .= strtoupper($part[0]);
    }

    $immunizationVisits[] = [
        'id'            => $v['id'],
        'patient_id'    => $pId,
        'patient_name'  => $name,
        'patient_code'  => $pCode,
        'avatar'        => substr($initials, 0, 2) ?: 'P',
        'check_in_time' => isset($v['check_in_time']) ? date('h:i A', strtotime($v['check_in_time'])) : (isset($v['created_at']) ? date('h:i A', strtotime($v['created_at'])) : date('h:i A')),
        'reason'        => $v['reason_for_visit'] ?? 'Immunization',
        'status'        => $v['status'] ?? 'waiting',
        'stage'         => 'Check-in Queue',
        'weight'        => null,
        'temperature'   => null,
        'notes'         => ''
    ];
}

// Fetch Doctor Consultation Referrals from Health Center Services
$doctorReferrals = [];
try {
    $doctorReferrals = $db->select('immunization_referrals', ['status' => 'pending'], ['order' => 'created_at.desc', 'limit' => 10]);
} catch (\Throwable $e) {
    error_log('Error fetching doctor referrals: ' . $e->getMessage());
}

// Fetch Adult & Senior Patients from Health Center Services
$adultSeniorPatients = [];
try {
    $rawPatients = $db->select('patients', [], ['limit' => 150, 'order' => 'first_name.asc']);
    foreach ($rawPatients as $rp) {
        $age = !empty($rp['date_of_birth']) ? (int)date_diff(date_create($rp['date_of_birth']), date_create('today'))->y : 30;
        $ptType = ($age >= 60) ? 'Senior' : 'Adult';
        $adultSeniorPatients[] = [
            'id' => (int)$rp['id'],
            'name' => trim(($rp['first_name'] ?? '') . ' ' . ($rp['last_name'] ?? '')),
            'code' => $rp['patient_id'] ?? ('P-' . $rp['id']),
            'type' => $ptType,
            'age' => $age . ' yrs'
        ];
    }
} catch (\Throwable $e) {
    error_log('Error fetching adult/senior patients: ' . $e->getMessage());
}

// Adult & Senior Vaccines List
$adultVaccines = [
    'Influenza (Flu Shot)',
    'Pneumococcal Conjugate (PCV13 / PPSV23 - Senior)',
    'Tetanus Toxoid / Tdap',
    'Hepatitis B (Adult)',
    'Human Papillomavirus (HPV)',
    'Rabies Post-Exposure (PEP)'
];

// ============================================================
// DOH NATIONAL IMMUNIZATION PROGRAM SCHEDULE
// due_age_days = number of days after birth this dose is due.
// (This was referenced throughout the original file but never
// defined anywhere, so filter dropdowns / the schedule table /
// the "Select Vaccine" dropdown were silently broken before.)
// ============================================================
$vaccineSchedule = [
    ['vaccine' => 'BCG', 'dose' => 1, 'due_age_days' => 0, 'due_age' => 'At birth', 'description' => 'Protects against tuberculosis (TB)'],
    ['vaccine' => 'Hepatitis B', 'dose' => 1, 'due_age_days' => 0, 'due_age' => 'At birth (within 24 hrs)', 'description' => 'Protects against Hepatitis B infection'],
    ['vaccine' => 'Pentavalent (DPT-HepB-Hib)', 'dose' => 1, 'due_age_days' => 42, 'due_age' => '6 weeks', 'description' => 'Protects against Diphtheria, Pertussis, Tetanus, Hepatitis B, and Hib'],
    ['vaccine' => 'Pentavalent (DPT-HepB-Hib)', 'dose' => 2, 'due_age_days' => 70, 'due_age' => '10 weeks', 'description' => 'Second dose of the combined 5-in-1 vaccine'],
    ['vaccine' => 'Pentavalent (DPT-HepB-Hib)', 'dose' => 3, 'due_age_days' => 98, 'due_age' => '14 weeks', 'description' => 'Third dose of the combined 5-in-1 vaccine'],
    ['vaccine' => 'Oral Polio Vaccine (OPV)', 'dose' => 1, 'due_age_days' => 42, 'due_age' => '6 weeks', 'description' => 'Protects against poliomyelitis'],
    ['vaccine' => 'Oral Polio Vaccine (OPV)', 'dose' => 2, 'due_age_days' => 70, 'due_age' => '10 weeks', 'description' => 'Second dose of oral polio vaccine'],
    ['vaccine' => 'Oral Polio Vaccine (OPV)', 'dose' => 3, 'due_age_days' => 98, 'due_age' => '14 weeks', 'description' => 'Third dose of oral polio vaccine'],
    ['vaccine' => 'Inactivated Polio Vaccine (IPV)', 'dose' => 1, 'due_age_days' => 98, 'due_age' => '14 weeks', 'description' => 'Injectable polio vaccine, boosts immunity'],
    ['vaccine' => 'Pneumococcal Conjugate Vaccine (PCV)', 'dose' => 1, 'due_age_days' => 42, 'due_age' => '6 weeks', 'description' => 'Protects against pneumococcal disease'],
    ['vaccine' => 'Pneumococcal Conjugate Vaccine (PCV)', 'dose' => 2, 'due_age_days' => 70, 'due_age' => '10 weeks', 'description' => 'Second dose of PCV'],
    ['vaccine' => 'Pneumococcal Conjugate Vaccine (PCV)', 'dose' => 3, 'due_age_days' => 98, 'due_age' => '14 weeks', 'description' => 'Third dose of PCV'],
    ['vaccine' => 'Measles-Rubella (MR)', 'dose' => 1, 'due_age_days' => 270, 'due_age' => '9 months', 'description' => 'First dose protecting against measles and rubella'],
    ['vaccine' => 'Measles-Mumps-Rubella (MMR)', 'dose' => 2, 'due_age_days' => 365, 'due_age' => '12 months', 'description' => 'Second dose for full immunity'],
];

// ============================================================
// FETCH STAFF WHO CAN ADMINISTER VACCINES
// Includes: Immunization, Nutrition, Health Center departments
// ============================================================
$immunizationStaff = [];
try {
    $db = Database::getInstance();
    $allEmployees = $db->select('employees', ['status' => 'Active'], ['limit' => 200, 'order' => 'department.asc,full_name.asc']);
    $staffDepts = ['immunization', 'nutrition', 'health center', 'health center services'];
    foreach ($allEmployees as $emp) {
        $dept = strtolower($emp['department'] ?? '');
        if (in_array($dept, $staffDepts)) {
            $immunizationStaff[] = [
                'name' => $emp['full_name'] ?? 'Unknown',
                'role' => $emp['role'] ?? '',
                'department' => $emp['department'] ?? ''
            ];
        }
    }
} catch (\Throwable $e) {
    error_log('Error fetching immunization staff: ' . $e->getMessage());
}

// Fetch Active Vaccine Inventory Batches ($activeBatches filtered where quantity > 0 and expiry_date >= today)
$inventoryItems = [];
$inventoryBatches = [];
$activeBatches = [];
$todayYmd = date('Y-m-d');
try {
    $dbInventory = $db->select('vaccine_inventory', [], ['order' => 'vaccine_name.asc']);
    if (!empty($dbInventory) && is_array($dbInventory)) {
        $inventoryItems = $dbInventory;
        foreach ($inventoryItems as $inv) {
            $qty = (int)($inv['quantity'] ?? 0);
            $batch = trim($inv['batch_number'] ?? '');
            $expDate = trim($inv['expiry_date'] ?? '');
            $isExpired = (!empty($expDate) && $expDate < $todayYmd);
            if (!empty($batch)) {
                $batchRow = [
                    'id'           => (int)$inv['id'],
                    'vaccine_name' => $inv['vaccine_name'] ?? '',
                    'batch_number' => $batch,
                    'quantity'     => $qty,
                    'expiry_date'  => $expDate,
                    'is_expired'   => $isExpired
                ];
                $inventoryBatches[] = $batchRow;
                if ($qty > 0 && ($expDate === '' || $expDate >= $todayYmd)) {
                    $activeBatches[] = $batchRow;
                }
            }
        }
    }
} catch (\Throwable $e) {
    error_log('Error fetching vaccine inventory batches: ' . $e->getMessage());
}

// Server-side batch expiry & stock validation if posted via save_record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'save_record')) {
    $postedBatch = trim($_POST['batch_number'] ?? '');
    $matchedBatch = null;
    foreach ($inventoryBatches as $ib) {
        if (strcasecmp($ib['batch_number'], $postedBatch) === 0) {
            $matchedBatch = $ib;
            break;
        }
    }
    if ($matchedBatch && !empty($matchedBatch['expiry_date']) && $matchedBatch['expiry_date'] < $todayYmd) {
        header('Content-Type: application/json');
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Cannot administer vaccine from an expired batch (' . $postedBatch . ').']);
        exit;
    }
    if ($matchedBatch && (int)$matchedBatch['quantity'] <= 0) {
        header('Content-Type: application/json');
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Selected vaccine batch (' . $postedBatch . ') has zero stock available.']);
        exit;
    }
}

// Base Children Data
$children = [];
$childrenRaw = []; // keyed by id => ['birth' => DateTime, 'name' => ..., 'child_code' => ...]

try {
    $dbChildren = $db->query('children', 'GET');
    if (!empty($dbChildren) && is_array($dbChildren)) {
        foreach ($dbChildren as $c) {
            $cId = (int)$c['id'];
            $birth = new DateTime($c['birth_date'] ?? 'now');
            $today = new DateTime();
            $diff = $today->diff($birth);
            $ageStr = $diff->y > 0 ? "{$diff->y} yrs {$diff->m} mos" : "{$diff->m} mos";
            $childCode = $c['child_id'] ?? ('CH-' . sprintf('%03d', $cId));
            $childName = trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));

            $children[] = [
                'id' => $cId,
                'child_id' => $childCode,
                'name' => $childName,
                'age' => $ageStr,
                'gender' => !empty($c['gender']) ? ucfirst(strtolower($c['gender'])) : 'Female',
                'mother' => $c['mother_name'] ?? 'N/A'
            ];

            $childrenRaw[$cId] = [
                'birth' => $birth,
                'name' => $childName,
                'child_code' => $childCode,
            ];
        }
    }
} catch (\Throwable $e) {
    error_log('Supabase children query exception: ' . $e->getMessage());
}

// ============================================================
// IMMUNIZATION RECORDS (actual administered doses from DB)
// Adjust the table/column names below if your `immunizations`
// table uses different naming.
// ============================================================
if (!function_exists('normalizeVaccineTrackingKey')) {
    function normalizeVaccineTrackingKey(string $vaccine): string {
        $v = strtolower(trim($vaccine));
        if (str_contains($v, 'penta') || str_contains($v, 'dpt') || str_contains($v, 'dtp')) {
            return 'pentavalent';
        }
        if (str_contains($v, 'bcg')) {
            return 'bcg';
        }
        if (str_contains($v, 'hepb') || str_contains($v, 'hepatitis b') || str_contains($v, 'hepatitis-b')) {
            return 'hepb';
        }
        if (str_contains($v, 'ipv') || str_contains($v, 'inactivated polio')) {
            return 'ipv';
        }
        if (str_contains($v, 'opv') || str_contains($v, 'oral polio') || (str_contains($v, 'polio') && !str_contains($v, 'inactivated'))) {
            return 'opv';
        }
        if (str_contains($v, 'pcv') || str_contains($v, 'pneumococcal')) {
            return 'pcv';
        }
        if (str_contains($v, 'mmr') || str_contains($v, 'rubella') || str_contains($v, 'measles') || str_contains($v, 'mr')) {
            return 'measles';
        }
        return preg_replace('/[^a-z0-9]/', '', $v);
    }
}

$administeredLookup = []; // "childId|vaccine|dose" => record (multi-indexed)

try {
    $dbImmunizations = $db->query('immunizations', 'GET');
    if (!empty($dbImmunizations) && is_array($dbImmunizations)) {
        foreach ($dbImmunizations as $rec) {
            $rawChildId = $rec['child_id'] ?? '';
            $childIdInt = (int)$rawChildId;
            $vaccine = $rec['vaccine'] ?? '';
            $dose = (int)($rec['dose'] ?? 1);
            $normVaccine = normalizeVaccineTrackingKey($vaccine);
            $rawLowerVaccine = strtolower(trim($vaccine));

            if ($childIdInt > 0) {
                $administeredLookup[$childIdInt . '|' . $normVaccine . '|' . $dose] = $rec;
                $administeredLookup[$childIdInt . '|' . $rawLowerVaccine . '|' . $dose] = $rec;
            }
            if (!empty($rawChildId)) {
                $rawCodeKey = strtolower(trim((string)$rawChildId));
                $administeredLookup[$rawCodeKey . '|' . $normVaccine . '|' . $dose] = $rec;
                $administeredLookup[$rawCodeKey . '|' . $rawLowerVaccine . '|' . $dose] = $rec;
            }
        }
    }
} catch (\Throwable $e) {
    error_log('Supabase immunizations query exception: ' . $e->getMessage());
}

// ============================================================
// COMPUTE PER-CHILD, PER-SCHEDULED-DOSE STATUS
//   completed  -> a matching administered record exists
//   missed     -> due date has passed, nothing administered
//   pending    -> due within the next 30 days, nothing administered yet
//   (not yet due doses are skipped from the table entirely)
// Also rolls up a per-child "on track" / "not on track" badge:
//   "on_track"     -> has NO missed (overdue) vaccinations
//   "not_on_track" -> has 1 or more overdue unadministered vaccinations
// ============================================================
$immunizations = [];
$missedVaccines = [];
$dueAlerts = [];
$childTrackStatus = []; // childId => 'on_track' | 'not_on_track'

$today = new DateTime();

foreach ($childrenRaw as $childId => $info) {
    $childCode = strtolower(trim((string)($info['child_code'] ?? '')));
    $childHasMissed = false;

    foreach ($vaccineSchedule as $schedule) {
        $vaccine = $schedule['vaccine'];
        $dose = (int)$schedule['dose'];
        $normVaccine = normalizeVaccineTrackingKey($vaccine);
        $rawLowerVaccine = strtolower(trim($vaccine));

        $matchedRec = $administeredLookup[$childId . '|' . $normVaccine . '|' . $dose]
            ?? $administeredLookup[$childId . '|' . $rawLowerVaccine . '|' . $dose]
            ?? ($childCode ? ($administeredLookup[$childCode . '|' . $normVaccine . '|' . $dose] ?? $administeredLookup[$childCode . '|' . $rawLowerVaccine . '|' . $dose] ?? null) : null);

        $dueDate = clone $info['birth'];
        $dueDate->modify('+' . $schedule['due_age_days'] . ' days');
        $daysLeft = ($dueDate->getTimestamp() - $today->getTimestamp()) / 86400;

        if ($matchedRec) {
            $entryId = 'rec_' . ($matchedRec['id'] ?? ($childId . '_' . $dose));

            $immunizations[] = [
                'id' => (string)$entryId,
                'child_id' => $info['child_code'],
                'child_db_id' => $childId,
                'child_name' => $info['name'],
                'vaccine' => !empty($matchedRec['vaccine']) ? $matchedRec['vaccine'] : $vaccine,
                'dose' => $dose,
                'date' => $matchedRec['date_administered'] ?? null,
                'next_due' => $matchedRec['next_due_date'] ?? null,
                'batch_number' => $matchedRec['batch_number'] ?? null,
                'administered_by' => $matchedRec['administered_by'] ?? null,
                'health_center' => $matchedRec['health_center'] ?? '—',
                'status' => 'completed',
            ];
            continue;
        }

        // Not administered yet:
        if ($daysLeft < 0) {
            // Truly overdue past scheduled due date -> Child missed this dose
            $childHasMissed = true;
            $entry = [
                'id' => 'sched_' . $childId . '_' . $dose,
                'child_id' => $info['child_code'],
                'child_db_id' => $childId,
                'child_name' => $info['name'],
                'vaccine' => $vaccine,
                'dose' => $dose,
                'date' => null,
                'next_due' => $dueDate->format('Y-m-d'),
                'batch_number' => null,
                'administered_by' => null,
                'health_center' => '—',
                'status' => 'missed',
            ];
            $immunizations[] = $entry;
            $missedVaccines[] = $entry;
        } elseif ($daysLeft <= 30) {
            // Due in upcoming 30 days -> Upcoming/Pending dose, patient is STILL on track!
            $entry = [
                'id' => 'sched_' . $childId . '_' . $dose,
                'child_id' => $info['child_code'],
                'child_db_id' => $childId,
                'child_name' => $info['name'],
                'vaccine' => $vaccine,
                'dose' => $dose,
                'date' => null,
                'next_due' => $dueDate->format('Y-m-d'),
                'batch_number' => null,
                'administered_by' => null,
                'health_center' => '—',
                'status' => 'pending',
            ];
            $immunizations[] = $entry;
            $dueAlerts[] = $entry;
        }
    }

    $childTrackStatus[$childId] = $childHasMissed ? 'not_on_track' : 'on_track';
}

// Stats
$totalImmunizations = count($immunizations);
$completedImmunizations = count(array_filter($immunizations, fn($i) => $i['status'] === 'completed'));
$missedImmunizations = count(array_filter($immunizations, fn($i) => $i['status'] === 'missed'));
$pendingImmunizations = count(array_filter($immunizations, fn($i) => $i['status'] === 'pending'));

$title = 'Vaccination Tracking';
?>

<!-- ============================================================ -->
<!-- 2. HTML + PHP EMBEDDED + Tailwind CSS                       -->
<!-- ============================================================ -->

<div class="flex-1 px-6 pt-[26px] pb-20 mb-10 flex flex-col min-h-0 overflow-hidden">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">Vaccination Tracking</h2>
            <p class="text-sm text-slate-500 mt-0.5">Track immunizations, schedules, and due dates</p>
        </div>
        <div class="flex gap-2 flex-wrap items-center">
            <button onclick="openModal('waitingQueueModal')"
                    class="px-3.5 py-2 bg-white border border-blue-200 text-blue-700 hover:bg-blue-50 rounded-lg transition-colors text-sm font-semibold flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-user-clock text-xs text-blue-600"></i> Waiting Queue
                <?php if (count($immunizationVisits) > 0): ?>
                    <span class="px-2 py-0.5 bg-blue-100 text-blue-800 rounded-full text-[10px] font-bold"><?php echo count($immunizationVisits); ?></span>
                <?php endif; ?>
            </button>
            <button onclick="openModal('vaccineScheduleModal')"
                    class="px-3.5 py-2 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-lg transition-colors text-sm font-semibold flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-book-medical text-xs text-brand-medium"></i> Schedule Guide
            </button>
            <button onclick="openModal('exportImmunizationModal')"
                    class="px-3.5 py-2 bg-white border border-emerald-300 text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors text-sm font-semibold flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-file-excel text-xs text-emerald-600"></i> Bulk Export
            </button>
            <button onclick="openModal('recordVaccinationModal')"
                    class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition-colors text-sm font-semibold flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-syringe text-xs"></i> Record Vaccination
            </button>
        </div>
    </div>

    <!-- Active Triage Queue Alert (if patients waiting) -->
    <?php if (!empty($immunizationVisits)): ?>
    <div class="bg-blue-50/80 border border-blue-200 rounded-xl p-3.5 mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-xs">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-xs shrink-0 font-bold">
                <i class="fa-solid fa-user-clock"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-blue-900">
                    <?php echo count($immunizationVisits); ?> patient(s) waiting for immunization
                </p>
                <p class="text-[11px] text-blue-700">
                    Latest check-in: <strong><?php echo htmlspecialchars($immunizationVisits[0]['patient_name']); ?></strong> (<?php echo htmlspecialchars($immunizationVisits[0]['patient_code']); ?>) at <?php echo htmlspecialchars($immunizationVisits[0]['check_in_time']); ?>
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button onclick="openModal('waitingQueueModal')" class="px-3 py-1.5 bg-white border border-blue-200 text-blue-700 hover:bg-blue-50 text-xs font-semibold rounded-lg transition">
                View Queue
            </button>
            <button onclick="startImmunizationAssessment(<?php echo (int)$immunizationVisits[0]['patient_id']; ?>, '<?php echo htmlspecialchars(addslashes($immunizationVisits[0]['patient_name']), ENT_QUOTES); ?>', '<?php echo htmlspecialchars(addslashes($immunizationVisits[0]['patient_code']), ENT_QUOTES); ?>', '<?php echo htmlspecialchars(addslashes((string)($immunizationVisits[0]['weight'] ?? '')), ENT_QUOTES); ?>', '<?php echo htmlspecialchars(addslashes((string)($immunizationVisits[0]['temperature'] ?? '')), ENT_QUOTES); ?>', '<?php echo htmlspecialchars(addslashes((string)($immunizationVisits[0]['notes'] ?? '')), ENT_QUOTES); ?>');" 
                    class="px-3 py-1.5 bg-brand-dark text-white hover:bg-brand-medium text-xs font-semibold rounded-lg transition flex items-center gap-1 shadow-xs">
                <i class="fa-solid fa-stethoscope text-xs"></i> Start Assessment
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Doctor Consultation Referrals Queue (Cross-Module Integration) -->
    <?php if (!empty($doctorReferrals)): ?>
    <div class="bg-indigo-50/90 border border-indigo-200 rounded-xl p-4 mb-6 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs font-bold shadow-xs">
                    <i class="fa-solid fa-stethoscope"></i>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-indigo-950 uppercase tracking-wide">Doctor Referrals from Consultations</h4>
                    <p class="text-[11px] text-indigo-700"><?php echo count($doctorReferrals); ?> pending immunization order(s) referred by physicians</p>
                </div>
            </div>
            <span class="px-2 py-0.5 bg-indigo-200 text-indigo-800 rounded-full text-[10px] font-bold">Health Center Services Bridge</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
            <?php foreach ($doctorReferrals as $ref): 
                $urgencyBadge = ($ref['urgency'] === 'urgent') ? 'bg-rose-100 text-rose-700 border-rose-200' : (($ref['urgency'] === 'priority') ? 'bg-amber-100 text-amber-700 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200');
                $ptBadge = ($ref['patient_type'] === 'senior') ? 'bg-purple-100 text-purple-700' : (($ref['patient_type'] === 'adult') ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700');
            ?>
            <div class="bg-white rounded-lg p-3 border border-indigo-100 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-1 mb-1.5">
                        <span class="text-xs font-bold text-slate-800 truncate"><?php echo htmlspecialchars($ref['patient_name']); ?></span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider <?php echo $ptBadge; ?>"><?php echo htmlspecialchars($ref['patient_type']); ?></span>
                    </div>
                    <p class="text-xs font-semibold text-brand-dark mb-1 flex items-center gap-1">
                        <i class="fa-solid fa-syringe text-indigo-500 text-[10px]"></i> <?php echo htmlspecialchars($ref['vaccine_requested']); ?>
                    </p>
                    <p class="text-[11px] text-slate-500 mb-2 truncate">
                        Referred by: <strong><?php echo htmlspecialchars($ref['referred_by']); ?></strong>
                    </p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold border <?php echo $urgencyBadge; ?> capitalize"><?php echo htmlspecialchars($ref['urgency']); ?></span>
                    <button type="button" 
                            onclick='administerReferral(<?php echo json_encode($ref); ?>)'
                            class="px-2.5 py-1 bg-brand-dark hover:bg-brand-medium text-white rounded text-xs font-semibold flex items-center gap-1 transition">
                        <i class="fa-solid fa-syringe text-[10px]"></i> Administer
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ============================================================ -->
    <!-- MODERN KPI CARDS - Updated to match design               -->
    <!-- ============================================================ -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <!-- Card 1: Total Records -->
        <div onclick="document.getElementById('filterStatus').value=''; filterVaccinations();" class="cursor-pointer relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-blue-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                        <i class="fa-solid fa-syringe text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-slate-900"><?php echo $totalImmunizations; ?></p>
                        <p class="text-xs font-medium text-slate-500">Total Records</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-syringe mr-1"></i> All vaccinations</span>
                    <span class="text-[10px] text-slate-400"><?php echo $completedImmunizations; ?> completed</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Completed -->
        <div onclick="document.getElementById('filterStatus').value='completed'; filterVaccinations();" class="cursor-pointer relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-emerald-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-emerald-200">
                        <i class="fa-solid fa-check-circle text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-emerald-600"><?php echo $completedImmunizations; ?></p>
                        <p class="text-xs font-medium text-slate-500">Completed</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-check mr-1"></i> Done</span>
                    <span class="text-[10px] text-slate-400">Successfully administered</span>
                </div>
            </div>
        </div>

        <!-- Card 3: Missed -->
        <div onclick="document.getElementById('filterStatus').value='missed'; filterVaccinations();" class="cursor-pointer relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-rose-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-rose-500 to-rose-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-rose-200">
                        <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-rose-600"><?php echo $missedImmunizations; ?></p>
                        <p class="text-xs font-medium text-slate-500">Missed</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Overdue</span>
                    <span class="text-[10px] text-slate-400">Requires attention</span>
                </div>
            </div>
        </div>

        <!-- Card 4: Due Soon -->
        <div onclick="document.getElementById('filterStatus').value='due_soon'; filterVaccinations();" class="cursor-pointer relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-amber-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-amber-200">
                        <i class="fa-solid fa-clock text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-amber-600"><?php echo count($dueAlerts); ?></p>
                        <p class="text-xs font-medium text-slate-500">Due Soon</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-amber-100 text-amber-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-clock mr-1"></i> Upcoming</span>
                    <span class="text-[10px] text-slate-400">Within 30 days</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter -->
    <div class="bg-white rounded-xl shadow-xs p-4 border border-slate-200 mb-6">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                <input type="text"
                       id="searchVaccination"
                       placeholder="Search by patient name, ID, vaccine, dose, or batch..."
                       class="w-full pl-9 pr-9 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm transition">
                <button type="button" id="clearSearchBtn" onclick="clearSearch()" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs w-6 h-6 rounded-full hover:bg-slate-100 items-center justify-center transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="flex gap-2 flex-wrap sm:flex-nowrap">
                <select id="filterStatus" class="px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm bg-white min-w-[140px]">
                    <option value="">All Status</option>
                    <option value="completed">Completed</option>
                    <option value="pending">Pending</option>
                    <option value="missed">Missed</option>
                    <option value="due_soon">Due Soon</option>
                </select>
                <select id="filterVaccine" class="px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm bg-white min-w-[160px]">
                    <option value="">All Vaccines</option>
                    <?php 
                        $vaccines = array_unique(array_column($vaccineSchedule, 'vaccine'));
                        foreach ($vaccines as $v): 
                    ?>
                        <option value="<?php echo htmlspecialchars($v); ?>"><?php echo htmlspecialchars($v); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <!-- Immunization Table -->
    <div class="bg-white rounded-xl shadow-xs border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Patient</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Vaccine</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Dose</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Date Administered</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Next Due</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Batch #</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody id="vaccinationTableBody">
                    <?php if (empty($immunizations)): ?>
                    <tr>
                        <td colspan="8" class="px-4 py-12 text-center text-slate-400">
                            <?php if (empty($children)): ?>
                                <i class="fa-solid fa-child text-3xl block mb-2 opacity-30"></i>
                                No children registered yet — add a child record to start tracking immunizations.
                            <?php else: ?>
                                <i class="fa-solid fa-circle-check text-3xl block mb-2 opacity-30 text-emerald-400"></i>
                                <span class="font-semibold text-emerald-600">No vaccine on track requires attention</span> — every child is currently up to date with no missed or due vaccinations.
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($immunizations as $immunization): ?>
                    <?php
                        $childDbId = $immunization['child_db_id'] ?? null;
                        $trackStatus = $childTrackStatus[$childDbId] ?? 'on_track';
                        $trackBadge = $trackStatus === 'not_on_track'
                            ? '<span class="inline-block px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-rose-100 text-rose-600 mt-0.5">Not on Track</span>'
                            : '<span class="inline-block px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-emerald-100 text-emerald-600 mt-0.5">On Track</span>';
                    ?>
                    <tr class="border-b border-slate-100 hover:bg-brand-light/40 transition-colors vaccination-row <?php echo $immunization['status'] === 'missed' ? 'bg-rose-50/50' : ''; ?>"
                        data-child="<?php echo strtolower($immunization['child_name']); ?>"
                        data-child-code="<?php echo htmlspecialchars(strtolower($immunization['child_id'] ?? '')); ?>"
                        data-vaccine="<?php echo strtolower($immunization['vaccine']); ?>"
                        data-status="<?php echo $immunization['status']; ?>"
                        data-date="<?php echo htmlspecialchars($immunization['date'] ?? ''); ?>"
                        data-next-due="<?php echo htmlspecialchars($immunization['next_due'] ?? ''); ?>"
                        data-batch="<?php echo htmlspecialchars(strtolower($immunization['batch_number'] ?? '')); ?>"
                        data-dose="<?php echo (int)$immunization['dose']; ?>"
                        data-record-id="<?php echo (int)$immunization['id']; ?>">
                        <td class="px-4 py-3">
                            <div>
                                <p class="font-semibold text-slate-800 text-sm"><?php echo $immunization['child_name']; ?></p>
                                <p class="text-xs text-slate-400"><?php echo $immunization['child_id'] ?? ''; ?></p>
                                <?php echo $trackBadge; ?>
                            </div>
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-700 text-xs"><?php echo $immunization['vaccine']; ?></td>
                        <td class="px-4 py-3 text-slate-600 text-xs">Dose <?php echo $immunization['dose']; ?></td>
                        <td class="px-4 py-3 text-slate-600 text-xs">
                            <?php if (!empty($immunization['date'])): ?>
                                <span class="font-medium text-slate-800"><?php echo date('M d, Y', strtotime($immunization['date'])); ?></span>
                            <?php else: ?>
                                <span class="text-slate-400 italic text-[11px]">Not administered</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-slate-600 text-xs">
                            <?php 
                                $nextDue = $immunization['next_due'] ?? null;
                                if ($nextDue): 
                                    $daysLeft = (strtotime($nextDue) - time()) / 86400;
                                    $daysLeft = round($daysLeft);
                            ?>
                                <span class="<?php echo ($daysLeft <= 30 && $daysLeft >= 0) ? 'text-amber-600 font-semibold' : ($daysLeft < 0 ? 'text-rose-600 font-bold' : 'text-slate-500'); ?>">
                                    <?php echo date('M d, Y', strtotime($nextDue)); ?>
                                </span>
                                <?php if ($daysLeft >= 0 && $daysLeft <= 30): ?>
                                    <span class="block text-[10px] text-amber-600 font-medium"><?php echo $daysLeft; ?> days left</span>
                                <?php elseif ($daysLeft < 0): ?>
                                    <span class="block text-[10px] text-rose-500 font-semibold"><?php echo abs($daysLeft); ?> days overdue</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-slate-400">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-slate-500 text-xs font-mono">
                            <?php echo !empty($immunization['batch_number']) ? htmlspecialchars($immunization['batch_number']) : '<span class="text-slate-400 font-sans italic text-[11px]">—</span>'; ?>
                        </td>
                        <td class="px-4 py-3">
                            <?php
                                $statusColors = [
                                    'completed' => 'bg-emerald-100 text-emerald-700',
                                    'pending' => 'bg-amber-100 text-amber-700',
                                    'missed' => 'bg-rose-100 text-rose-700'
                                ];
                            ?>
                            <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $statusColors[$immunization['status']] ?? $statusColors['pending']; ?>">
                                <?php echo ucfirst($immunization['status']); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-center gap-1">
                                <button onclick="viewImmunization('<?php echo $immunization['id']; ?>')"
                                        class="p-1.5 text-brand-medium hover:bg-brand-light rounded-lg transition" title="View">
                                    <i class="fa-solid fa-eye text-sm"></i>
                                </button>
                                <?php if ($immunization['status'] === 'missed' || $immunization['status'] === 'pending'): ?>
                                    <button onclick="recordVaccination('<?php echo $immunization['id']; ?>')"
                                            class="p-1.5 text-emerald-600 hover:bg-emerald-50 rounded-lg transition" title="Record">
                                        <i class="fa-solid fa-syringe text-sm"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Empty state -->
        <div id="emptyState" class="hidden flex-col items-center justify-center py-14 text-center">
            <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center mb-3">
                <i class="fa-solid fa-syringe text-slate-400"></i>
            </div>
            <p class="text-sm font-semibold text-slate-600">No vaccinations match your filters</p>
            <p class="text-xs text-slate-400 mt-1">Try adjusting your search or clearing filters</p>
            <button onclick="resetFilters()" class="mt-3 text-xs font-semibold text-brand-medium hover:text-brand-dark">Clear all filters</button>
        </div>

        <!-- Pagination -->
        <div id="paginationWrapper" class="px-4 py-3 border-t border-slate-200 flex flex-col sm:flex-row justify-between items-center gap-3 bg-slate-50">
            <p class="text-xs text-slate-500" id="paginationInfo">
                Showing <span class="font-semibold text-slate-700" id="pageStart">1</span> to
                <span class="font-semibold text-slate-700" id="pageEnd"><?php echo min(10, $totalImmunizations); ?></span> of
                <span class="font-semibold text-slate-700" id="pageTotal"><?php echo $totalImmunizations; ?></span> records
            </p>
            <div class="flex items-center gap-3">
                <button onclick="openModal('vaccineScheduleModal')" 
                        class="text-xs font-semibold text-brand-medium hover:text-brand-dark transition flex items-center gap-1.5">
                    <i class="fa-solid fa-book-medical"></i>
                    <span>DOH Schedule Reference</span>
                </button>
                <div class="flex items-center gap-1" id="paginationButtons">
                    <!-- Dynamically rendered by JavaScript pagination engine -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: PATIENTS WAITING FOR IMMUNIZATION (QUEUE)             -->
<!-- ============================================================ -->
<div id="waitingQueueModal" class="<?php echo (($_GET['modal'] ?? '') === 'waitingQueueModal') ? 'flex' : 'hidden'; ?> fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-blue-200 bg-blue-50/50 sticky top-0 rounded-t-2xl">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-syringe text-blue-600"></i>
                <h3 class="text-sm font-bold text-blue-900">Patients Waiting for Immunization</h3>
                <span class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded-full text-[10px] font-bold"><?php echo count($immunizationVisits); ?> active visit(s)</span>
            </div>
            <div class="flex items-center gap-2">
                <a href="../healthservices/triage.php" class="text-xs font-semibold text-blue-700 hover:text-blue-900 flex items-center gap-1">
                    <i class="fa-solid fa-plus-circle text-xs"></i> Patient Check-in
                </a>
                <button onclick="closeModal('waitingQueueModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
        <div class="p-6">
            <?php if (!empty($immunizationVisits)): ?>
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2 text-left text-[10px] font-bold text-slate-500 uppercase">Patient ID</th>
                            <th class="px-4 py-2 text-left text-[10px] font-bold text-slate-500 uppercase">Patient Name</th>
                            <th class="px-4 py-2 text-left text-[10px] font-bold text-slate-500 uppercase">Reason</th>
                            <th class="px-4 py-2 text-left text-[10px] font-bold text-slate-500 uppercase">Check-in Time</th>
                            <th class="px-4 py-2 text-center text-[10px] font-bold text-slate-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($immunizationVisits as $visit): ?>
                        <tr class="border-b border-slate-100 hover:bg-blue-50/20 transition-colors">
                            <td class="px-4 py-3 font-mono text-xs font-bold text-blue-700"><?php echo htmlspecialchars($visit['patient_code']); ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-800">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full bg-blue-100 text-blue-800 flex items-center justify-center font-bold text-[10px]"><?php echo htmlspecialchars($visit['avatar']); ?></div>
                                    <span><?php echo htmlspecialchars($visit['patient_name']); ?></span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200 inline-flex items-center gap-1 capitalize">
                                    <i class="fa-solid fa-syringe text-[10px] text-blue-600"></i> <?php echo htmlspecialchars($visit['reason'] ?? 'Immunization'); ?>
                                </span>
                                <?php if (!empty($visit['stage'])): ?>
                                    <span class="block text-[10px] text-slate-500 font-medium mt-0.5"><?php echo htmlspecialchars($visit['stage']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-slate-600 text-xs"><?php echo htmlspecialchars($visit['check_in_time']); ?></td>
                            <td class="px-4 py-3 text-center">
                                <button onclick="closeModal('waitingQueueModal'); startImmunizationAssessment(<?php echo (int)$visit['patient_id']; ?>, '<?php echo htmlspecialchars(addslashes($visit['patient_name']), ENT_QUOTES); ?>', '<?php echo htmlspecialchars(addslashes($visit['patient_code']), ENT_QUOTES); ?>', '<?php echo htmlspecialchars(addslashes((string)($visit['weight'] ?? '')), ENT_QUOTES); ?>', '<?php echo htmlspecialchars(addslashes((string)($visit['temperature'] ?? '')), ENT_QUOTES); ?>', '<?php echo htmlspecialchars(addslashes((string)($visit['notes'] ?? '')), ENT_QUOTES); ?>');" 
                                        class="px-3.5 py-1.5 text-xs font-semibold text-white bg-brand-dark rounded-lg hover:bg-brand-medium transition inline-flex items-center gap-1 shadow-xs">
                                    <i class="fa-solid fa-stethoscope text-xs"></i> Start Assessment
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="p-8 text-center text-slate-500 bg-slate-50/50 rounded-xl">
                <i class="fa-solid fa-user-clock text-3xl text-slate-300 mb-2 block"></i>
                <p class="text-xs font-semibold text-slate-700">No patients currently waiting for immunization</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Use <a href="../healthservices/triage.php" class="text-blue-600 underline font-semibold">Patient Check-in</a> to register incoming arrivals.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: RECOMMENDED VACCINE SCHEDULE GUIDE (DOH)              -->
<!-- ============================================================ -->
<div id="vaccineScheduleModal" class="<?php echo (($_GET['modal'] ?? '') === 'vaccineScheduleModal') ? 'flex' : 'hidden'; ?> fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-table-list text-brand-medium"></i>
                Recommended Vaccine Schedule (DOH National Program)
            </h3>
            <button onclick="closeModal('vaccineScheduleModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-6">
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Vaccine</th>
                            <th class="px-4 py-2 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Dose</th>
                            <th class="px-4 py-2 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Due Age</th>
                            <th class="px-4 py-2 text-left text-[10px] font-bold text-slate-500 uppercase tracking-wider">Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($vaccineSchedule, 0, 15) as $schedule): ?>
                        <tr class="border-b border-slate-100 hover:bg-brand-light/40 transition-colors">
                            <td class="px-4 py-2 font-medium text-slate-700 text-xs"><?php echo $schedule['vaccine']; ?></td>
                            <td class="px-4 py-2 text-slate-600 text-xs"><?php echo $schedule['dose']; ?></td>
                            <td class="px-4 py-2 text-slate-600 text-xs"><?php echo $schedule['due_age']; ?></td>
                            <td class="px-4 py-2 text-slate-500 text-xs"><?php echo $schedule['description']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 mt-4 text-center text-xs text-slate-500 bg-slate-50 rounded-xl border border-slate-200">
                <i class="fa-solid fa-info-circle mr-1 text-brand-medium"></i>
                Based on Philippine Department of Health Expanded Program on Immunization (EPI) schedule
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- STEP 1: PRE-VACCINATION IMMUNIZATION ASSESSMENT MODAL        -->
<!-- ============================================================ -->
<div id="immunizationAssessmentModal" class="<?php echo (($_GET['modal'] ?? '') === 'immunizationAssessmentModal') ? 'flex' : 'hidden'; ?> fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-stethoscope text-brand-medium"></i>
                Pre-Vaccination Assessment (Step 1)
            </h3>
            <button onclick="closeModal('immunizationAssessmentModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="immunizationAssessmentForm" class="p-6 space-y-4" onsubmit="saveAssessmentAndProceed(event)">
            <input type="hidden" id="assess_patient_id" value="">
            
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 flex items-center justify-between">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Child / Patient</label>
                    <div id="assess_patient_display" class="font-bold text-slate-800 text-sm mt-0.5">Select Patient</div>
                </div>
                <span class="px-2.5 py-1 bg-brand-light text-brand-dark rounded-full text-xs font-bold border border-brand-border">
                    <i class="fa-solid fa-clipboard-check mr-1"></i> Pre-Screening
                </span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Weight (kg) <span class="text-rose-500">*</span></label>
                    <input type="number" id="assess_weight" step="0.1" min="0.5" max="100" required placeholder="e.g. 8.5"
                           class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Temperature (°C) <span class="text-rose-500">*</span></label>
                    <input type="number" id="assess_temp" step="0.1" min="30" max="45" required placeholder="e.g. 36.5" oninput="runAiEligibilityCheck()"
                           class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Current Health Status <span class="text-rose-500">*</span></label>
                <select id="assess_health_status" required onchange="runAiEligibilityCheck()"
                        class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 outline-none">
                    <option value="Healthy">Healthy (No apparent illness)</option>
                    <option value="Fever">Fever (Elevated Temperature)</option>
                    <option value="Cough/Cold">Cough / Cold symptoms</option>
                    <option value="Other">Other acute illness</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Contraindications <span class="text-rose-500">*</span></label>
                <select id="assess_contraindications" required onchange="runAiEligibilityCheck()"
                        class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 outline-none">
                    <option value="None">None detected</option>
                    <option value="Severe Allergy">Severe Allergy to vaccine components</option>
                    <option value="Previous Reaction">Previous severe vaccine reaction</option>
                    <option value="Immunocompromised">Immunocompromised / High Risk</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Target Vaccine Due</label>
                <select id="assess_vaccine_due" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 outline-none">
                    <?php foreach ($vaccineSchedule as $s): ?>
                        <option value="<?php echo htmlspecialchars($s['vaccine'] . ' (Dose ' . $s['dose'] . ')'); ?>">
                            <?php echo htmlspecialchars($s['vaccine'] . ' - Dose ' . $s['dose'] . ' (' . $s['due_age'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Assessment Notes</label>
                <textarea id="assess_notes" rows="2" placeholder="Clinical notes, caregiver remarks, or observations..."
                          class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 outline-none"></textarea>
            </div>

            <!-- GEMINI AI CLINICAL GUIDANCE (DECISION SUPPORT SYSTEM - ADVISORY) -->
            <div id="aiAdvisoryBox" class="bg-gradient-to-r from-teal-50 to-emerald-50 border border-teal-200 rounded-xl p-4 transition-all">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-lg bg-teal-600 text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-sm">
                        <i class="fa-solid fa-brain text-sm"></i>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <h4 class="text-xs font-bold text-teal-900 uppercase tracking-wider flex items-center gap-1.5">
                                Gemini AI Clinical Guidance
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-teal-100 text-teal-800 border border-teal-200">Advisory DSS</span>
                            </h4>
                            <span id="assessResultBadge" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <i class="fa-solid fa-check mr-1" aria-hidden="true"></i>Eligible for Vaccination
                            </span>
                        </div>
                        <p id="aiAdvisoryText" class="text-xs text-teal-800 mt-1.5 leading-relaxed font-medium">
                            Based on recorded assessment: Patient appears healthy with no reported contraindications. Recommended to proceed with scheduled vaccine.
                        </p>
                        <p class="text-[10px] text-slate-500 mt-2 italic flex items-center gap-1">
                            <i class="fa-solid fa-info-circle text-slate-400"></i>
                            Advisory decision support only. Final clinical decision rests with the healthcare professional.
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeModal('immunizationAssessmentModal')"
                        class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold flex items-center gap-1.5 shadow-sm">
                    <span>Proceed to Record Vaccination</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================ -->
<!-- RECORD VACCINATION MODAL                                     -->
<!-- ============================================================ -->
<div id="recordVaccinationModal" class="<?php echo (($_GET['modal'] ?? '') === 'recordVaccinationModal') ? 'flex' : 'hidden'; ?> fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-syringe text-brand-medium"></i>
                Record Vaccination
            </h3>
            <button onclick="closeModal('recordVaccinationModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="recordVaccinationForm" class="p-6 space-y-4" onsubmit="saveVaccinationRecord(event)">
            <input type="hidden" id="vacc_referral_id" value="">
            <input type="hidden" id="vacc_patient_type" value="child">

            <!-- Patient Category Switcher (Child vs Adult/Senior) -->
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Target Patient Category</label>
                <div class="flex p-1 bg-slate-100 rounded-lg gap-1">
                    <button type="button" id="tab_child_btn" onclick="switchPatientCategory('child')" class="flex-1 py-1.5 text-xs font-bold rounded-md bg-white text-brand-dark shadow-xs transition">
                        Pediatric & Adolescent (0–17 yrs)
                    </button>
                    <button type="button" id="tab_adult_btn" onclick="switchPatientCategory('adult')" class="flex-1 py-1.5 text-xs font-bold rounded-md text-slate-600 hover:text-slate-900 transition">
                        Adult & Senior Patient (18+ yrs)
                    </button>
                </div>
            </div>

            <!-- Pediatric Child Selector -->
            <div id="wrapper_vacc_child">
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Select Patient / Child</label>
                <select id="vacc_child" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                    <option value="">-- Choose Patient / Child --</option>
                    <?php foreach ($children as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['child_id']); ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Adult & Senior Patient Selector (from Health Center Services) -->
            <div id="wrapper_vacc_patient" class="hidden">
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Select Patient (Health Center Registry)</label>
                <select id="vacc_patient" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none" onchange="const opt = this.options[this.selectedIndex]; if(opt) document.getElementById('vacc_patient_type').value = opt.getAttribute('data-type') || 'adult';">
                    <option value="">-- Choose Adult or Senior Patient --</option>
                    <?php foreach ($adultSeniorPatients as $ap): ?>
                        <option value="<?php echo $ap['id']; ?>" data-type="<?php echo strtolower($ap['type']); ?>">
                            [<?php echo htmlspecialchars($ap['type']); ?>] <?php echo htmlspecialchars($ap['name']); ?> (<?php echo htmlspecialchars($ap['code']); ?> - <?php echo htmlspecialchars($ap['age']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Vaccine</label>
                <select id="vacc_vaccine" required onchange="syncInventoryBatches(this.value)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                    <option value="">-- Select Vaccine --</option>
                    <optgroup label="DOH EPI Pediatric & Adolescent Vaccines">
                    <?php 
                        $vaccines = array_unique(array_column($vaccineSchedule, 'vaccine'));
                        foreach ($vaccines as $v): 
                    ?>
                        <option value="<?php echo htmlspecialchars($v); ?>"><?php echo htmlspecialchars($v); ?></option>
                    <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Adult & Senior Lifelong Vaccines">
                    <?php foreach ($adultVaccines as $av): ?>
                        <option value="<?php echo htmlspecialchars($av); ?>"><?php echo htmlspecialchars($av); ?></option>
                    <?php endforeach; ?>
                    </optgroup>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Dose Number</label>
                <input type="number" id="vacc_dose" min="1" max="9999" step="1" required inputmode="numeric" oninput="limitDoseInput(this)" title="Dose number must be 1 to 9999" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Date Administered</label>
                <input type="date" id="vacc_date" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Next Due Date</label>
                <input type="date" id="vacc_next_due" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Administered By</label>
                <select id="vacc_admin" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                    <option value="">-- Select Staff --</option>
                    <?php
                    $grouped = [];
                    foreach ($immunizationStaff as $s) {
                        $grouped[$s['department']][] = $s;
                    }
                    foreach ($grouped as $dept => $staffList): ?>
                    <optgroup label="<?php echo htmlspecialchars($dept); ?>">
                        <?php foreach ($staffList as $s): ?>
                        <option value="<?php echo htmlspecialchars($s['name']); ?>">
                            <?php echo htmlspecialchars($s['name']); ?> — <?php echo htmlspecialchars($s['role']); ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide">Vaccine Batch / Lot (from Inventory)</label>
                    <span id="batch_stock_indicator" class="text-[11px] font-semibold text-emerald-600 hidden">
                        <i class="fa-solid fa-boxes-stacked mr-1"></i><span id="batch_stock_count">0</span> doses in stock
                    </span>
                </div>
                <select id="vacc_batch" name="batch_number" required onchange="const hb = document.getElementById('batch_number'); if(hb) hb.value = this.value;" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
                    <option value="">-- Select Active Batch from Inventory --</option>
                    <?php foreach ($activeBatches as $ab): ?>
                        <option value="<?php echo htmlspecialchars($ab['batch_number']); ?>" data-qty="<?php echo (int)$ab['quantity']; ?>" data-expiry="<?php echo htmlspecialchars($ab['expiry_date']); ?>">
                            <?php echo htmlspecialchars($ab['batch_number'] . ' [' . $ab['vaccine_name'] . '] (' . $ab['quantity'] . ' doses' . (!empty($ab['expiry_date']) ? ' • Exp: ' . $ab['expiry_date'] : '') . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                    <?php foreach ($inventoryBatches as $ib): ?>
                        <?php if ($ib['is_expired'] || $ib['quantity'] <= 0): ?>
                            <option value="<?php echo htmlspecialchars($ib['batch_number']); ?>" disabled>
                                <?php echo htmlspecialchars($ib['batch_number'] . ' [' . $ib['vaccine_name'] . '] — ' . ($ib['is_expired'] ? 'Expired (' . $ib['expiry_date'] . ')' : 'Out of Stock')); ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" id="batch_number" value="">
                <div id="batch_empty_warning" class="hidden mt-1.5 p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-start gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-rose-500 mt-0.5"></i>
                    <div>
                        <span class="font-bold">Zero stock in inventory:</span> No active batches found for this vaccine in <a href="vaccine_inventory.php" target="_blank" class="underline font-semibold hover:text-rose-900">Vaccine Inventory</a>. Please receive stock first.
                    </div>
                </div>
            </div>

            <!-- 3-Item DOH NIP Pre-Vaccination Screening Checklist -->
            <div class="p-3.5 bg-teal-50/70 border border-teal-200 rounded-xl space-y-2.5">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-bold text-teal-900 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-clipboard-check text-teal-700"></i>
                        DOH NIP Pre-Vaccination Screening Checklist
                    </h4>
                    <span class="px-2 py-0.5 bg-teal-100 text-teal-800 rounded-full text-[10px] font-bold">Required</span>
                </div>
                <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" id="screen_temp" name="screen_temp" required class="mt-0.5 w-4 h-4 rounded border-slate-300 text-brand-dark focus:ring-brand-medium">
                    <span><strong>Pre-vaccination screening passed:</strong> Patient axillary temperature is <code>&lt; 38.0°C</code> (No acute febrile illness, weight recorded, no contraindications)</span>
                </label>
                <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" id="screen_allergy" name="screen_allergy" required class="mt-0.5 w-4 h-4 rounded border-slate-300 text-brand-dark focus:ring-brand-medium">
                    <span><strong>Identity &amp; allergy screening verified:</strong> Identity &amp; age verified against DOH EPI schedule; screened for severe allergy / anaphylaxis to previous dose or vaccine component</span>
                </label>
                <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" id="screen_consent" name="screen_consent" required class="mt-0.5 w-4 h-4 rounded border-slate-300 text-brand-dark focus:ring-brand-medium">
                    <span><strong>Informed consent obtained:</strong> Parent / Guardian / Patient informed consent obtained and schedule verified</span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeModal('recordVaccinationModal')"
                        class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold">
                    <i class="fa-solid fa-syringe mr-1.5"></i> Record Vaccination
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================ -->
<!-- VIEW IMMUNIZATION MODAL                                      -->
<!-- ============================================================ -->
<div id="viewImmunizationModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl">
            <h3 class="font-bold text-slate-900">Immunization Details</h3>
            <button onclick="closeModal('viewImmunizationModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div id="immunizationDetailsContent" class="p-6">
            <div class="flex items-center justify-center py-10 text-slate-400 text-sm">
                <i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading...
            </div>
        </div>
    </div>
<!-- ============================================================ -->
<!-- EXPORT IMMUNIZATION RECORDS MODAL (BULK EXPORT)              -->
<!-- ============================================================ -->
<div id="exportImmunizationModal" class="<?php echo (($_GET['modal'] ?? '') === 'exportImmunizationModal') ? 'flex' : 'hidden'; ?> fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-file-export text-emerald-600"></i> Export Target Client List
            </h3>
            <button onclick="closeModal('exportImmunizationModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Export Scope</label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer text-xs font-medium text-slate-700 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/50">
                        <input type="radio" name="exportScope" value="filtered" checked class="text-emerald-600 focus:ring-emerald-500">
                        <span>Active Filtered View</span>
                    </label>
                    <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer text-xs font-medium text-slate-700 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/50">
                        <input type="radio" name="exportScope" value="all" class="text-emerald-600 focus:ring-emerald-500">
                        <span>All TCL Records</span>
                    </label>
                </div>
            </div>

            <p class="text-xs text-slate-500">Choose your preferred download format for DOH reporting and records management:</p>

            <div class="space-y-2.5">
                <button type="button" onclick="exportImmunizationData('excel')" class="w-full flex items-center gap-3 px-4 py-3 rounded-xl border border-slate-200 hover:bg-emerald-50 hover:border-emerald-300 transition text-left group">
                    <div class="w-10 h-10 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition">
                        <i class="fa-solid fa-file-excel"></i>
                    </div>
                    <div>
                        <strong class="block text-sm text-slate-800">Microsoft Excel (.xlsx / .xls)</strong>
                        <small class="text-xs text-slate-500">Formatted spreadsheet ready for DOH TCL compilation</small>
                    </div>
                </button>

                <button type="button" onclick="exportImmunizationData('csv')" class="w-full flex items-center gap-3 px-4 py-3 rounded-xl border border-slate-200 hover:bg-blue-50 hover:border-blue-300 transition text-left group">
                    <div class="w-10 h-10 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition">
                        <i class="fa-solid fa-file-csv"></i>
                    </div>
                    <div>
                        <strong class="block text-sm text-slate-800">CSV Spreadsheet (.csv)</strong>
                        <small class="text-xs text-slate-500">Universal comma-separated data with UTF-8 support</small>
                    </div>
                </button>

                <button type="button" onclick="exportImmunizationData('pdf')" class="w-full flex items-center gap-3 px-4 py-3 rounded-xl border border-slate-200 hover:bg-rose-50 hover:border-rose-300 transition text-left group">
                    <div class="w-10 h-10 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition">
                        <i class="fa-solid fa-file-pdf"></i>
                    </div>
                    <div>
                        <strong class="block text-sm text-slate-800">Printable Report Document</strong>
                        <small class="text-xs text-slate-500">Official formatted document with clinic branding</small>
                    </div>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast notification -->
<div id="toast" class="hidden fixed bottom-6 right-6 z-[60] px-4 py-3 rounded-lg shadow-lg text-sm font-semibold text-white flex items-center gap-2">
    <i class="fa-solid fa-circle-check"></i>
    <span id="toastMessage"></span>
</div>

<!-- ============================================================ -->
<!-- JAVASCRIPT                                                   -->
<!-- ============================================================ -->
<script>
    const IMMUNIZATIONS = <?php echo json_encode(array_column($immunizations, null, 'id'), JSON_PRETTY_PRINT); ?>;

    // ============================================================
    // MODAL FUNCTIONS
    // ============================================================
    function openModal(id) {
        document.getElementById(id).classList.remove('hidden');
        document.getElementById(id).classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }

    function closeModal(id) {
        document.getElementById(id).classList.add('hidden');
        document.getElementById(id).classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    // Close modal on backdrop click
    document.querySelectorAll('.fixed.inset-0').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
                this.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            }
        });
    });

    <?php if (!empty($_GET['modal'])): ?>
    openModal(<?= json_encode((string)$_GET['modal']) ?>);
    <?php endif; ?>

    // ============================================================
    // PRE-VACCINATION IMMUNIZATION ASSESSMENT (STEP 1)
    // ============================================================
    let currentAssessmentData = {};

    function startImmunizationAssessment(patientId, patientName, patientCode, intakeWeight, intakeTemp, intakeNotes) {
        document.getElementById('assess_patient_id').value = patientId;
        document.getElementById('assess_patient_display').textContent = `${patientName} (${patientCode || 'P-' + patientId})`;
        
        // Auto-select patient in record vaccination modal (support child or adult/senior)
        const isChild = !String(patientCode || '').toUpperCase().startsWith('P-');
        switchPatientCategory(isChild ? 'child' : 'adult');

        const targetSelect = isChild ? document.getElementById('vacc_child') : document.getElementById('vacc_patient');
        if (targetSelect) {
            let found = false;
            for (let i = 0; i < targetSelect.options.length; i++) {
                if (parseInt(targetSelect.options[i].value) === parseInt(patientId)) {
                    targetSelect.selectedIndex = i;
                    found = true;
                    break;
                }
            }
            if (!found) {
                let newOpt = document.createElement('option');
                newOpt.value = String(patientId);
                newOpt.textContent = `${patientName} (${patientCode || 'P-' + patientId})`;
                newOpt.selected = true;
                targetSelect.appendChild(newOpt);
            }
        }

        // Set vitals: prioritize intake data from clinical triage assessment if available
        const parsedWeight = parseFloat(intakeWeight);
        const parsedTemp = parseFloat(intakeTemp);
        document.getElementById('assess_weight').value = (!isNaN(parsedWeight) && parsedWeight > 0) ? parsedWeight : (isChild ? '8.5' : '60.0');
        document.getElementById('assess_temp').value = (!isNaN(parsedTemp) && parsedTemp > 0) ? parsedTemp : '36.5';
        document.getElementById('assess_health_status').value = 'Healthy';
        document.getElementById('assess_contraindications').value = 'None';
        document.getElementById('assess_notes').value = intakeNotes || '';

        runAiEligibilityCheck();
        openModal('immunizationAssessmentModal');
    }

    function runAiEligibilityCheck() {
        const temp = parseFloat(document.getElementById('assess_temp').value || 36.5);
        const status = document.getElementById('assess_health_status').value;
        const contra = document.getElementById('assess_contraindications').value;

        const advisoryBox = document.getElementById('aiAdvisoryBox');
        const advisoryText = document.getElementById('aiAdvisoryText');
        const badge = document.getElementById('assessResultBadge');

        if (temp >= 38.0 || contra !== 'None' || status === 'Fever') {
            badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200';
            badge.innerHTML = '<i class="fa-solid fa-triangle-exclamation mr-1"></i> Vaccination Deferred';
            
            advisoryBox.className = 'bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200 rounded-xl p-4 transition-all';
            advisoryText.innerHTML = `Caution: Patient presents elevated temperature (${temp}°C) or reported contraindications (${contra}). Clinical recommendation: Defer vaccination and consult attending physician.`;
        } else {
            badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200';
            badge.innerHTML = '<i class="fa-solid fa-check mr-1"></i> Eligible for Vaccination';
            
            advisoryBox.className = 'bg-gradient-to-r from-teal-50 to-emerald-50 border border-teal-200 rounded-xl p-4 transition-all';
            advisoryText.innerHTML = 'Based on recorded assessment: Patient appears healthy with normal temperature and no reported contraindications. Recommended to proceed with scheduled vaccine administration.';
        }
    }

    async function saveAssessmentAndProceed(event) {
        event.preventDefault();

        const patientId = document.getElementById('assess_patient_id').value;
        const weight = document.getElementById('assess_weight').value;
        const temp = document.getElementById('assess_temp').value;
        const status = document.getElementById('assess_health_status').value;
        const contra = document.getElementById('assess_contraindications').value;
        const vaccineDue = document.getElementById('assess_vaccine_due').value;
        const notes = document.getElementById('assess_notes').value;
        const resultText = document.getElementById('assessResultBadge').textContent.trim();
        const aiGuidance = document.getElementById('aiAdvisoryText').textContent.trim();

        currentAssessmentData = {
            patient_id: parseInt(patientId),
            weight: weight,
            temperature: temp,
            health_status: status,
            contraindications: contra,
            vaccine_due: vaccineDue,
            notes: notes,
            ai_guidance: aiGuidance,
            assessment_result: resultText
        };

        // Save pre-vaccination assessment audit record
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '<?php echo $_SESSION['csrf_token'] ?? ''; ?>';
        try {
            await fetch('<?php echo site_url('api/triage.php?action=immunization_assessment'); ?>', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ ...currentAssessmentData, csrf_token: csrfToken })
            });
        } catch (e) {
            console.warn('Notice saving assessment audit record:', e);
        }

        showToast('Pre-vaccination assessment recorded! Proceeding to vaccination...', 'success');
        closeModal('immunizationAssessmentModal');
        
        // Auto-open Step 2 Record Vaccination Modal pre-filled
        setTimeout(() => {
            document.getElementById('vacc_date').value = new Date().toISOString().split('T')[0];
            if (vaccineDue) {
                const vaccSelect = document.getElementById('vacc_vaccine');
                if (vaccSelect) {
                    let matched = false;
                    for (let i = 0; i < vaccSelect.options.length; i++) {
                        if (vaccSelect.options[i].value.toLowerCase().includes(vaccineDue.toLowerCase()) || 
                            vaccineDue.toLowerCase().includes(vaccSelect.options[i].value.toLowerCase())) {
                            vaccSelect.selectedIndex = i;
                            matched = true;
                            break;
                        }
                    }
                    if (!matched) {
                        const newOpt = new Option(vaccineDue, vaccineDue, true, true);
                        vaccSelect.add(newOpt);
                    }
                    syncInventoryBatches(vaccineDue);
                }
            }
            if (!document.getElementById('vacc_dose').value) {
                document.getElementById('vacc_dose').value = '1';
            }
            openModal('recordVaccinationModal');
        }, 450);
    }

    // ============================================================
    // VIEW IMMUNIZATION
    // ============================================================
    function viewImmunization(id) {
        openModal('viewImmunizationModal');
        const i = IMMUNIZATIONS[id];
        if (!i) return;

        setTimeout(() => {
            document.getElementById('immunizationDetailsContent').innerHTML = `
                <div class="space-y-4">
                    <div class="flex items-center gap-4 pb-4 border-b border-slate-200">
                        <div class="w-14 h-14 rounded-full bg-brand-light border border-brand-border flex items-center justify-center text-brand-dark font-bold text-2xl flex-shrink-0">
                            ${i.child_name.charAt(0)}
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-900">${i.child_name}</h4>
                            <p class="text-sm text-slate-500">${i.vaccine} • Dose ${i.dose}</p>
                            <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold mt-1 ${i.status === 'completed' ? 'bg-emerald-100 text-emerald-700' : i.status === 'missed' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'}">
                                ${i.status.toUpperCase()}
                            </span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><p class="text-xs text-slate-400">Date Administered</p><p class="text-sm text-slate-800">${i.date ? new Date(i.date).toLocaleDateString() : '—'}</p></div>
                        <div><p class="text-xs text-slate-400">Next Due</p><p class="text-sm text-slate-800">${i.next_due ? new Date(i.next_due).toLocaleDateString() : '—'}</p></div>
                        <div><p class="text-xs text-slate-400">Administered By</p><p class="text-sm text-slate-800">${i.administered_by || '—'}</p></div>
                        <div><p class="text-xs text-slate-400">Health Center</p><p class="text-sm text-slate-800">${i.health_center}</p></div>
                        <div class="col-span-2"><p class="text-xs text-slate-400">Batch Number</p><p class="text-sm text-slate-800 font-mono">${i.batch_number || '—'}</p></div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
                        <button onclick="closeModal('viewImmunizationModal')" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">Close</button>
                    </div>
                </div>
            `;
        }, 300);
    }

    // ============================================================
    // VACCINE INVENTORY BATCHES SYNC
    // ============================================================
    const INVENTORY_BATCHES = <?= json_encode($inventoryBatches) ?>;
    const ACTIVE_BATCHES = <?= json_encode($activeBatches) ?>;
    const TODAY_YMD = <?= json_encode($todayYmd) ?>;

    function syncInventoryBatches(selectedVaccine, preferredBatch = null) {
        const batchSelect = document.getElementById('vacc_batch');
        const stockIndicator = document.getElementById('batch_stock_indicator');
        const stockCount = document.getElementById('batch_stock_count');
        const emptyWarning = document.getElementById('batch_empty_warning');

        if (!batchSelect) return;

        batchSelect.innerHTML = '<option value="">-- Select Active Batch from Inventory --</option>';

        if (!selectedVaccine) {
            if (stockIndicator) stockIndicator.classList.add('hidden');
            if (emptyWarning) emptyWarning.classList.add('hidden');
            return;
        }

        const normalize = (str) => String(str || '').toLowerCase().replace(/[^a-z0-9]/g, '');
        function matchVaccine(invName, selName) {
            if (!invName || !selName) return false;
            const a = normalize(invName);
            const b = normalize(selName);
            if (a.includes(b) || b.includes(a)) return true;
            const tokensA = (invName.toLowerCase().match(/[a-z0-9]+/g) || []);
            const tokensB = (selName.toLowerCase().match(/[a-z0-9]+/g) || []);
            const sigA = tokensA.filter(t => t.length > 2 && !['vaccine','conjugate','virus','shot','dose'].includes(t));
            const sigB = tokensB.filter(t => t.length > 2 && !['vaccine','conjugate','virus','shot','dose'].includes(t));
            return sigA.some(t => sigB.includes(t));
        }

        const matches = INVENTORY_BATCHES.filter(b => matchVaccine(b.vaccine_name, selectedVaccine));
        const otherBatches = INVENTORY_BATCHES.filter(b => !matches.some(m => m.id === b.id));

        if (matches.length > 0) {
            let totalQty = 0;
            const optGroup = document.createElement('optgroup');
            optGroup.label = `Active Inventory Batches (${selectedVaccine})`;

            matches.forEach(m => {
                const isExpired = Boolean(m.is_expired || (m.expiry_date && m.expiry_date < TODAY_YMD));
                if (!isExpired && m.quantity > 0) {
                    totalQty += (m.quantity || 0);
                }
                const opt = document.createElement('option');
                opt.value = m.batch_number;
                opt.dataset.qty = m.quantity;
                opt.dataset.expiry = m.expiry_date || '';
                const expText = m.expiry_date ? ` • Exp: ${m.expiry_date}` : '';
                opt.textContent = `${m.batch_number} (${m.quantity} doses available${expText})`;
                if (isExpired) {
                    opt.textContent += ' — Expired';
                    opt.disabled = true;
                } else if (m.quantity <= 0) {
                    opt.textContent += ' [Out of Stock]';
                    opt.disabled = true;
                }
                optGroup.appendChild(opt);
            });
            batchSelect.appendChild(optGroup);

            if (otherBatches.length > 0) {
                const otherGroup = document.createElement('optgroup');
                otherGroup.label = 'Other Inventory Lots';
                otherBatches.forEach(ob => {
                    const isExpired = Boolean(ob.is_expired || (ob.expiry_date && ob.expiry_date < TODAY_YMD));
                    const opt = document.createElement('option');
                    opt.value = ob.batch_number;
                    opt.dataset.qty = ob.quantity;
                    opt.dataset.expiry = ob.expiry_date || '';
                    const expText = ob.expiry_date ? ` • Exp: ${ob.expiry_date}` : '';
                    opt.textContent = `${ob.batch_number} [${ob.vaccine_name}] (${ob.quantity} doses${expText})`;
                    if (isExpired) {
                        opt.textContent += ' — Expired';
                        opt.disabled = true;
                    } else if (ob.quantity <= 0) {
                        opt.textContent += ' [Out of Stock]';
                        opt.disabled = true;
                    }
                    otherGroup.appendChild(opt);
                });
                batchSelect.appendChild(otherGroup);
            }

            // Auto-select preferred batch if valid, otherwise first active non-expired in-stock match
            const validPreferred = preferredBatch && matches.some(m => m.batch_number === preferredBatch && m.quantity > 0 && !m.is_expired && (!m.expiry_date || m.expiry_date >= TODAY_YMD));
            if (validPreferred) {
                batchSelect.value = preferredBatch;
            } else {
                const firstAvailable = matches.find(m => m.quantity > 0 && !m.is_expired && (!m.expiry_date || m.expiry_date >= TODAY_YMD));
                batchSelect.value = firstAvailable ? firstAvailable.batch_number : '';
            }
            const hiddenBatch = document.getElementById('batch_number');
            if (hiddenBatch) hiddenBatch.value = batchSelect.value;

            if (stockIndicator && stockCount) {
                const selectedOpt = batchSelect.options[batchSelect.selectedIndex];
                stockCount.textContent = (selectedOpt && selectedOpt.dataset && selectedOpt.dataset.qty !== undefined) ? selectedOpt.dataset.qty : totalQty;
                stockIndicator.classList.remove('hidden');
            }
            if (emptyWarning) emptyWarning.classList.toggle('hidden', totalQty > 0);
        } else {
            // No direct name match in vaccine inventory
            if (stockIndicator) stockIndicator.classList.add('hidden');
            if (emptyWarning) emptyWarning.classList.remove('hidden');

            if (INVENTORY_BATCHES.length > 0) {
                const allGroup = document.createElement('optgroup');
                allGroup.label = 'Available Batches in Inventory';
                INVENTORY_BATCHES.forEach(b => {
                    const isExpired = Boolean(b.is_expired || (b.expiry_date && b.expiry_date < TODAY_YMD));
                    const opt = document.createElement('option');
                    opt.value = b.batch_number;
                    opt.dataset.qty = b.quantity;
                    opt.dataset.expiry = b.expiry_date || '';
                    const expText = b.expiry_date ? ` • Exp: ${b.expiry_date}` : '';
                    opt.textContent = `${b.batch_number} [${b.vaccine_name}] (${b.quantity} doses${expText})`;
                    if (isExpired) {
                        opt.textContent += ' — Expired';
                        opt.disabled = true;
                    } else if (b.quantity <= 0) {
                        opt.textContent += ' [Out of Stock]';
                        opt.disabled = true;
                    }
                    allGroup.appendChild(opt);
                });
                batchSelect.appendChild(allGroup);
                if (preferredBatch) {
                    batchSelect.value = preferredBatch;
                }
            } else {
                const opt = document.createElement('option');
                opt.value = '';
                opt.disabled = true;
                opt.textContent = 'No inventory batches available. Please add stock in Vaccine Inventory.';
                batchSelect.appendChild(opt);
            }
        }
    }

    // Update stock badge dynamically if user changes batch lot
    document.addEventListener('DOMContentLoaded', function() {
        const batchSelect = document.getElementById('vacc_batch');
        if (batchSelect) {
            batchSelect.addEventListener('change', function() {
                const selOpt = this.options[this.selectedIndex];
                const stockCount = document.getElementById('batch_stock_count');
                const stockIndicator = document.getElementById('batch_stock_indicator');
                if (selOpt && selOpt.dataset && selOpt.dataset.qty !== undefined && stockCount && stockIndicator) {
                    stockCount.textContent = selOpt.dataset.qty;
                    stockIndicator.classList.remove('hidden');
                }
            });
        }
    });

    // ============================================================
    // RECORD VACCINATION
    // ============================================================
    function recordVaccination(id) {
        const i = IMMUNIZATIONS[id];
        if (!i) return;
        
        // Pre-fill form with data
        document.getElementById('vacc_child').value = i.child_db_id || '';
        document.getElementById('vacc_vaccine').value = i.vaccine;
        document.getElementById('vacc_dose').value = i.dose;
        document.getElementById('vacc_date').value = new Date().toISOString().split('T')[0];
        document.getElementById('vacc_next_due').value = i.next_due || '';
        
        syncInventoryBatches(i.vaccine, i.batch_number || null);
        
        openModal('recordVaccinationModal');
    }

    function switchPatientCategory(type) {
        const isChild = (type === 'child');
        document.getElementById('vacc_patient_type').value = isChild ? 'child' : 'adult';
        document.getElementById('wrapper_vacc_child').classList.toggle('hidden', !isChild);
        document.getElementById('wrapper_vacc_patient').classList.toggle('hidden', isChild);

        const tabChildBtn = document.getElementById('tab_child_btn');
        const tabAdultBtn = document.getElementById('tab_adult_btn');

        if (isChild) {
            tabChildBtn.className = 'flex-1 py-1.5 text-xs font-bold rounded-md bg-white text-brand-dark shadow-xs transition';
            tabAdultBtn.className = 'flex-1 py-1.5 text-xs font-bold rounded-md text-slate-600 hover:text-slate-900 transition';
        } else {
            tabAdultBtn.className = 'flex-1 py-1.5 text-xs font-bold rounded-md bg-white text-brand-dark shadow-xs transition';
            tabChildBtn.className = 'flex-1 py-1.5 text-xs font-bold rounded-md text-slate-600 hover:text-slate-900 transition';
        }
    }

    function administerReferral(ref) {
        if (!ref) return;
        document.getElementById('vacc_referral_id').value = ref.id || '';
        
        const ptType = ref.patient_type || 'child';
        switchPatientCategory(ptType === 'child' ? 'child' : 'adult');

        if (ptType === 'child') {
            if (ref.child_id) document.getElementById('vacc_child').value = ref.child_id;
        } else {
            if (ref.patient_id) document.getElementById('vacc_patient').value = ref.patient_id;
            document.getElementById('vacc_patient_type').value = ptType;
        }

        // Match or select requested vaccine
        const vaccineSelect = document.getElementById('vacc_vaccine');
        let matched = false;
        for (let i = 0; i < vaccineSelect.options.length; i++) {
            if (vaccineSelect.options[i].value.toLowerCase().includes(ref.vaccine_requested.toLowerCase()) || 
                ref.vaccine_requested.toLowerCase().includes(vaccineSelect.options[i].value.toLowerCase())) {
                vaccineSelect.selectedIndex = i;
                matched = true;
                break;
            }
        }
        if (!matched && ref.vaccine_requested) {
            const newOpt = new Option(ref.vaccine_requested, ref.vaccine_requested, true, true);
            vaccineSelect.add(newOpt);
        }

        syncInventoryBatches(ref.vaccine_requested);

        document.getElementById('vacc_dose').value = '1';
        document.getElementById('vacc_date').value = new Date().toISOString().split('T')[0];

        openModal('recordVaccinationModal');
    }

    function limitDoseInput(input) {
        input.value = String(input.value || '').replace(/\D/g, '').slice(0, 4);
    }

    async function saveVaccinationRecord(event) {
        event.preventDefault();
        const patientType = document.getElementById('vacc_patient_type')?.value || 'child';
        const referralId = document.getElementById('vacc_referral_id')?.value || '';
        const childId = document.getElementById('vacc_child')?.value || '';
        const patientId = document.getElementById('vacc_patient')?.value || '';
        const vaccine = document.getElementById('vacc_vaccine')?.value || '';
        const dose = document.getElementById('vacc_dose')?.value || '1';
        const dateAdmin = document.getElementById('vacc_date')?.value || '';
        const nextDue = document.getElementById('vacc_next_due')?.value || '';
        const adminBy = document.getElementById('vacc_admin')?.value || '';
        const center = document.getElementById('vacc_center')?.value || 'Caloocan Main Health Center';
        const batch = document.getElementById('vacc_batch')?.value || '';

        const screenTemp = document.getElementById('screen_temp')?.checked;
        const screenAllergy = document.getElementById('screen_allergy')?.checked;
        const screenConsent = document.getElementById('screen_consent')?.checked;
        if (!screenTemp || !screenAllergy || !screenConsent) {
            const msg = 'Please complete all 3 required DOH NIP Pre-Vaccination Screening Checklist items before recording.';
            if (window.ModalSystem && ModalSystem.toast && typeof ModalSystem.toast.warning === 'function') {
                ModalSystem.toast.warning(msg);
            } else {
                showToast(msg, 'warning');
            }
            return;
        }

        if (patientType === 'child' && !childId) {
            showToast('Please select a child.', 'warning');
            return;
        }
        if (patientType !== 'child' && !patientId) {
            showToast('Please select an adult or senior patient.', 'warning');
            return;
        }
        if (!vaccine) {
            showToast('Please select a vaccine.', 'warning');
            return;
        }
        if (!/^\d{1,4}$/.test(dose) || Number(dose) < 1 || Number(dose) > 9999) {
            showToast('Dose number must be between 1 and 9999.', 'warning');
            document.getElementById('vacc_dose').focus();
            return;
        }
        if (!batch) {
            showToast('Please select an active, non-expired vaccine batch.', 'warning');
            return;
        }
        const matchedBatchObj = INVENTORY_BATCHES.find(b => b.batch_number === batch);
        if (matchedBatchObj && (matchedBatchObj.is_expired || (matchedBatchObj.expiry_date && matchedBatchObj.expiry_date < TODAY_YMD))) {
            showToast('Selected batch is expired and cannot be administered.', 'danger');
            return;
        }
        if (matchedBatchObj && Number(matchedBatchObj.quantity) <= 0) {
            showToast('Selected batch has zero remaining stock.', 'danger');
            return;
        }

        const payload = {
            patient_type: patientType,
            vaccine: vaccine,
            dose: Number(dose),
            date_administered: dateAdmin || new Date().toISOString().split('T')[0],
            next_due_date: nextDue || null,
            administered_by: adminBy,
            health_center: center,
            batch_number: batch
        };

        if (patientType === 'child') {
            payload.child_id = Number(childId);
        } else {
            payload.patient_id = Number(patientId);
        }

        if (referralId) {
            payload.referral_id = Number(referralId);
        }

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '<?php echo $_SESSION['csrf_token'] ?? ''; ?>';
            const res = await fetch('<?php echo site_url('api/immunization.php?action=record'); ?>', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ ...payload, csrf_token: csrfToken })
            });
            const data = await res.json();
            if (data.success) {
                closeModal('recordVaccinationModal');
                const saved = data.record || data.data || { ...payload, id: Date.now() };
                if (saved.id) {
                    IMMUNIZATIONS[saved.id] = saved;
                    upsertVaccinationRow(saved);
                }
                showToast('Vaccination recorded successfully!', 'success');
                setTimeout(() => location.reload(), 1200);
            } else {
                showToast(data.message || 'Failed to record vaccination.', 'danger');
            }
        } catch (err) {
            console.error('Record vaccination error:', err);
            showToast('Error sending vaccination record to server.', 'danger');
        }
    }

    function upsertVaccinationRow(i) {
        if (!i || !i.id) return;
        const row = document.querySelector(`.vaccination-row[data-record-id="${i.id}"]`);
        if (row) {
            const statusColors = { completed: 'bg-emerald-100 text-emerald-700', pending: 'bg-amber-100 text-amber-700', missed: 'bg-rose-100 text-rose-700' };
            const childCell = row.children[0];
            const vaccineCell = row.children[1];
            const doseCell = row.children[2];
            const dateCell = row.children[3];
            const nextCell = row.children[4];
            const batchCell = row.children[5];
            const statusCell = row.children[6];
            if (childCell) {
                const nameEl = childCell.querySelector('.font-semibold');
                if (nameEl) nameEl.textContent = i.child_name || 'Unknown';
            }
            if (vaccineCell) vaccineCell.textContent = i.vaccine || '';
            if (doseCell) doseCell.textContent = `Dose ${i.dose ?? 1}`;
            if (dateCell) {
                const value = i.date ? new Date(i.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : 'Not administered';
                dateCell.innerHTML = value === 'Not administered' ? '<span class="text-slate-400 italic text-[11px]">Not administered</span>' : `<span class="font-medium text-slate-800">${value}</span>`;
            }
            if (nextCell) {
                const nextDue = i.next_due || '';
                nextCell.innerHTML = nextDue ? new Date(nextDue).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '<span class="text-slate-400">—</span>';
            }
            if (batchCell) {
                batchCell.innerHTML = i.batch_number ? i.batch_number : '<span class="text-slate-400 font-sans italic text-[11px]">—</span>';
            }
            if (statusCell) {
                const badge = statusCell.querySelector('span');
                const status = (i.status || 'pending').toLowerCase();
                if (badge) {
                    badge.className = `px-2 py-1 rounded-full text-xs font-semibold ${statusColors[status] || statusColors.pending}`;
                    badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                }
            }
            row.dataset.status = i.status || 'pending';
            row.dataset.date = i.date || '';
            row.dataset.nextDue = i.next_due || '';
            row.dataset.batch = i.batch_number || '';
            row.dataset.dose = i.dose || 1;
            row.classList.toggle('bg-rose-50/50', (i.status || '').toLowerCase() === 'missed');
            return;
        }

        const tbody = document.getElementById('vaccinationTableBody');
        if (!tbody) return;
        const tr = document.createElement('tr');
        tr.className = 'border-b border-slate-100 hover:bg-brand-light/40 transition-colors vaccination-row ' + ((i.status || '').toLowerCase() === 'missed' ? 'bg-rose-50/50' : '');
        tr.dataset.recordId = i.id;
        tr.dataset.status = i.status || 'pending';
        tr.dataset.date = i.date || '';
        tr.dataset.nextDue = i.next_due || '';
        tr.dataset.batch = i.batch_number || '';
        tr.dataset.dose = i.dose || 1;
        tr.innerHTML = `
            <td class="px-4 py-3"><div><p class="font-semibold text-slate-800 text-sm">${i.child_name || 'Unknown'}</p><p class="text-xs text-slate-400">${i.child_id || ''}</p></div></td>
            <td class="px-4 py-3 font-medium text-slate-700 text-xs">${i.vaccine || ''}</td>
            <td class="px-4 py-3 text-slate-600 text-xs">Dose ${i.dose ?? 1}</td>
            <td class="px-4 py-3 text-slate-600 text-xs"><span class="font-medium text-slate-800">${i.date ? new Date(i.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '<span class="text-slate-400 italic text-[11px]">Not administered</span>'}</span></td>
            <td class="px-4 py-3 text-slate-600 text-xs"><span class="${i.next_due ? 'text-slate-500' : 'text-slate-400'}">${i.next_due ? new Date(i.next_due).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '—'}</span></td>
            <td class="px-4 py-3 text-slate-500 text-xs font-mono">${i.batch_number ? i.batch_number : '<span class="text-slate-400 font-sans italic text-[11px]">—</span>'}</td>
            <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold ${((i.status || 'pending').toLowerCase() === 'completed' ? 'bg-emerald-100 text-emerald-700' : (i.status || 'pending').toLowerCase() === 'missed' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700')}">${(i.status || 'Pending').charAt(0).toUpperCase() + String(i.status || 'Pending').slice(1)}</span></td>
            <td class="px-4 py-3"><div class="flex items-center justify-center gap-1"><button onclick="viewImmunization(${i.id})" class="p-1.5 text-brand-medium hover:bg-brand-light rounded-lg transition" title="View"><i class="fa-solid fa-eye text-sm"></i></button></div></td>`;
        tbody.insertBefore(tr, tbody.firstChild);
    }

    // ============================================================
    // TOAST NOTIFICATIONS
    // ============================================================
    let toastTimer = null;

    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        const colors = {
            success: 'bg-brand-dark',
            danger: 'bg-rose-600',
            info: 'bg-blue-600',
            warning: 'bg-amber-600'
        };
        toast.className = 'fixed bottom-6 right-6 z-[60] px-4 py-3 rounded-lg shadow-lg text-sm font-semibold text-white flex items-center gap-2 ' + (colors[type] || colors.success);
        toast.querySelector('i').className = 'fa-solid fa-circle-check';
        document.getElementById('toastMessage').textContent = message;
        toast.classList.remove('hidden');

        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('hidden'), 4000);
    }

    // ============================================================
    // SEARCH & FILTER
    // ============================================================
    const searchInputEl = document.getElementById('searchVaccination');
    if (searchInputEl) {
        searchInputEl.addEventListener('input', function() {
            const clearBtn = document.getElementById('clearSearchBtn');
            if (clearBtn) {
                if (this.value) {
                    clearBtn.classList.remove('hidden');
                    clearBtn.classList.add('flex');
                } else {
                    clearBtn.classList.add('hidden');
                    clearBtn.classList.remove('flex');
                }
            }
            filterVaccinations();
        });
    }

    document.getElementById('filterStatus')?.addEventListener('change', filterVaccinations);
    document.getElementById('filterVaccine')?.addEventListener('change', filterVaccinations);

    function clearSearch() {
        const searchInput = document.getElementById('searchVaccination');
        if (searchInput) {
            searchInput.value = '';
            searchInput.focus();
        }
        const clearBtn = document.getElementById('clearSearchBtn');
        if (clearBtn) {
            clearBtn.classList.add('hidden');
            clearBtn.classList.remove('flex');
        }
        filterVaccinations();
    }

    // ============================================================
    // DYNAMIC PAGINATION & FILTERING ENGINE
    // ============================================================
    let currentPage = 1;
    const pageSize = 10;
    let filteredRows = [];

    function filterVaccinations() {
        const search = (document.getElementById('searchVaccination')?.value || '').trim().toLowerCase();
        const status = document.getElementById('filterStatus')?.value || '';
        const vaccine = (document.getElementById('filterVaccine')?.value || '').toLowerCase();

        const allRows = Array.from(document.querySelectorAll('.vaccination-row'));
        filteredRows = [];

        allRows.forEach(row => {
            const child = row.dataset.child || '';
            const childCode = row.dataset.childCode || '';
            const rowVaccine = row.dataset.vaccine || '';
            const rowStatus = row.dataset.status || '';
            const rowBatch = row.dataset.batch || '';
            const rowDose = String(row.dataset.dose || '');
            const doseFormatted = 'dose ' + rowDose;

            // Search matches child name, ID (e.g. CH-001, P-001), vaccine name, batch #, dose number or "dose 1"
            const matchesSearch = !search || 
                child.includes(search) || 
                childCode.includes(search) || 
                rowVaccine.includes(search) || 
                rowBatch.includes(search) || 
                rowDose === search || 
                doseFormatted.includes(search);

            const matchesStatus = !status || 
                (status === 'due_soon' ? isDueSoon(row) : rowStatus === status);
            const matchesVaccine = !vaccine || rowVaccine === vaccine;

            if (matchesSearch && matchesStatus && matchesVaccine) {
                filteredRows.push(row);
            }
        });

        const emptyState = document.getElementById('emptyState');
        if (emptyState) emptyState.style.display = filteredRows.length === 0 ? 'flex' : 'none';

        const paginationWrapper = document.getElementById('paginationWrapper');
        if (paginationWrapper) {
            paginationWrapper.style.display = filteredRows.length === 0 ? 'none' : 'flex';
        }

        currentPage = 1;
        renderPaginatedView();
    }

    function renderPaginatedView() {
        const total = filteredRows.length;
        const totalPages = Math.max(1, Math.ceil(total / pageSize));

        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIndex = (currentPage - 1) * pageSize;
        const endIndex = Math.min(startIndex + pageSize, total);

        // Hide all rows initially
        document.querySelectorAll('.vaccination-row').forEach(row => {
            row.style.display = 'none';
        });

        // Show only the slice of rows for the current active page
        for (let i = startIndex; i < endIndex; i++) {
            if (filteredRows[i]) {
                filteredRows[i].style.display = '';
            }
        }

        // Update pagination counter text
        const pageStartEl = document.getElementById('pageStart');
        const pageEndEl = document.getElementById('pageEnd');
        const pageTotalEl = document.getElementById('pageTotal');

        if (pageStartEl) pageStartEl.textContent = total === 0 ? 0 : (startIndex + 1);
        if (pageEndEl) pageEndEl.textContent = endIndex;
        if (pageTotalEl) pageTotalEl.textContent = total;

        // Render page numbers
        renderPaginationButtons(totalPages);
    }

    function renderPaginationButtons(totalPages) {
        const container = document.getElementById('paginationButtons');
        if (!container) return;
        container.innerHTML = '';

        if (totalPages <= 1) return;

        // Previous button
        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = `px-3 py-1.5 rounded-lg text-sm transition ${currentPage <= 1 ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 cursor-pointer'}`;
        prevBtn.innerHTML = '<i class="fa-solid fa-chevron-left text-xs"></i>';
        prevBtn.disabled = currentPage <= 1;
        prevBtn.onclick = () => goToPage(currentPage - 1);
        container.appendChild(prevBtn);

        // Calculate pages to show
        let pagesToShow = [];
        if (totalPages <= 7) {
            for (let i = 1; i <= totalPages; i++) pagesToShow.push(i);
        } else {
            if (currentPage <= 4) {
                pagesToShow = [1, 2, 3, 4, 5, '...', totalPages];
            } else if (currentPage >= totalPages - 3) {
                pagesToShow = [1, '...', totalPages - 4, totalPages - 3, totalPages - 2, totalPages - 1, totalPages];
            } else {
                pagesToShow = [1, '...', currentPage - 1, currentPage, currentPage + 1, '...', totalPages];
            }
        }

        pagesToShow.forEach(p => {
            if (p === '...') {
                const dots = document.createElement('span');
                dots.className = 'px-2 py-1.5 text-xs text-slate-400 font-semibold select-none';
                dots.textContent = '...';
                container.appendChild(dots);
            } else {
                const btn = document.createElement('button');
                btn.type = 'button';
                const isCurrent = p === currentPage;
                btn.className = `px-3 py-1.5 rounded-lg text-sm font-semibold transition cursor-pointer ${isCurrent ? 'bg-brand-dark text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100'}`;
                btn.textContent = p;
                btn.onclick = () => goToPage(p);
                container.appendChild(btn);
            }
        });

        // Next button
        const nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = `px-3 py-1.5 rounded-lg text-sm transition ${currentPage >= totalPages ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 cursor-pointer'}`;
        nextBtn.innerHTML = '<i class="fa-solid fa-chevron-right text-xs"></i>';
        nextBtn.disabled = currentPage >= totalPages;
        nextBtn.onclick = () => goToPage(currentPage + 1);
        container.appendChild(nextBtn);
    }

    function goToPage(page) {
        currentPage = page;
        renderPaginatedView();
        // Smoothly bring table into view if scrolled down
        const table = document.getElementById('vaccinationTable');
        if (table && window.scrollY > table.offsetTop) {
            table.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function isDueSoon(row) {
        if (!row.dataset.nextDue) return false;
        const dueDate = new Date(row.dataset.nextDue + 'T00:00:00');
        const daysLeft = (dueDate - new Date()) / 86400000;
        return daysLeft >= 0 && daysLeft <= 30;
    }

    function resetFilters() {
        const searchInput = document.getElementById('searchVaccination');
        if (searchInput) searchInput.value = '';
        const statusSelect = document.getElementById('filterStatus');
        if (statusSelect) statusSelect.value = '';
        const vaccineSelect = document.getElementById('filterVaccine');
        if (vaccineSelect) vaccineSelect.value = '';
        
        const clearBtn = document.getElementById('clearSearchBtn');
        if (clearBtn) {
            clearBtn.classList.add('hidden');
            clearBtn.classList.remove('flex');
        }

        filterVaccinations();
    }

    // ESC to close modals
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.fixed.inset-0:not(.hidden)').forEach(modal => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            });
        }
    });

    // ============================================================
    // BULK EXPORT TARGET CLIENT LIST (TCL)
    // ============================================================
    function exportImmunizationData(format) {
        const scope = document.querySelector('input[name="exportScope"]:checked')?.value || 'filtered';
        closeModal('exportImmunizationModal');

        if (scope === 'all') {
            const category = (typeof currentPatientCategory !== 'undefined') ? currentPatientCategory : 'all';
            const url = `../../api/immunization.php?action=export_tcl&format=${format}&category=${encodeURIComponent(category)}`;
            window.location.href = url;
            showToast('Generating full Target Client List export...', 'info');
            return;
        }

        const visibleRows = Array.from(document.querySelectorAll('#vaccinationTableBody tr.vaccination-row'))
            .filter(r => r.style.display !== 'none');

        if (!visibleRows || visibleRows.length === 0) {
            showToast('No records visible to export.', 'warning');
            return;
        }

        const headers = [
            'Patient Name',
            'Patient ID',
            'Vaccine',
            'Dose',
            'Date Administered',
            'Next Due Date',
            'Batch Number',
            'Status'
        ];

        const rows = visibleRows.map(r => {
            const cells = r.querySelectorAll('td');
            const nameEl = cells[0]?.querySelector('p.font-semibold');
            const codeEl = cells[0]?.querySelector('p.text-xs');
            const name = nameEl ? nameEl.textContent.trim() : (r.dataset.child || '');
            const code = codeEl ? codeEl.textContent.trim() : (r.dataset.childCode || '');
            const vaccine = cells[1]?.textContent.trim() || (r.dataset.vaccine || '');
            const dose = cells[2]?.textContent.trim() || ('Dose ' + (r.dataset.dose || '1'));
            const date = cells[3]?.textContent.trim() || (r.dataset.date || '');
            const nextDue = cells[4]?.textContent.trim().split('\n')[0].trim() || (r.dataset.nextDue || '');
            const batch = cells[5]?.textContent.trim() || (r.dataset.batch || '');
            const status = cells[6]?.textContent.trim() || (r.dataset.status || '');

            return [name, code, vaccine, dose, date, nextDue, batch, status];
        });

        const stamp = new Date().toISOString().slice(0, 10);
        const filename = `immunization_tcl_filtered_${stamp}`;

        if (format === 'csv' || format === 'excel') {
            const escapeCsv = value => `"${String(value ?? '').replace(/"/g, '""')}"`;
            const csv = [headers, ...rows].map(row => row.map(escapeCsv).join(',')).join('\n') + '\n';
            const mimeType = format === 'excel' ? 'application/vnd.ms-excel' : 'text/csv;charset=utf-8;';
            const ext = format === 'excel' ? 'xls' : 'csv';

            const blob = new Blob(['\uFEFF' + csv], { type: mimeType });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', `${filename}.${ext}`);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
            showToast(`Exported ${rows.length} immunization record(s) to ${ext.toUpperCase()} successfully!`, 'success');
        } else if (format === 'pdf') {
            const printWindow = window.open('', '_blank', 'width=950,height=750');
            if (!printWindow) {
                showToast('Please allow pop-ups to open the report document', 'warning');
                return;
            }
            const esc = str => String(str ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
            const tableRowsHtml = rows.map(r => `<tr>${r.map(val => `<td style="padding:6px 8px; border:1px solid #cbd5e1; font-size:11px;">${esc(val)}</td>`).join('')}</tr>`).join('');
            const headerHtml = headers.map(h => `<th style="padding:8px; background:#14807A; color:white; font-size:11px; text-align:left; border:1px solid #14807A;">${esc(h)}</th>`).join('');

            printWindow.document.write(`
                <!doctype html>
                <html>
                <head>
                    <meta charset="utf-8">
                    <title>Immunization Target Client List - ${stamp}</title>
                    <style>
                        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 24px; color: #1e293b; }
                        h2 { margin: 0 0 4px 0; color: #0B4F4A; }
                        p { margin: 0 0 16px 0; font-size: 12px; color: #64748b; }
                        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
                        @media print { body { margin: 0; } }
                    </style>
                </head>
                <body>
                    <h2>Caloocan Health Center — Immunization Target Client List</h2>
                    <p>Generated: ${new Date().toLocaleString()} | Filtered Records: ${rows.length}</p>
                    <table>
                        <thead><tr>${headerHtml}</tr></thead>
                        <tbody>${tableRowsHtml}</tbody>
                    </table>
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            setTimeout(() => {
                printWindow.print();
            }, 300);
            showToast(`Opened printable document with ${rows.length} records.`, 'info');
        }
    }

    // ============================================================
    // SET DEFAULT DATE
    // ============================================================
    document.addEventListener('DOMContentLoaded', function() {
        const dateInput = document.getElementById('vacc_date');
        if (dateInput) {
            dateInput.value = new Date().toISOString().split('T')[0];
        }
        // Set next due default to 1 month later
        const nextDue = document.getElementById('vacc_next_due');
        if (nextDue) {
            const date = new Date();
            date.setMonth(date.getMonth() + 1);
            nextDue.value = date.toISOString().split('T')[0];
        }
        // Initialize dynamic client-side pagination on page load
        filterVaccinations();

        // Deep linking for modal preview/testing
        const urlParams = new URLSearchParams(window.location.search);
        const modalToOpen = urlParams.get('modal');
        if (modalToOpen && typeof openModal === 'function') {
            setTimeout(() => openModal(modalToOpen), 50);
        }
    });
</script>

<?php include_once '../../includes/footer.php'; ?>