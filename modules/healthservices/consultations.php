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
requireDepartmentAccess('health center services');

require_once __DIR__ . '/../../app/Models/Patient.php';
require_once __DIR__ . '/../../app/Models/Employee.php';
require_once __DIR__ . '/../../app/Models/Consultation.php';
require_once __DIR__ . '/../../app/Models/Triage.php';
require_once __DIR__ . '/../../app/Controllers/ConsultationController.php';
require_once __DIR__ . '/../../app/helpers/HealthPolicy.php';

// Role check — nurses/midwives can record R3 independent services, doctors record full consultations
$_sessionRole = strtolower(trim($_SESSION['role_description'] ?? $_SESSION['role'] ?? ''));
$isNurse = str_contains($_sessionRole, 'nurse') || str_contains($_sessionRole, 'midwife');
$nurseMidwifeServices = HealthPolicy::nurseMidwifeServices();
$canCreateConsultation = !$isNurse || !empty($nurseMidwifeServices);

$patientModel = new Patient();
$dbPatients = [];
$patientsJsMap = [];
try {
    $dbPatients = $patientModel->all(['order' => 'first_name.asc']);
    foreach ($dbPatients as $p) {
        if (!isset($p['id'])) continue;
        $age = 0;
        if (!empty($p['birth_date'])) {
            try {
                $dob = new DateTime($p['birth_date']);
                $now = new DateTime();
                $age = $now->diff($dob)->y;
            } catch (Throwable $ex) {}
        }
        $conditions = 'None';
        if (!empty($p['medical_history'])) {
            $history = is_string($p['medical_history']) 
                ? json_decode($p['medical_history'], true) 
                : $p['medical_history'];
            $conditions = $history['conditions'] ?? 'None';
        }
        $patientsJsMap[$p['id']] = [
            'id' => (int)$p['id'],
            'patient_id' => $p['patient_id'] ?? "P-{$p['id']}",
            'first_name' => $p['first_name'] ?? '',
            'last_name' => $p['last_name'] ?? '',
            'gender' => $p['gender'] ?? 'Unspecified',
            'age' => $age,
            'blood_type' => $p['blood_type'] ?? 'N/A',
            'contact' => $p['contact'] ?? 'N/A',
            'email' => $p['email'] ?? 'N/A',
            'address' => $p['address'] ?? 'N/A',
            'barangay' => $p['barangay'] ?? 'N/A',
            'emergency_contact' => $p['emergency_contact'] ?? 'N/A',
            'registration_date' => $p['registration_date'] ?? 'N/A',
            'status' => $p['status'] ?? 'active',
            'allergies' => $p['allergies'] ?? 'None',
            'conditions' => $conditions
        ];
    }
} catch (Throwable $e) {
    error_log('Error loading patients: ' . $e->getMessage());
}
// Fetch Employees / Attending Healthcare Practitioners
$employeeModel = new Employee();
$dbEmployees = [];
$medicalStaff = []; // Attending Healthcare Providers / Practitioners
try {
    $rawEmployees = $employeeModel->all();
    foreach ($rawEmployees as $e) {
        $roleDesc = strtolower(trim($e['role_description'] ?? ''));
        $role = strtolower(trim($e['role'] ?? ''));
        $combinedRole = "$roleDesc $role";
        
        $name = trim($e['full_name'] ?? (($e['first_name'] ?? '') . ' ' . ($e['last_name'] ?? '')));
        if (empty($name)) $name = $e['name'] ?? $e['username'] ?? ("Employee #{$e['id']}");
        $cleanName = trim(preg_replace('/^(Dr\.|Doctor|Nutritionist|Dentist|Nurse)\s+/i', '', $name));

        // Format proper professional title
        if (str_contains($combinedRole, 'doctor') || str_contains($combinedRole, 'physician') || str_contains($combinedRole, 'general medicine') || str_contains($combinedRole, 'pediatrician')) {
            $formattedName = 'Dr. ' . $cleanName;
            $providerCategory = 'Doctor';
        } elseif (str_contains($combinedRole, 'dentist')) {
            $formattedName = 'Dr. ' . $cleanName . ' (Dentist)';
            $providerCategory = 'Dentist';
        } elseif (str_contains($combinedRole, 'health center director')) {
            $formattedName = 'Dr. ' . $cleanName . ' (Health Center Director)';
            $providerCategory = 'Director';
        } elseif (str_contains($combinedRole, 'nutrition') || str_contains($combinedRole, 'dietitian')) {
            $formattedName = 'Nutritionist ' . $cleanName;
            $providerCategory = 'Nutritionist';
        } elseif (str_contains($combinedRole, 'nurse') || str_contains($combinedRole, 'midwife')) {
            $formattedName = 'Nurse ' . $cleanName;
            $providerCategory = 'Nurse';
        } else {
            $formattedName = $cleanName;
            $providerCategory = 'Staff';
        }

        $e['full_name'] = $formattedName;
        $e['provider_category'] = $providerCategory;
        $dbEmployees[] = $e;

        // Attending Practitioners who can conduct consultations:
        // Doctors, Dentists, Health Center Directors, Nutritionists, Dietitians
        // EXCLUDE: System Administrators (Admins are administrative overseers, not medical doctors), IT, Clerks, Sanitation
        $isConsultingProvider = (
            str_contains($combinedRole, 'doctor') || 
            str_contains($combinedRole, 'physician') || 
            str_contains($combinedRole, 'dentist') || 
            str_contains($combinedRole, 'health center director') || 
            str_contains($combinedRole, 'nutrition') || 
            str_contains($combinedRole, 'dietitian')
        ) && !str_contains($combinedRole, 'system administrator') && !str_contains($combinedRole, 'sanitation');

        if ($isConsultingProvider) {
            $medicalStaff[] = $e;
        }
    }
} catch (Throwable $e) {
    error_log('Error loading employees: ' . $e->getMessage());
    $dbEmployees = [];
    $medicalStaff = [];
}

// Resolve logged in practitioner / employee ID
$sessionUserId = $_SESSION['user_id'] ?? null;
$sessionEmployeeId = $_SESSION['employee_id'] ?? null;
$sessionFullName = trim($_SESSION['full_name'] ?? ($_SESSION['name'] ?? ($_SESSION['username'] ?? '')));

$loggedInDoctorId = null;
$loggedInDoctorName = null;

foreach ($dbEmployees as $e) {
    $eId = (string)($e['id'] ?? '');
    $uId = (string)($e['user_id'] ?? '');
    $eName = trim($e['full_name'] ?? (($e['first_name'] ?? '') . ' ' . ($e['last_name'] ?? '')));
    $eUser = trim($e['username'] ?? '');

    if (
        ($sessionEmployeeId && (string)$sessionEmployeeId === $eId) ||
        ($sessionUserId && (string)$sessionUserId === $uId) ||
        (!empty($sessionFullName) && (stripos($eName, $sessionFullName) !== false || stripos($sessionFullName, $eName) !== false || stripos($sessionFullName, $eUser) !== false))
    ) {
        $loggedInDoctorId = (int)$e['id'];
        $loggedInDoctorName = $e['full_name'] ?? $eName;
        break;
    }
}

// Practitioner Scoping — Individual practitioners (Doctor, Dentist, Nutritionist) only see consultations performed by themselves
// System Administrators & Health Center Directors can oversee ALL consultations across all practitioners
$_sessionRoleDesc = strtolower(trim($_SESSION['role_description'] ?? $_SESSION['role'] ?? ''));
$isPractitionerRole = (
    str_contains($_sessionRoleDesc, 'doctor') || 
    str_contains($_sessionRoleDesc, 'physician') || 
    str_contains($_sessionRoleDesc, 'dentist') || 
    str_contains($_sessionRoleDesc, 'nutrition') || 
    str_contains($_sessionRoleDesc, 'dietitian') || 
    str_contains($_sessionRoleDesc, 'medical practitioner')
);
$isAdminRole = (
    str_contains($_sessionRoleDesc, 'admin') || 
    str_contains($_sessionRoleDesc, 'system administrator') || 
    str_contains($_sessionRoleDesc, 'director') || 
    str_contains($_sessionRoleDesc, 'health center director')
);
$isDoctorOnly = ($isPractitionerRole && !$isAdminRole);

// Fetch real consultations from database
$consultationModel = new Consultation();
$consultations = [];
$completedTodayPatientIds = [];
$completedAppointmentIds = [];
$todayDateStr = date('Y-m-d');

try {
    $rawConsultations = $consultationModel->all(['order' => 'date.desc,created_at.desc']);
    foreach ($rawConsultations as $rc) {
        $cDate = !empty($rc['date']) ? substr($rc['date'], 0, 10) : '';
        if ($cDate === $todayDateStr && !empty($rc['patient_id'])) {
            $completedTodayPatientIds[(int)$rc['patient_id']] = true;
        }
        if (!empty($rc['appointment_id'])) {
            $completedAppointmentIds[(string)$rc['appointment_id']] = true;
        }
    }
    
    $patientsMap = [];
    foreach ($dbPatients as $p) {
        if (isset($p['id'])) {
            $patientsMap[$p['id']] = $p;
        }
    }
    
    $employeesMap = [];
    foreach ($dbEmployees as $e) {
        if (isset($e['id'])) {
            $employeesMap[$e['id']] = $e;
        }
    }

    foreach ($rawConsultations as $c) {
        $cEmpId = (int)($c['employee_id'] ?? 0);
        if ($isDoctorOnly && $loggedInDoctorId && $cEmpId > 0 && $cEmpId !== (int)$loggedInDoctorId) {
            continue;
        }

        $patientId = $c['patient_id'] ?? null;
        $patient = $patientsMap[$patientId] ?? null;
        
        if ($patient) {
            $firstName = $patient['first_name'] ?? '';
            $lastName = $patient['last_name'] ?? '';
            $patientName = trim("$firstName $lastName");
            $patientCode = $patient['patient_id'] ?? "P-$patientId";
            
            $initials = '';
            if (!empty($firstName)) $initials .= strtoupper(substr($firstName, 0, 1));
            if (!empty($lastName)) $initials .= strtoupper(substr($lastName, 0, 1));
            $avatar = !empty($initials) ? $initials : 'PT';
        } else {
            $patientName = "Patient #{$patientId}";
            $patientCode = "P-{$patientId}";
            $avatar = "PT";
        }

        $employeeId = $c['employee_id'] ?? null;
        $employee = $employeesMap[$employeeId] ?? null;
        if ($employee) {
            $docFirst = $employee['first_name'] ?? '';
            $docLast = $employee['last_name'] ?? '';
            $docTitle = $employee['title'] ?? $employee['role'] ?? 'Dr.';
            $doctorName = trim("$docTitle $docFirst $docLast");
            if (empty(trim("$docFirst $docLast"))) {
                $doctorName = $employee['name'] ?? $employee['username'] ?? "Employee #{$employeeId}";
            }
        } else {
            // Default doctor fallback names based on ID or default
            $doctorNames = [
                1 => 'Dr. Elena Santos',
                2 => 'Dr. Miguel Reyes',
                3 => 'Dr. Ana Cruz'
            ];
            $doctorName = $doctorNames[$employeeId] ?? 'Dr. Elena Santos';
        }

        $vitalSigns = $c['vital_signs'] ?? null;
        if (is_string($vitalSigns)) {
            $decoded = json_decode($vitalSigns, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $vitalSigns = $decoded;
            }
        }

        $consultations[] = [
            'id' => (int)($c['id'] ?? 0),
            'consultation_id' => $c['consultation_id'] ?? '',
            'patient_id' => (int)($c['patient_id'] ?? 0),
            'patient_name' => $patientName,
            'patient_code' => $patientCode,
            'patient_avatar' => $avatar,
            'employee_id' => (int)($c['employee_id'] ?? 1),
            'doctor_name' => $doctorName,
            'appointment_id' => !empty($c['appointment_id']) ? (int)$c['appointment_id'] : null,
            'date' => $c['date'] ?? date('Y-m-d'),
            'time' => !empty($c['time']) ? substr($c['time'], 0, 8) : date('H:i:s'),
            'diagnosis' => $c['diagnosis'] ?? 'No diagnosis provided',
            'icd_code' => $c['icd_code'] ?? 'N/A',
            'symptoms' => $c['symptoms'] ?? '',
            'vital_signs' => $vitalSigns,
            'treatment_plan' => $c['treatment_plan'] ?? ($c['treatment'] ?? ''),
            'treatment' => $c['treatment_plan'] ?? ($c['treatment'] ?? ''),
            'notes' => $c['notes'] ?? '',
            'follow_up_date' => $c['follow_up_date'] ?? null,
            'follow_up' => $c['follow_up_date'] ?? null,
            'status' => $c['status'] ?? 'completed',
            'created_at' => $c['created_at'] ?? ''
        ];
    }
} catch (Throwable $e) {
    error_log("Error building consultations list: " . $e->getMessage());
}

// Fetch pending assessments sent from Check-in & Assessment intake
$triageModel = new Triage();
$pendingAssessments = [];
try {
    $rawTriage = $triageModel->all(['order' => 'created_at.desc']);
    foreach ($rawTriage as $t) {
        $st = strtolower($t['status'] ?? 'pending');
        if (in_array($st, ['sent_to_doctor', 'triaged', 'in_triage', 'waiting', 'pending'])) {
            $patientId = $t['patient_id'] ?? null;
            $patient = $patientsMap[$patientId] ?? null;
            
            if ($patient) {
                $firstName = $patient['first_name'] ?? '';
                $lastName = $patient['last_name'] ?? '';
                $patientName = trim("$firstName $lastName");
                $patientCode = $patient['patient_id'] ?? "P-$patientId";
                $dob = $patient['dob'] ?? null;
                $age = $dob ? (date('Y') - date('Y', strtotime($dob))) : ($t['age'] ?? 'N/A');
                $gender = $patient['gender'] ?? ($t['gender'] ?? 'N/A');
            } else {
                $patientName = "Patient #{$patientId}";
                $patientCode = "P-{$patientId}";
                $age = $t['age'] ?? 'N/A';
                $gender = $t['gender'] ?? 'N/A';
            }

            $vitals = $t['vital_signs'] ?? [];
            if (is_string($vitals)) {
                $decoded = json_decode($vitals, true);
                if (json_last_error() === JSON_ERROR_NONE) $vitals = $decoded;
            }

            $pendingAssessments[] = [
                'id' => (int)$t['id'],
                'triage_id' => $t['triage_id'] ?? ('TRG-' . $t['id']),
                'patient_id' => (int)$patientId,
                'patient_name' => $patientName,
                'patient_code' => $patientCode,
                'age' => $age,
                'gender' => $gender,
                'priority' => strtolower($t['priority'] ?? 'medium'),
                'chief_complaint' => $t['chief_complaint'] ?? 'No chief complaint recorded',
                'vitals' => [
                    'bp' => $vitals['blood_pressure'] ?? $vitals['bp'] ?? '120/80',
                    'temp' => $vitals['temperature'] ?? $vitals['temp'] ?? '36.5',
                    'hr' => $vitals['heart_rate'] ?? $vitals['hr'] ?? '75',
                    'weight' => $vitals['weight'] ?? '65',
                    'height' => $vitals['height'] ?? '165',
                    'spo2' => $vitals['oxygen_saturation'] ?? $vitals['spo2'] ?? '98',
                    'rr' => $vitals['respiratory_rate'] ?? $vitals['rr'] ?? '18'
                ],
                'notes' => $t['notes'] ?? $t['initial_assessment'] ?? '',
                'created_at' => $t['created_at'] ?? date('Y-m-d H:i:s')
            ];
        }
    }
} catch (Throwable $e) {
    error_log("Error building pending assessments: " . $e->getMessage());
}

$mapKeyedByPatientId = [];
$assessedPatientIds = [];
try {
    $allTriageList = $triageModel->all();
    foreach ($allTriageList as $tr) {
        $trPid = (int)($tr['patient_id'] ?? 0);
        if ($trPid > 0) {
            $assessedPatientIds[$trPid] = true;
        }
    }
} catch (Throwable $e) {}
foreach ($pendingAssessments as $pa) {
    if (!empty($pa['patient_id'])) {
        $pIdInt = (int)$pa['patient_id'];
        $mapKeyedByPatientId[$pIdInt] = $pa;
        $assessedPatientIds[$pIdInt] = true;
    }
}

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 9;
$offset = ($page - 1) * $limit;
$totalConsultations = count($consultations);
$totalPages = ceil($totalConsultations / $limit);
if ($totalPages < 1) $totalPages = 1;
$paginatedConsultations = array_slice($consultations, $offset, $limit);

$title = 'Consultations';

// Derived KPI stats
$servedStatuses = ['completed', 'consulted', 'follow_up', 'referred', 'in_consultation'];
$completedCount = count(array_filter($consultations, fn($c) => in_array(strtolower($c['status']), $servedStatuses)));
$referredCount = count(array_filter($consultations, fn($c) => strtolower($c['status']) === 'referred'));
$todayCount = count(array_filter($consultations, fn($c) => $c['date'] === date('Y-m-d')));
?>

<!-- ============================================================ -->
<!-- 2. HTML + PHP EMBEDDED + Tailwind CSS                       -->
<!-- ============================================================ -->
<div class="flex-1 px-6 pt-[26px] pb-20 mb-10 flex flex-col min-h-0 overflow-y-auto">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight"><?php echo $isDoctorOnly ? 'My Consultations' : 'Consultations'; ?></h2>
            <p class="text-sm text-slate-500 mt-0.5"><?php echo $isDoctorOnly ? 'View and manage medical consultations performed by you' : 'View and manage all patient consultations and medical notes'; ?></p>
        </div>
        <div class="flex gap-3">
            <?php if ($canCreateConsultation): ?>
            <button onclick="ModalSystem.open('addConsultationModal')"
                    class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition-colors text-sm font-semibold flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-plus text-xs"></i> New Consultation
            </button>
            <?php else: ?>
            <div class="flex items-center gap-2 px-4 py-2 bg-slate-100 text-slate-400 rounded-lg text-sm font-medium border border-slate-200" title="Only doctors and authorized staff can create consultations">
                <i class="fa-solid fa-lock text-xs"></i> View Only — Assessments are your module
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($isDoctorOnly): ?>
    <div class="mb-5 px-4 py-2.5 bg-blue-50/80 border border-blue-200/80 rounded-xl flex items-center justify-between text-xs text-blue-900 font-medium shadow-xs">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-user-doctor text-blue-600 text-sm"></i>
            <span><strong>Doctor Consultation View:</strong> Showing medical consultations performed by <strong><?php echo htmlspecialchars($loggedInDoctorName ?: 'your doctor account'); ?></strong> only.</span>
        </div>
        <span class="px-2.5 py-0.5 bg-blue-100 text-blue-800 rounded-full text-[10px] font-extrabold">My Consultations Only</span>
    </div>
    <?php endif; ?>

    <!-- MODERN KPI CARDS -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <!-- Card 1: Total Consultations -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-blue-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                        <i class="fa-solid fa-stethoscope text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-slate-900" id="kpiTotalConsultations"><?php echo $totalConsultations; ?></p>
                        <p class="text-xs font-medium text-slate-500">Total Consultations</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-stethoscope mr-1" aria-hidden="true"></i>All records</span>
                    <span class="text-[10px] text-slate-400"><?php echo $completedCount; ?> completed</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Completed -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-emerald-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-emerald-200">
                        <i class="fa-solid fa-check-circle text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-emerald-600" id="kpiCompletedConsultations"><?php echo $completedCount; ?></p>
                        <p class="text-xs font-medium text-slate-500">Completed</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>Completed</span>
                    <span class="text-[10px] text-slate-400">Finished cases</span>
                </div>
            </div>
        </div>

        <!-- Card 3: Referred -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-amber-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-amber-200">
                        <i class="fa-solid fa-arrow-right-from-bracket text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-amber-600" id="kpiReferredConsultations"><?php echo $referredCount; ?></p>
                        <p class="text-xs font-medium text-slate-500">Referred Cases</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-amber-100 text-amber-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-arrow-up-right-from-square mr-1" aria-hidden="true"></i>Referred</span>
                    <span class="text-[10px] text-slate-400">Transferred care</span>
                </div>
            </div>
        </div>

        <!-- Card 4: Today's Consultations -->
        <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-lg transition group">
            <div class="absolute -top-12 -right-12 w-24 h-24 bg-sky-100 rounded-full opacity-50 group-hover:scale-110 transition"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-gradient-to-br from-sky-500 to-sky-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-sky-200">
                        <i class="fa-solid fa-calendar-day text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-sky-600" id="kpiTodayConsultations"><?php echo $todayCount; ?></p>
                        <p class="text-xs font-medium text-slate-500">Today's Consultations</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-sky-100 text-sky-700 rounded-full text-[10px] font-bold"><i class="fa-solid fa-calendar-day mr-1" aria-hidden="true"></i>Today</span>
                    <span class="text-[10px] text-slate-400"><?php echo date('F d, Y'); ?></span>
                </div>
            </div>
        </div>
    </div>



    <!-- Assessed Patients Waiting for Doctor Queue -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 mb-6 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <h3 class="font-bold text-slate-800 text-sm">Patients Ready for Consultation (Assessed by Nurse)</h3>
                <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-full text-xs font-semibold"><?php echo count($pendingAssessments); ?> waiting</span>
            </div>
            <p class="text-xs text-slate-400">Nurse Intake &amp; Assessment Complete</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-semibold border-b border-slate-100 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="px-4 py-3">Triage ID</th>
                        <th class="px-4 py-3">Patient</th>
                        <th class="px-4 py-3">Age / Sex</th>
                        <th class="px-4 py-3">Vitals (BP, Temp, HR, Wt/Ht)</th>
                        <th class="px-4 py-3">Chief Complaint</th>
                        <th class="px-4 py-3">Priority</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($pendingAssessments)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-slate-400">
                                <i class="fa-solid fa-clipboard-check text-slate-300 text-lg mb-1 block"></i>
                                No assessed patients waiting.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pendingAssessments as $pa): 
                            $paJson = htmlspecialchars(json_encode($pa), ENT_QUOTES, 'UTF-8');
                            $vitalsStr = ($pa['vitals']['bp'] ?: '—') . ' mmHg | ' . ($pa['vitals']['temp'] ? $pa['vitals']['temp'] . '°C' : '—') . ' | ' . ($pa['vitals']['hr'] ? $pa['vitals']['hr'] . ' bpm' : '—') . ' | ' . ($pa['vitals']['weight'] ? $pa['vitals']['weight'] . 'kg' : '—') . '/' . ($pa['vitals']['height'] ? $pa['vitals']['height'] . 'cm' : '—');
                            $priorityClass = match(strtolower($pa['priority'] ?? '')) {
                                'urgent', 'high', 'emergency' => 'bg-rose-100 text-rose-800',
                                'priority' => 'bg-amber-100 text-amber-800',
                                default => 'bg-emerald-100 text-emerald-800'
                            };
                        ?>
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 py-3 font-mono font-semibold text-slate-700"><?php echo htmlspecialchars($pa['triage_id'] ?? '—'); ?></td>
                            <td class="px-4 py-3">
                                <p class="font-bold text-slate-800"><?php echo htmlspecialchars($pa['patient_name'] ?? '—'); ?></p>
                                <p class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($pa['patient_code'] ?? '—'); ?></p>
                            </td>
                            <td class="px-4 py-3 text-slate-600"><?php echo htmlspecialchars((string)($pa['age'] ?? '—')); ?> / <?php echo htmlspecialchars(ucfirst((string)($pa['gender'] ?? '—'))); ?></td>
                            <td class="px-4 py-3 text-slate-600 font-mono text-[11px]"><?php echo htmlspecialchars($vitalsStr); ?></td>
                            <td class="px-4 py-3 text-slate-700 max-w-xs truncate" title="<?php echo htmlspecialchars($pa['chief_complaint'] ?? ''); ?>"><?php echo htmlspecialchars($pa['chief_complaint'] ?? '—'); ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?php echo $priorityClass; ?>"><?php echo htmlspecialchars($pa['priority'] ?? 'Standard'); ?></span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <?php if ($canCreateConsultation): ?>
                                <button type="button" onclick='startConsultationFromTriage(<?php echo $paJson; ?>)' class="px-3 py-1.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-semibold text-xs inline-flex items-center gap-1.5 shadow-xs">
                                    <i class="fa-solid fa-stethoscope text-[11px]"></i> Start Consultation
                                </button>
                                <?php else: ?>
                                <span class="text-slate-400 italic text-xs">Awaiting Doctor</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Search & Filters -->
    <div class="bg-white rounded-xl shadow-xs p-4 border border-slate-200 mb-6">
        <div class="flex flex-col gap-3">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1 relative">
                    <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input type="text" id="searchConsultation" placeholder="Search by patient name, consultation ID, diagnosis, or ICD code..." class="w-full pl-9 pr-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm transition">
                </div>
                <div class="flex gap-2 flex-wrap">
                    <select id="filterStatus" class="px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm bg-white"><option value="">All Status</option><option value="in_progress">in progress</option><option value="completed">Completed</option><option value="referred">Referred</option></select>
                    <select id="filterDoctor" class="px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none text-sm bg-white">
    <option value="">All Doctors</option>
    <?php foreach ($medicalStaff as $doc): 
        $docName = $doc['full_name'] ?? trim(($doc['first_name'] ?? '') . ' ' . ($doc['last_name'] ?? ''));
        if (empty($docName)) $docName = $doc['name'] ?? $doc['username'] ?? "Employee #{$doc['id']}";
    ?>
        <option value="<?php echo htmlspecialchars(strtolower($docName)); ?>"><?php echo htmlspecialchars($docName); ?></option>
    <?php endforeach; ?>
</select>
                    <button onclick="resetFilters()" title="Reset filters" class="px-3 py-2 bg-slate-100 text-slate-500 rounded-lg hover:bg-slate-200 hover:text-slate-700 transition-colors text-sm"><i class="fa-solid fa-rotate-right"></i></button>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide mr-1">Consultation Date:</span>
                <button onclick="setDateFilter('today')" class="date-filter-btn px-3 py-1.5 text-xs rounded-lg border border-slate-200 text-slate-600 hover:bg-brand-light/40 hover:border-brand-medium transition-all"><i class="fa-solid fa-calendar-day mr-1"></i> Today</button>
                <button onclick="setDateFilter('week')" class="date-filter-btn px-3 py-1.5 text-xs rounded-lg border border-slate-200 text-slate-600 hover:bg-brand-light/40 hover:border-brand-medium transition-all"><i class="fa-solid fa-calendar-week mr-1"></i> This Week</button>
                <button onclick="setDateFilter('month')" class="date-filter-btn px-3 py-1.5 text-xs rounded-lg border border-slate-200 text-slate-600 hover:bg-brand-light/40 hover:border-brand-medium transition-all"><i class="fa-solid fa-calendar mr-1"></i> This Month</button>   
                <button onclick="setDateFilter('all')" class="date-filter-btn px-3 py-1.5 text-xs rounded-lg border border-slate-200 text-slate-400 hover:bg-slate-100 transition-all"><i class="fa-solid fa-times mr-1"></i> All</button>
                <span id="activeDateFilter" class="text-xs text-brand-medium font-semibold hidden"><i class="fa-solid fa-filter mr-1"></i> <span id="activeDateFilterLabel">Today</span></span>
            </div>
        </div>
    </div>

    <!-- Consultations Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="consultationGrid">
        <?php if (empty($paginatedConsultations)): ?>
            <div class="col-span-full bg-white rounded-2xl p-12 text-center border border-slate-200 shadow-xs">
                <div class="w-16 h-16 bg-brand-light rounded-full flex items-center justify-center mx-auto mb-4 text-brand-medium text-2xl"><i class="fa-solid fa-stethoscope"></i></div>
                <h3 class="text-lg font-bold text-slate-800">No consultations recorded yet</h3>
                <?php if ($canCreateConsultation): ?>
                <p class="text-sm text-slate-500 mt-1 max-w-md mx-auto">Click "New Consultation" above to create your first patient consultation record.</p>
                <button onclick="ModalSystem.open('addConsultationModal')" class="mt-4 px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium text-sm font-semibold inline-flex items-center gap-2"><i class="fa-solid fa-plus text-xs"></i> New Consultation</button>
                <?php else: ?>
                <p class="text-sm text-slate-500 mt-1 max-w-md mx-auto">Consultations are recorded by doctors. Your role allows you to perform <strong>patient assessments</strong> only.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($paginatedConsultations as $c): ?>
            <div class="consultation-card bg-white rounded-xl shadow-xs border border-slate-200 p-4 hover:shadow-md transition-all duration-200 flex flex-col justify-between"
                 data-id="<?php echo $c['id']; ?>"
                 data-patient="<?php echo htmlspecialchars(strtolower($c['patient_code'])); ?>"
                 data-doctor="<?php echo htmlspecialchars(strtolower($c['doctor_name'])); ?>"
                 data-diagnosis="<?php echo htmlspecialchars(strtolower($c['diagnosis'])); ?>"
                 data-icd="<?php echo htmlspecialchars(strtolower($c['icd_code'])); ?>"
                 data-status="<?php echo htmlspecialchars($c['status']); ?>"
                 data-date="<?php echo htmlspecialchars($c['date']); ?>">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-full bg-brand-light border border-brand-border flex items-center justify-center text-brand-dark font-bold text-xs flex-shrink-0"><?php echo htmlspecialchars($c['patient_avatar']); ?></div>
                            <div>
                                <button type="button" onclick="openPatientProfile(<?php echo $c['patient_id']; ?>)" class="text-left group block">
                                    <p class="font-semibold text-slate-800 text-sm line-clamp-1 group-hover:text-brand-medium transition maskable" data-real="<?php echo htmlspecialchars($c['patient_name']); ?>" data-masked="<?php echo htmlspecialchars(maskName($c['patient_name'])); ?>"><?php echo htmlspecialchars(maskName($c['patient_name'])); ?></p>
                                </button>
                                <p class="text-xs text-slate-400 font-mono"><?php echo htmlspecialchars($c['consultation_id']); ?></p>
                            </div>
                        </div>
                        <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo strtolower($c['status']) === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'; ?>"><?php echo htmlspecialchars(ucfirst($c['status'])); ?></span>
                    </div>
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Doctor / Staff</span>
                            <span class="text-slate-800 font-medium"><?php echo htmlspecialchars($c['doctor_name']); ?></span>
                        </div>
                        <div class="flex justify-between"><span class="text-slate-500">Date & Time</span><span class="text-slate-800"><?php echo format_ph_datetime($c['date'], 'M d, Y') . ' ' . format_ph_datetime($c['time'], 'h:i A'); ?></span></div>
                        <div class="flex justify-between"><span class="text-slate-500">ICD-10 Code</span><span class="text-slate-800 font-mono font-bold"><?php echo htmlspecialchars($c['icd_code']); ?></span></div>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-slate-100"><p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Diagnosis</p><p class="text-xs text-slate-800 font-semibold line-clamp-1 mt-0.5"><?php echo htmlspecialchars($c['diagnosis']); ?></p></div>
                    <div class="mt-2"><p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Treatment Plan</p><p class="text-xs text-slate-600 line-clamp-2 mt-0.5"><?php echo htmlspecialchars($c['treatment_plan'] ?: 'None recorded'); ?></p></div>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button onclick="viewConsultation(<?php echo $c['id']; ?>)" class="px-2 py-1 text-xs font-semibold text-brand-medium hover:bg-brand-light rounded-lg transition" title="View Details"><i class="fa-solid fa-eye mr-1"></i> View</button>
                        <button onclick="editConsultation(<?php echo $c['id']; ?>)" class="px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition" title="Edit Record"><i class="fa-solid fa-pen mr-1"></i> Edit</button>
                        <?php if (strtolower($c['status'] ?? '') !== 'completed' && strtolower($c['status'] ?? '') !== 'cancelled'): ?>
                        <button onclick="cancelConsultation(<?php echo $c['id']; ?>)" class="px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg transition" title="Cancel Record"><i class="fa-solid fa-ban mr-1"></i> Cancel</button>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center gap-1 flex-wrap">
                        <button onclick="openPatientProfile(<?php echo $c['patient_id']; ?>)" class="p-1.5 text-indigo-600 hover:bg-indigo-50 rounded-lg transition" title="View Patient Profile"><i class="fa-solid fa-address-card text-xs"></i></button>
                        <button onclick="issuePrescription(<?php echo $c['patient_id']; ?>, <?php echo $c['id']; ?>)" class="p-1.5 text-teal-600 hover:bg-teal-50 rounded-lg transition" title="Issue Prescription (Optional)"><i class="fa-solid fa-pills text-xs"></i></button>
                        <?php if (strtolower($c['status'] ?? '') !== 'completed'): ?>
                        <button onclick="createReferral(<?php echo $c['patient_id']; ?>, <?php echo $c['id']; ?>)" class="p-1.5 text-amber-600 hover:bg-amber-50 rounded-lg transition" title="Create Referral (Optional)"><i class="fa-solid fa-arrow-right-from-bracket text-xs"></i></button>
                        <?php endif; ?>
                        <button onclick="scheduleFollowUp(<?php echo $c['patient_id']; ?>, <?php echo $c['id']; ?>)" class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Schedule Follow-up"><i class="fa-solid fa-calendar-plus text-xs"></i></button>
                        <button onclick="openMedicalRecord(<?php echo $c['patient_id']; ?>)" class="p-1.5 text-purple-600 hover:bg-purple-50 rounded-lg transition" title="Medical Record Archive"><i class="fa-solid fa-folder-open text-xs"></i></button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div id="emptyState" class="hidden flex-col items-center justify-center py-14 text-center"><div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center mb-3"><i class="fa-solid fa-stethoscope text-slate-400"></i></div><p class="text-sm font-semibold text-slate-600">No consultations match your search or filter</p><p class="text-xs text-slate-400 mt-1">Try clearing or adjusting your search criteria</p><button onclick="resetFilters()" class="mt-3 text-xs font-semibold text-brand-medium hover:text-brand-dark">Clear filters</button></div>

    <?php if ($totalConsultations > 0): ?>
    <div class="mt-6 px-4 py-3 border-t border-slate-200 flex flex-col sm:flex-row justify-between items-center gap-3 bg-white rounded-xl shadow-xs border border-slate-200"><p class="text-xs text-slate-500">Showing <span class="font-semibold text-slate-700"><?php echo min($offset + 1, $totalConsultations); ?></span> to <span class="font-semibold text-slate-700"><?php echo min($offset + $limit, $totalConsultations); ?></span> of <span class="font-semibold text-slate-700"><?php echo $totalConsultations; ?></span> consultations</p><div class="flex gap-1"><button onclick="changePage(<?php echo $page - 1; ?>)" class="px-3 py-1.5 rounded-lg text-sm <?php echo $page <= 1 ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100'; ?>" <?php echo $page <= 1 ? 'disabled' : ''; ?>><i class="fa-solid fa-chevron-left text-xs"></i></button><?php for ($i = 1; $i <= $totalPages; $i++): ?><button onclick="changePage(<?php echo $i; ?>)" class="px-3 py-1.5 rounded-lg text-sm font-medium <?php echo $i === $page ? 'bg-brand-dark text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100'; ?>"><?php echo $i; ?></button><?php endfor; ?><button onclick="changePage(<?php echo $page + 1; ?>)" class="px-3 py-1.5 rounded-lg text-sm <?php echo $page >= $totalPages ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100'; ?>" <?php echo $page >= $totalPages ? 'disabled' : ''; ?>><i class="fa-solid fa-chevron-right text-xs"></i></button></div></div>
    <?php endif; ?>
</div>

<!-- VIEW CONSULTATION MODAL -->
<div id="viewConsultationModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4"><div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl max-h-[90vh] overflow-y-auto"><div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl z-10"><h3 class="font-bold text-slate-900 flex items-center gap-2"><i class="fa-solid fa-notes-medical text-brand-medium"></i> Consultation Details</h3><button onclick="ModalSystem.close('viewConsultationModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition"><i class="fa-solid fa-xmark"></i></button></div><div id="consultationDetailsContent" class="p-6"><div class="flex items-center justify-center py-10 text-slate-400 text-sm"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading consultation details...</div></div></div></div>

<!-- PATIENT PROFILE MODAL IN CONSULTATIONS -->
<div id="consultationPatientProfileModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl z-10">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-address-card text-brand-medium"></i> Patient Profile Overview
            </h3>
            <button onclick="ModalSystem.close('consultationPatientProfileModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div id="consultationPatientProfileContent" class="p-6">
            <div class="flex items-center justify-center py-10 text-slate-400 text-sm"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading profile...</div>
        </div>
    </div>
</div>

<!-- ADD CONSULTATION MODAL -->
<?php if ($canCreateConsultation): ?>
<div id="addConsultationModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4"><div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl max-h-[90vh] overflow-y-auto"><div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl z-10"><h3 class="font-bold text-slate-900 flex items-center gap-2"><i class="fa-solid fa-stethoscope text-brand-medium"></i> Doctor Consultation Record</h3><button onclick="ModalSystem.close('addConsultationModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition"><i class="fa-solid fa-xmark"></i></button></div>
<form id="addConsultationForm" class="p-6 space-y-4">
<input type="hidden" id="add_appointment_id" value="">
<input type="hidden" id="add_triage_id" value="">

<!-- RECORDED ASSESSMENT VITALS CARD (PRE-LOADED FROM CHECK-IN & ASSESSMENT) -->
<div id="assessmentVitalsCard" class="hidden p-4 bg-teal-50 border border-teal-200 rounded-xl">
    <div class="flex items-center justify-between mb-2">
        <h4 class="text-xs font-bold text-teal-900 uppercase tracking-wider flex items-center gap-1.5">
            <i class="fa-solid fa-heart-pulse text-teal-600"></i> Recorded Patient Check-in & Assessment Vitals
        </h4>
        <span id="assessment_time_badge" class="text-[10px] font-semibold text-teal-700 bg-teal-100 px-2 py-0.5 rounded-full">Pre-loaded Intake Vitals</span>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs text-slate-700 mb-2">
        <div class="bg-white p-2 rounded-lg border border-teal-100"><span class="text-slate-400 block text-[10px]">Blood Pressure</span><strong id="vitals_bp_display" class="text-slate-900 font-mono text-xs">-</strong></div>
        <div class="bg-white p-2 rounded-lg border border-teal-100"><span class="text-slate-400 block text-[10px]">Temperature</span><strong id="vitals_temp_display" class="text-slate-900 text-xs">-</strong></div>
        <div class="bg-white p-2 rounded-lg border border-teal-100"><span class="text-slate-400 block text-[10px]">Heart Rate</span><strong id="vitals_hr_display" class="text-slate-900 text-xs">-</strong></div>
        <div class="bg-white p-2 rounded-lg border border-teal-100"><span class="text-slate-400 block text-[10px]">Weight / Height</span><strong id="vitals_weight_display" class="text-slate-900 text-xs">-</strong></div>
    </div>
    <div class="bg-white p-2.5 rounded-lg border border-teal-100 text-xs">
        <span class="text-slate-400 block text-[10px] font-bold uppercase">Chief Complaint</span>
        <p id="vitals_complaint_display" class="text-slate-800 font-medium text-xs mt-0.5">-</p>
    </div>
</div>

<!-- REAL-TIME SURVEILLANCE & BARANGAY ACTIVE DISEASE NOTICE -->
<div id="add_surveillance_barangay_alert" class="hidden p-3.5 rounded-xl border flex items-start gap-3 text-xs transition"></div>

<!-- DUPLICATE CONSULTATION WARNING BANNER -->
<div id="add_duplicate_consultation_alert" class="hidden p-3.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-xs font-bold flex items-center gap-2.5 mb-3">
    <i class="fa-solid fa-lock text-rose-600 text-lg flex-shrink-0"></i>
    <div>
        <p class="font-extrabold text-rose-900 text-xs">Consultation Already Completed Today</p>
        <p class="text-[11px] text-rose-700 font-medium mt-0.5">A consultation has already been recorded for this patient/appointment today. Further submission is disabled to prevent duplicate data.</p>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
<div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Patient <span class="text-rose-500">*</span></label><select id="add_patient_id" onchange="checkPatientSurveillanceSignals(this.value); checkDuplicateConsultation(this.value);" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"><option value="">Select Patient</option><?php foreach ($dbPatients as $p): $pId = (int)$p['id']; $isCompletedToday = !empty($completedTodayPatientIds[$pId]); $hasAssessment = !empty($assessedPatientIds[$pId]); $isDisabled = $isCompletedToday || !$hasAssessment; $suffix = $isCompletedToday ? ' — [CONSULTATION COMPLETED TODAY]' : (!$hasAssessment ? ' — [Requires Nurse Assessment First]' : ''); ?><option value="<?php echo $p['id']; ?>" <?php echo $isDisabled ? 'disabled class="bg-slate-100 text-slate-400 font-semibold"' : ''; ?>><?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?> (<?php echo htmlspecialchars($p['patient_id'] ?? "P-{$p['id']}"); ?>)<?php echo $suffix; ?></option><?php endforeach; ?></select></div>
<div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Attending Doctor / Staff <span class="text-rose-500">*</span></label><select id="add_employee_id" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"><option value="">Select Doctor / Staff</option><?php foreach ($medicalStaff as $e): $displayName = $e['full_name'] ?? $e['name'] ?? "Employee #{$e['id']}"; $isSelected = ($loggedInDoctorId && (int)$e['id'] === (int)$loggedInDoctorId); ?><option value="<?php echo $e['id']; ?>" <?php echo $isSelected ? 'selected' : ''; ?>><?php echo htmlspecialchars($displayName); ?> (<?php echo htmlspecialchars($e['role_description'] ?? 'Doctor'); ?>)</option><?php endforeach; ?></select></div>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4"><div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Date <span class="text-rose-500">*</span></label><input type="date" id="add_date" value="<?php echo date('Y-m-d'); ?>" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></div><div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Time <span class="text-rose-500">*</span></label><input type="time" id="add_time" value="<?php echo date('H:i'); ?>" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></div></div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Chief Complaints / Symptoms</label><input type="text" id="add_symptoms" oninput="checkDiagnosisSurveillanceKeyword(document.getElementById('add_diagnosis').value)" placeholder="e.g., Fever, persistent cough, headache" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Diagnosis <span class="text-rose-500">*</span></label>
        <input type="text" id="add_diagnosis" oninput="checkDiagnosisSurveillanceKeyword(this.value)" required placeholder="Primary diagnosis (e.g. Dengue, Influenza, Hypertension)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none">
        <div id="add_surveillance_diagnosis_badge" class="hidden mt-1.5 p-2 rounded-lg bg-teal-50 border border-teal-200 text-teal-800 text-[11px] font-medium flex items-center gap-1.5">
            <i class="fa-solid fa-shield-virus text-teal-600"></i>
            <span id="add_surveillance_diagnosis_text"></span>
        </div>
    </div>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">ICD-10 Code</label>
        <div class="flex gap-2">
            <input type="text" id="add_icd_code" placeholder="e.g., J06.9, I10" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none font-mono uppercase">
            <button type="button" onclick="suggestIcdCode()" class="px-3 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg text-xs font-bold transition flex items-center gap-1.5 shrink-0" title="Suggest ICD-10 code based on diagnosis">
                <i class="fa-solid fa-wand-magic-sparkles text-indigo-500"></i> AI Suggest
            </button>
        </div>
    </div>
    <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Status</label><select id="add_status" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"><option value="completed">Completed</option><option value="in_progress">In Progress</option><option value="referred">Referred</option><option value="follow_up">Follow-up Needed</option></select></div>
</div>
<div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Treatment Plan & Clinical Notes</label><textarea id="add_treatment_plan" rows="2" placeholder="Medications prescribed, rest, lab tests ordered..." class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></textarea></div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4"><div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Follow-up Date</label><input type="date" id="add_follow_up_date" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></div><div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Clinical Notes</label><input type="text" id="add_notes" placeholder="Additional doctor observations" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></div></div>

<!-- ACTION TRIGGERS FOR PRESCRIPTION, REFERRAL & IMMUNIZATION -->
<div class="pt-3 border-t border-slate-100 flex flex-col gap-2 text-xs font-semibold text-slate-700 bg-slate-50/70 p-3 rounded-xl">
    <div class="flex flex-wrap gap-4">
        <label class="flex items-center gap-2 cursor-pointer hover:text-brand-dark transition">
            <input type="checkbox" id="add_create_prescription" class="w-4 h-4 text-brand-medium rounded border-slate-300 focus:ring-brand-medium">
            <span><i class="fa-solid fa-pills text-teal-600 mr-1"></i> Issue Prescription</span>
        </label>
        <label class="flex items-center gap-2 cursor-pointer hover:text-brand-dark transition">
            <input type="checkbox" id="add_create_referral" class="w-4 h-4 text-brand-medium rounded border-slate-300 focus:ring-brand-medium">
            <span><i class="fa-solid fa-arrow-right-from-bracket text-amber-600 mr-1"></i> Hospital / Clinic Referral</span>
        </label>
        <label class="flex items-center gap-2 cursor-pointer hover:text-brand-dark transition">
            <input type="checkbox" id="add_create_immunization_referral" class="w-4 h-4 text-brand-medium rounded border-slate-300 focus:ring-brand-medium" onchange="document.getElementById('immunization_referral_fields').classList.toggle('hidden', !this.checked)">
            <span><i class="fa-solid fa-syringe text-indigo-600 mr-1"></i> Refer for Immunization</span>
        </label>
    </div>
    <div id="immunization_referral_fields" class="hidden mt-2 pt-2 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-2">
        <div>
            <label class="block text-[11px] font-medium text-slate-500 mb-1">Recommended Vaccine</label>
            <select id="add_referral_vaccine" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-brand-medium/40 outline-none">
                <option value="Influenza (Flu Shot)">Influenza (Flu Shot)</option>
                <option value="Pneumococcal Conjugate (PCV13 / PPSV23)">Pneumococcal Conjugate (PCV13 / PPSV23 - Senior)</option>
                <option value="Tetanus Toxoid / Tdap">Tetanus Toxoid / Tdap (Adult / Maternal)</option>
                <option value="Hepatitis B (Adult)">Hepatitis B (Adult)</option>
                <option value="Human Papillomavirus (HPV)">Human Papillomavirus (HPV)</option>
                <option value="Rabies Post-Exposure (PEP)">Rabies Post-Exposure (PEP)</option>
                <option value="EPI Pediatric Schedule (Infant)">EPI Pediatric Schedule (Infant)</option>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-medium text-slate-500 mb-1">Urgency</label>
            <select id="add_referral_urgency" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-brand-medium/40 outline-none">
                <option value="routine">Routine</option>
                <option value="priority">Priority</option>
                <option value="urgent">Urgent</option>
            </select>
        </div>
    </div>
</div>

<div class="flex justify-end gap-2 pt-3 border-t border-slate-100"><button type="button" onclick="ModalSystem.close('addConsultationModal')" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">Cancel</button><button type="submit" id="submitAddBtn" class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold flex items-center gap-1.5"><i class="fa-solid fa-check"></i> Save Consultation</button></div>
</form></div></div>
<?php endif; // $canCreateConsultation ?>

<!-- EDIT CONSULTATION MODAL -->
<div id="editConsultationModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 items-center justify-center p-4"><div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl max-h-[90vh] overflow-y-auto"><div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 sticky top-0 bg-white rounded-t-2xl z-10"><h3 class="font-bold text-slate-900 flex items-center gap-2"><i class="fa-solid fa-pen-to-square text-brand-medium"></i> Edit Consultation</h3><button onclick="ModalSystem.close('editConsultationModal')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition"><i class="fa-solid fa-xmark"></i></button></div>
<!-- FIXED: Removed onsubmit -->
<form id="editConsultationForm" class="p-6 space-y-4">
<input type="hidden" id="edit_id"><input type="hidden" id="edit_appointment_id" value="">
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4"><div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Patient</label><input type="text" id="edit_patient_name" readonly class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-lg text-sm text-slate-700 outline-none font-semibold cursor-not-allowed"><input type="hidden" id="edit_patient_id"></div><div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Attending Doctor / Staff</label><select id="edit_employee_id" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"><option value="">Select Doctor / Staff</option><?php foreach ($medicalStaff as $e): $displayName = $e['full_name'] ?? $e['name'] ?? "Employee #{$e['id']}"; ?><option value="<?php echo $e['id']; ?>"><?php echo htmlspecialchars($displayName); ?> (<?php echo htmlspecialchars($e['role_description'] ?? 'Doctor'); ?>)</option><?php endforeach; ?></select></div></div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4"><div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Date</label><input type="date" id="edit_date" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></div><div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Time</label><input type="time" id="edit_time" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></div></div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4"><div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Symptoms</label><input type="text" id="edit_symptoms" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></div><div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Diagnosis</label><input type="text" id="edit_diagnosis" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></div></div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">ICD-10 Code</label>
        <div class="flex gap-2">
            <input type="text" id="edit_icd_code" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none font-mono uppercase">
            <button type="button" onclick="suggestIcdCode(true)" class="px-3 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg text-xs font-bold transition flex items-center gap-1.5 shrink-0" title="Suggest ICD-10 code based on symptoms & diagnosis">
                <i class="fa-solid fa-wand-magic-sparkles text-indigo-500"></i> AI Suggest
            </button>
        </div>
    </div>
    <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Status</label><select id="edit_status" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"><option value="in_progress">In Progress</option><option value="completed">Completed</option><option value="referred">Referred</option><option value="follow_up">Follow-up Needed</option></select></div>
</div>
<div class="border border-slate-200 rounded-xl p-3 bg-slate-50/50"><label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-2 flex items-center gap-1.5"><i class="fa-solid fa-heart-pulse text-rose-500"></i> Vital Signs</label><div class="grid grid-cols-2 sm:grid-cols-4 gap-3"><div><span class="text-[10px] text-slate-500">BP (mmHg)</span><input type="text" id="edit_bp" maxlength="7" pattern="[0-9]{2,3}/[0-9]{2,3}" inputmode="numeric" placeholder="120/80" class="vital-bp w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs outline-none"></div><div><span class="text-[10px] text-slate-500">Heart Rate (bpm)</span><input type="text" id="edit_hr" maxlength="3" inputmode="numeric" placeholder="72" class="vital-number w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs outline-none"></div><div><span class="text-[10px] text-slate-500">Temp (°C)</span><input type="text" id="edit_temp" maxlength="5" inputmode="decimal" placeholder="36.5" class="vital-decimal w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs outline-none"></div><div><span class="text-[10px] text-slate-500">Weight (kg)</span><input type="text" id="edit_weight" maxlength="5" inputmode="decimal" placeholder="65" class="vital-decimal w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs outline-none"></div></div></div>
<div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Treatment Plan</label><textarea id="edit_treatment_plan" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></textarea></div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4"><div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Follow-up Date</label><input type="date" id="edit_follow_up_date" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></div><div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Clinical Notes</label><input type="text" id="edit_notes" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium outline-none"></div></div>
<div class="flex justify-end gap-2 pt-3 border-t border-slate-100"><button type="button" onclick="ModalSystem.close('editConsultationModal')" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-sm font-semibold">Cancel</button><button type="submit" id="submitEditBtn" class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold flex items-center gap-1.5"><i class="fa-solid fa-check"></i> Save Changes</button></div>
</form></div></div>
<!-- ============================================================ -->
<!-- 3. CSS STYLES                                                -->
<!-- ============================================================ -->
<style>
    .date-filter-btn.active {
        background-color: #14807A;
        border-color: #14807A;
        color: white;
    }
    .date-filter-btn.active:hover {
        background-color: #0B4F4A;
        border-color: #0B4F4A;
        color: white;
    }
</style>

<!-- ============================================================ -->
<!-- 4. JAVASCRIPT                                                -->
<!-- ============================================================ -->
<script>
    const CONSULTATIONS_DATA = <?php echo json_encode((object)array_column($consultations, null, 'id'), JSON_UNESCAPED_UNICODE); ?>;
    const PATIENTS_MAP = <?php echo json_encode((object)$patientsJsMap, JSON_UNESCAPED_UNICODE); ?>;
    window.PENDING_ASSESSMENTS_MAP = <?php echo json_encode($mapKeyedByPatientId, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;
    let activeDateFilter = 'all';
   
    // ============================================================
    // MASKING HELPERS
    // ============================================================
    function maskPatientName(name) {
        if (!name) return '';
        const parts = name.split(' ');
        return parts.map(p => p ? p.charAt(0).toUpperCase() + '*'.repeat(Math.max(0, p.length - 1)) : '').join(' ');
    }

    function maskPatientCode(code) {
        if (!code || code.length <= 2) return code || '';
        return code.substring(0, 2) + '*'.repeat(code.length - 2);
    }

    function formatConsultationDateTime(dateStr, timeStr) {
        if (!dateStr) return '';
        const parts = dateStr.split('-');
        let dateFormatted = dateStr;
        if (parts.length === 3) {
            const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            const m = parseInt(parts[1], 10) - 1;
            dateFormatted = `${months[m]} ${parseInt(parts[2], 10)}, ${parts[0]}`;
        }
        let timeFormatted = '';
        if (timeStr) {
            const tParts = timeStr.split(':');
            const h = parseInt(tParts[0], 10);
            const m = tParts[1] || '00';
            const ampm = h >= 12 ? 'PM' : 'AM';
            const h12 = h % 12 || 12;
            timeFormatted = ` ${String(h12).padStart(2, '0')}:${m} ${ampm}`;
        }
        return dateFormatted + timeFormatted;
    }

    function updateConsultationKPIs() {
        const allCards = document.querySelectorAll('.consultation-card');
        const total = allCards.length;
        const totalEl = document.getElementById('kpiTotalConsultations');
        if (totalEl) totalEl.textContent = total;

        let completed = 0;
        let referred = 0;
        let todayCount = 0;
        const todayStr = new Date().toISOString().slice(0, 10);

        allCards.forEach(card => {
            const status = (card.dataset.status || '').toLowerCase();
            const servedStatuses = ['completed', 'consulted', 'follow_up', 'referred', 'in_consultation'];
            if (servedStatuses.includes(status)) completed++;
            if (status === 'referred') referred++;
            if (card.dataset.date === todayStr) todayCount++;
        });

        const completedEl = document.getElementById('kpiCompletedConsultations');
        if (completedEl) completedEl.textContent = completed;

        const referredEl = document.getElementById('kpiReferredConsultations');
        if (referredEl) referredEl.textContent = referred;

        const todayEl = document.getElementById('kpiTodayConsultations');
        if (todayEl) todayEl.textContent = todayCount;
    }

    function buildConsultationCardHtml(c) {
        const id = c.id;
        const patientCode = c.patient_code || ('P-' + c.patient_id);
        const patientName = c.patient_name || ('Patient #' + c.patient_id);
        const initials = c.patient_avatar || (patientName ? patientName.split(' ').map(p => p[0]).join('').slice(0,2).toUpperCase() : 'PT');
        const maskedName = maskPatientName(patientName);
        const status = c.status || 'completed';
        const isCompleted = String(status).toLowerCase() === 'completed';
        const statusClass = isCompleted ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700';
        const statusText = status.charAt(0).toUpperCase() + status.slice(1);
        const doctorName = c.doctor_name || 'Medical Staff';
        const formattedDate = formatConsultationDateTime(c.date, c.time);
        const icd = c.icd_code || 'N/A';
        const diagnosis = c.diagnosis || 'No diagnosis provided';
        const treatment = c.treatment_plan || c.treatment || 'None recorded';
        const conCode = c.consultation_id || ('CON-' + id);

        return `
<div class="consultation-card bg-white rounded-xl shadow-xs border border-slate-200 p-4 hover:shadow-md transition-all duration-200 flex flex-col justify-between"
     data-id="${id}"
     data-patient="${patientCode.toLowerCase()}"
     data-doctor="${doctorName.toLowerCase()}"
     data-diagnosis="${diagnosis.toLowerCase()}"
     data-icd="${icd.toLowerCase()}"
     data-status="${status}"
     data-date="${c.date || ''}">
    <div>
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-full bg-brand-light border border-brand-border flex items-center justify-center text-brand-dark font-bold text-xs flex-shrink-0">${initials}</div>
                <div>
                    <button type="button" onclick="openPatientProfile(${c.patient_id})" class="text-left group block">
                        <p class="font-semibold text-slate-800 text-sm line-clamp-1 group-hover:text-brand-medium transition maskable" data-real="${patientName}" data-masked="${maskedName}">${maskedName}</p>
                    </button>
                    <p class="text-xs text-slate-400 font-mono">${conCode}</p>
                </div>
            </div>
            <span class="px-2 py-1 rounded-full text-xs font-semibold ${statusClass}">${statusText}</span>
        </div>
        <div class="space-y-1.5 text-xs">
            <div class="flex justify-between">
                <span class="text-slate-500">Doctor / Staff</span>
                <span class="text-slate-800 font-medium">${doctorName}</span>
            </div>
            <div class="flex justify-between"><span class="text-slate-500">Date & Time</span><span class="text-slate-800">${formattedDate}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">ICD-10 Code</span><span class="text-slate-800 font-mono font-bold">${icd}</span></div>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100"><p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Diagnosis</p><p class="text-xs text-slate-800 font-semibold line-clamp-1 mt-0.5">${diagnosis}</p></div>
        <div class="mt-2"><p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Treatment Plan</p><p class="text-xs text-slate-600 line-clamp-2 mt-0.5">${treatment}</p></div>
    </div>
    <div class="mt-4 pt-3 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-2">
        <div class="flex items-center gap-1.5 flex-wrap">
            <button onclick="viewConsultation(${id})" class="px-2 py-1 text-xs font-semibold text-brand-medium hover:bg-brand-light rounded-lg transition" title="View Details"><i class="fa-solid fa-eye mr-1"></i> View</button>
            <button onclick="editConsultation(${id})" class="px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition" title="Edit Record"><i class="fa-solid fa-pen mr-1"></i> Edit</button>
            ${(String(c.status || '').toLowerCase() !== 'completed' && String(c.status || '').toLowerCase() !== 'cancelled') ? `
            <button onclick="cancelConsultation(${id})" class="px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg transition" title="Cancel Record"><i class="fa-solid fa-ban mr-1"></i> Cancel</button>` : ''}
        </div>
        <div class="flex items-center gap-1 flex-wrap">
            <button onclick="openPatientProfile(${c.patient_id})" class="p-1.5 text-indigo-600 hover:bg-indigo-50 rounded-lg transition" title="View Patient Profile"><i class="fa-solid fa-address-card text-xs"></i></button>
            <button onclick="issuePrescription(${c.patient_id}, ${id})" class="p-1.5 text-teal-600 hover:bg-teal-50 rounded-lg transition" title="Issue Prescription (Optional)"><i class="fa-solid fa-pills text-xs"></i></button>
            ${String(c.status || '').toLowerCase() !== 'completed' ? `
            <button onclick="createReferral(${c.patient_id}, ${id})" class="p-1.5 text-amber-600 hover:bg-amber-50 rounded-lg transition" title="Create Referral (Optional)"><i class="fa-solid fa-arrow-right-from-bracket text-xs"></i></button>` : ''}
            <button onclick="scheduleFollowUp(${c.patient_id}, ${id})" class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Schedule Follow-up"><i class="fa-solid fa-calendar-plus text-xs"></i></button>
            <button onclick="openMedicalRecord(${c.patient_id})" class="p-1.5 text-purple-600 hover:bg-purple-50 rounded-lg transition" title="Medical Record Archive"><i class="fa-solid fa-folder-open text-xs"></i></button>
        </div>
    </div>
</div>`;
    }

    function insertConsultationCard(c) {
        CONSULTATIONS_DATA[c.id] = c;
        const grid = document.getElementById('consultationGrid');
        if (!grid) return;

        const emptyPlaceholder = grid.querySelector('.col-span-full');
        if (emptyPlaceholder) emptyPlaceholder.remove();

        const temp = document.createElement('div');
        temp.innerHTML = buildConsultationCardHtml(c);
        const newCard = temp.firstElementChild;
        newCard.style.opacity = '0';
        newCard.style.transform = 'translateY(-10px)';
        grid.insertBefore(newCard, grid.firstChild);

        requestAnimationFrame(() => {
            newCard.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            newCard.style.opacity = '1';
            newCard.style.transform = 'translateY(0)';
        });

        updateConsultationKPIs();
        if (typeof ModalSystem !== 'undefined' && ModalSystem.refreshMasking) {
            ModalSystem.refreshMasking('consultationGrid');
        }
    }

    function updateConsultationCard(id, data) {
        CONSULTATIONS_DATA[id] = { ...CONSULTATIONS_DATA[id], ...data };
        const c = CONSULTATIONS_DATA[id];
        const oldCard = document.querySelector(`.consultation-card[data-id="${id}"]`);
        if (!oldCard) return;

        const temp = document.createElement('div');
        temp.innerHTML = buildConsultationCardHtml(c);
        const newCard = temp.firstElementChild;

        newCard.style.backgroundColor = 'rgba(20, 128, 122, 0.12)';
        oldCard.replaceWith(newCard);
        setTimeout(() => {
            newCard.style.transition = 'background-color 1s ease';
            newCard.style.backgroundColor = '';
        }, 50);

        updateConsultationKPIs();
        if (typeof ModalSystem !== 'undefined' && ModalSystem.refreshMasking) {
            ModalSystem.refreshMasking('consultationGrid');
        }
    }

    function removeConsultationCard(id) {
        delete CONSULTATIONS_DATA[id];
        const card = document.querySelector(`.consultation-card[data-id="${id}"]`);
        if (card) {
            card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            card.style.opacity = '0';
            card.style.transform = 'scale(0.95)';
            setTimeout(() => {
                card.remove();
                updateConsultationKPIs();
                const grid = document.getElementById('consultationGrid');
                if (grid && !grid.querySelector('.consultation-card')) {
                    grid.innerHTML = `
                        <div class="col-span-full bg-white rounded-2xl p-12 text-center border border-slate-200 shadow-xs">
                            <div class="w-16 h-16 bg-brand-light rounded-full flex items-center justify-center mx-auto mb-4 text-brand-medium text-2xl"><i class="fa-solid fa-stethoscope"></i></div>
                            <h3 class="text-lg font-bold text-slate-800">No consultations recorded yet</h3>
                            <p class="text-sm text-slate-500 mt-1 max-w-md mx-auto">Click "New Consultation" above to create your first patient consultation record.</p>
                            <button onclick="ModalSystem.open('addConsultationModal')" class="mt-4 px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium text-sm font-semibold inline-flex items-center gap-2"><i class="fa-solid fa-plus text-xs"></i> New Consultation</button>
                        </div>`;
                }
            }, 300);
        }
    }

    // ============================================================
    // PATIENT PROFILE MODAL IN CONSULTATIONS
    // ============================================================
    function openPatientProfile(patientId) {
        ModalSystem.open('consultationPatientProfileModal');
        const content = document.getElementById('consultationPatientProfileContent');
        content.innerHTML = '<div class="flex items-center justify-center py-10 text-slate-400 text-sm"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading profile...</div>';
        
        setTimeout(() => {
            const p = PATIENTS_MAP[patientId];
            if (!p) {
                content.innerHTML = '<p class="text-sm text-rose-500 text-center py-10">Patient profile details not found.</p>';
                return;
            }
            const fName = p.first_name || '';
            const lName = p.last_name || '';
            const initials = (((fName[0] || 'P')) + ((lName[0] || 'T'))).toUpperCase();
            const fullName = `${fName} ${lName}`.trim() || ('Patient #' + p.id);
            const statusBadge = p.status === 'active' 
                ? '<span class="inline-block px-2.5 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-xs font-semibold mt-1">Active</span>' 
                : '<span class="inline-block px-2.5 py-0.5 bg-slate-100 text-slate-500 rounded-full text-xs font-semibold mt-1">Inactive</span>';
            
            content.innerHTML = `
                <div class="space-y-6">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between pb-4 border-b border-slate-200 gap-3">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-full bg-brand-light border border-brand-border flex items-center justify-center text-brand-dark font-bold text-xl flex-shrink-0">${initials}</div>
                            <div>
                                <h4 class="text-lg font-bold text-slate-900 maskable" data-real="${fullName}" data-masked="${maskPatientName(fullName)}">${maskPatientName(fullName)}</h4>
                                <p class="text-xs text-slate-500 font-mono">${p.patient_id} &bull; ${p.gender} &bull; ${p.age} yrs old</p>
                                ${statusBadge}
                            </div>
                        </div>
                        <a href="patients.php?patient=${p.id}&autoView=true" class="px-3.5 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-xs font-semibold flex items-center gap-1.5 shrink-0 shadow-xs">
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> View Patient Info
                        </a>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div><p class="text-slate-400 font-semibold uppercase text-[10px]">Contact</p><p class="text-slate-800 font-medium mt-0.5 maskable" data-real="${p.contact}" data-masked="${maskPatientName(p.contact)}">${maskPatientName(p.contact)}</p></div>
                        <div><p class="text-slate-400 font-semibold uppercase text-[10px]">Email</p><p class="text-slate-800 font-medium mt-0.5 maskable" data-real="${p.email}" data-masked="${maskPatientName(p.email)}">${maskPatientName(p.email)}</p></div>
                        <div><p class="text-slate-400 font-semibold uppercase text-[10px]">Blood Type</p><p class="text-slate-800 font-bold text-rose-600 mt-0.5">${p.blood_type}</p></div>
                        <div><p class="text-slate-400 font-semibold uppercase text-[10px]">Barangay</p><p class="text-slate-800 font-medium mt-0.5 maskable" data-real="${p.barangay}" data-masked="${maskPatientName(p.barangay)}">${maskPatientName(p.barangay)}</p></div>
                        <div class="md:col-span-2"><p class="text-slate-400 font-semibold uppercase text-[10px]">Address</p><p class="text-slate-800 font-medium mt-0.5 maskable" data-real="${p.address}" data-masked="${maskPatientName(p.address)}">${maskPatientName(p.address)}</p></div>
                        <div><p class="text-slate-400 font-semibold uppercase text-[10px]">Emergency Contact</p><p class="text-slate-800 font-medium mt-0.5 maskable" data-real="${p.emergency_contact}" data-masked="${maskPatientName(p.emergency_contact)}">${maskPatientName(p.emergency_contact)}</p></div>
                        <div><p class="text-slate-400 font-semibold uppercase text-[10px]">Registration Date</p><p class="text-slate-800 font-medium mt-0.5">${p.registration_date}</p></div>
                    </div>
                    <div class="bg-brand-light/40 rounded-xl p-4 border border-brand-border text-xs">
                        <h5 class="font-bold text-slate-700 mb-2 flex items-center gap-1.5"><i class="fa-solid fa-notes-medical text-brand-medium"></i> Medical Information</h5>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div><p class="text-slate-400 font-semibold uppercase text-[10px]">Allergies</p><p class="text-slate-800 font-medium mt-0.5">${p.allergies}</p></div>
                            <div><p class="text-slate-400 font-semibold uppercase text-[10px]">Existing Conditions</p><p class="text-slate-800 font-medium mt-0.5">${p.conditions}</p></div>
                        </div>
                    </div>
                    <div class="flex justify-between items-center pt-3 border-t border-slate-100">
                        <button type="button" onclick="ModalSystem.close('consultationPatientProfileModal')" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-50 transition text-xs font-semibold">Close</button>
                        <a href="patients.php?patient=${p.id}&autoView=true" class="px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-xs font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-users text-xs"></i> Open Full Profile in Patients Page
                        </a>
                    </div>
                </div>
            `;
            if (typeof ModalSystem !== 'undefined' && ModalSystem.refreshMasking) {
                ModalSystem.refreshMasking('consultationPatientProfileModal');
            }
        }, 150);
    }

    // View Details Modal
    function viewConsultation(id) {
        ModalSystem.open('viewConsultationModal');
        const c = CONSULTATIONS_DATA[id];
        const content = document.getElementById('consultationDetailsContent');

        if (!c) {
            content.innerHTML = `<p class="text-center text-slate-500 py-6">Consultation details not found.</p>`;
            return;
        }

        let vitalsHtml = 'N/A';
        if (c.vital_signs) {
            if (typeof c.vital_signs === 'object') {
                const parts = [];
                if (c.vital_signs.bp) parts.push(`BP: <strong>${c.vital_signs.bp}</strong>`);
                if (c.vital_signs.hr) parts.push(`Heart Rate: <strong>${c.vital_signs.hr} bpm</strong>`);
                if (c.vital_signs.temp) parts.push(`Temp: <strong>${c.vital_signs.temp} °C</strong>`);
                if (c.vital_signs.weight) parts.push(`Weight: <strong>${c.vital_signs.weight} kg</strong>`);
                if (parts.length > 0) vitalsHtml = parts.join(' • ');
            } else {
                vitalsHtml = c.vital_signs;
            }
        }

        content.innerHTML = `
            <div class="space-y-5">
                <div class="flex items-center gap-4 pb-4 border-b border-slate-200">
                    <div class="w-14 h-14 rounded-full bg-brand-light border border-brand-border flex items-center justify-center text-brand-dark font-bold text-lg flex-shrink-0">${c.patient_avatar || 'PT'}</div>
                    <div>
                        <h4 class="text-lg font-bold text-slate-900 maskable" data-real="${c.patient_name}" data-masked="${maskPatientName(c.patient_name)}">${maskPatientName(c.patient_name)}</h4>
                        <p class="text-xs text-slate-500 font-mono maskable" data-real="${c.patient_code}" data-masked="${maskPatientCode(c.patient_code)}">${c.consultation_id} • ${maskPatientCode(c.patient_code)}</p>
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold mt-1 ${c.status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}">${c.status ? c.status.toUpperCase() : 'COMPLETED'}</span>
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-200 text-xs">
                    <div><p class="text-slate-400 font-semibold uppercase">Attending Doctor / Staff</p><p class="text-slate-800 font-bold mt-0.5">${c.doctor_name}</p></div>
                    <div><p class="text-slate-400 font-semibold uppercase">Date & Time</p><p class="text-slate-800 font-semibold mt-0.5">${c.date} ${c.time}</p></div>
                    <div><p class="text-slate-400 font-semibold uppercase">ICD-10 Code</p><p class="text-slate-800 font-mono font-bold mt-0.5">${c.icd_code || 'N/A'}</p></div>
                    <div><p class="text-slate-400 font-semibold uppercase">Follow-up Date</p><p class="text-slate-800 font-semibold mt-0.5">${c.follow_up_date || c.follow_up || 'None scheduled'}</p></div>
                    <div class="col-span-2"><p class="text-slate-400 font-semibold uppercase">Vital Signs</p><p class="text-slate-800 mt-0.5">${vitalsHtml}</p></div>
                </div>
                ${c.symptoms ? `<div><h5 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Chief Complaints / Symptoms</h5><p class="text-sm text-slate-800 bg-slate-50 p-3 rounded-lg border border-slate-200">${c.symptoms}</p></div>` : ''}
                <div><h5 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Diagnosis</h5><p class="text-sm font-semibold text-slate-900 bg-emerald-50/60 p-3 rounded-lg border border-emerald-100">${c.diagnosis}</p></div>
                <div><h5 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Treatment Plan</h5><p class="text-sm text-slate-800 bg-brand-light/30 p-3 rounded-lg border border-brand-border">${c.treatment_plan || c.treatment || 'No treatment plan recorded.'}</p></div>
                ${c.notes ? `<div><h5 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Clinical Notes</h5><p class="text-sm text-slate-700 bg-slate-50 p-3 rounded-lg border border-slate-200">${c.notes}</p></div>` : ''}
                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                    <div class="flex gap-2 flex-wrap">
                        <button onclick="openPatientProfile(${c.patient_id})" class="px-3 py-1.5 bg-indigo-50 border border-indigo-200 text-indigo-700 hover:bg-indigo-100 rounded-lg transition text-xs font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-address-card text-indigo-600"></i> Patient Profile
                        </button>
                        <button onclick="issuePrescription(${c.patient_id}, ${c.id})" class="px-3 py-1.5 bg-teal-50 border border-teal-200 text-teal-700 hover:bg-teal-100 rounded-lg transition text-xs font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-pills text-teal-600"></i> Issue Prescription
                        </button>
                        ${String(c.status || '').toLowerCase() !== 'completed' ? `
                        <button onclick="createReferral(${c.patient_id}, ${c.id})" class="px-3 py-1.5 bg-amber-50 border border-amber-200 text-amber-700 hover:bg-amber-100 rounded-lg transition text-xs font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-arrow-right-from-bracket text-amber-600"></i> Create Referral
                        </button>` : ''}
                        <button onclick="scheduleFollowUp(${c.patient_id}, ${c.id})" class="px-3 py-1.5 bg-blue-50 border border-blue-200 text-blue-700 hover:bg-blue-100 rounded-lg transition text-xs font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-calendar-plus text-blue-600"></i> Schedule Follow-up
                        </button>
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <button onclick="openMedicalRecord(${c.patient_id})" class="px-3 py-1.5 bg-purple-50 border border-purple-200 text-purple-700 hover:bg-purple-100 rounded-lg transition text-xs font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-folder-open text-purple-600"></i> Medical Record Archive
                        </button>
                        <button onclick="ModalSystem.close('viewConsultationModal'); editConsultation(${c.id});" class="px-3 py-1.5 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-xs font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-pen"></i> Edit Record
                        </button>
                    </div>
                </div>
            </div>`;
        
        setTimeout(() => { if (typeof ModalSystem !== 'undefined' && ModalSystem.refreshMasking) ModalSystem.refreshMasking('viewConsultationModal'); }, 100);
    }

    // ============================================================
    // WORKFLOW NAVIGATION & OUTCOME HELPERS
    // ============================================================
    function issuePrescription(patientId, consultationId) {
        window.location.href = `prescriptions.php?patient_id=${patientId}&consultation_id=${consultationId}&action=new`;
    }

    function createReferral(patientId, consultationId) {
        if (consultationId && typeof CONSULTATIONS_DATA !== 'undefined' && CONSULTATIONS_DATA[consultationId]) {
            const c = CONSULTATIONS_DATA[consultationId];
            if (c.status && String(c.status).toLowerCase() === 'completed') {
                const msg = 'Cannot create a referral for a completed consultation transaction.';
                if (typeof ModalSystem !== 'undefined' && ModalSystem.toast) {
                    ModalSystem.toast.warning(msg, { title: 'Transaction Finalized' });
                } else if (typeof toast !== 'undefined') {
                    toast.warning(msg);
                } else {
                    alert(msg);
                }
                return;
            }
        }
        window.location.href = `referrals.php?patient_id=${patientId}&consultation_id=${consultationId}&action=new`;
    }

    function scheduleFollowUp(patientId, consultationId) {
        window.location.href = `appointments.php?patient_id=${patientId}&consultation_id=${consultationId}&action=new`;
    }

    function openMedicalRecord(patientId) {
        window.location.href = `medical_records.php?patient_id=${patientId}`;
    }

    // ============================================================
    // ADD CONSULTATION
    // ============================================================
    function validateVitalSigns({ bp, hr, temp, weight }) {
        if (bp && !/^\d{2,3}\/\d{2,3}$/.test(bp)) return 'Blood pressure must use the format 120/80';
        if (bp) {
            const [systolic, diastolic] = bp.split('/').map(Number);
            if (systolic < 50 || systolic > 300 || diastolic < 30 || diastolic > 200) {
                return 'Blood pressure must be between 50/30 and 300/200 mmHg';
            }
        }
        if (hr && (!/^\d+$/.test(hr) || Number(hr) < 20 || Number(hr) > 250)) {
            return 'Heart rate must be between 20 and 250 bpm';
        }
        if (temp && (!/^\d+(\.\d{1,2})?$/.test(temp) || Number(temp) < 25 || Number(temp) > 45)) {
            return 'Temperature must be between 25 and 45 °C';
        }
        if (weight && (!/^\d+(\.\d{1,2})?$/.test(weight) || Number(weight) < 0.1 || Number(weight) > 500)) {
            return 'Weight must be between 0.1 and 500 kg';
        }
        return null;
    }

    document.addEventListener('input', event => {
        const input = event.target;
        if (input.matches('.vital-bp')) {
            input.value = input.value.replace(/[^\d/]/g, '').slice(0, 7);
        } else if (input.matches('.vital-number')) {
            input.value = input.value.replace(/\D/g, '').slice(0, 3);
        } else if (input.matches('.vital-decimal')) {
            const cleaned = input.value.replace(/[^\d.]/g, '');
            const parts = cleaned.split('.');
            input.value = parts.shift() + (parts.length ? '.' + parts.join('').slice(0, 2) : '');
        }
    });

    function startConsultationFromTriage(pa) {
        if (!pa) return;
        
        // Select patient
        const patientSelect = document.getElementById('add_patient_id');
        if (patientSelect && pa.patient_id) {
            for (let i = 0; i < patientSelect.options.length; i++) {
                if (String(patientSelect.options[i].value) === String(pa.patient_id)) {
                    patientSelect.selectedIndex = i;
                    break;
                }
            }
        }

        // Select doctor if assigned in triage
        const doctorSelect = document.getElementById('add_employee_id');
        if (doctorSelect && (pa.doctor_id || pa.doctor_assigned)) {
            let matched = false;
            if (pa.doctor_id) {
                const docId = String(pa.doctor_id);
                for (let i = 0; i < doctorSelect.options.length; i++) {
                    if (String(doctorSelect.options[i].value) === docId) {
                        doctorSelect.selectedIndex = i;
                        matched = true;
                        break;
                    }
                }
            }
            if (!matched && pa.doctor_assigned) {
                for (let i = 0; i < doctorSelect.options.length; i++) {
                    if (doctorSelect.options[i].text.toLowerCase().includes(pa.doctor_assigned.toLowerCase())) {
                        doctorSelect.selectedIndex = i;
                        matched = true;
                        break;
                    }
                }
            }
            if (!matched && (pa.doctor_id || pa.doctor_assigned)) {
                const opt = document.createElement('option');
                opt.value = pa.doctor_id ? String(pa.doctor_id) : '';
                opt.textContent = pa.doctor_assigned ? (pa.doctor_assigned.startsWith('Dr.') ? pa.doctor_assigned : 'Dr. ' + pa.doctor_assigned) : `Doctor #${pa.doctor_id}`;
                opt.selected = true;
                doctorSelect.appendChild(opt);
                doctorSelect.value = opt.value;
            }
        }

        // Set hidden IDs & symptoms
        document.getElementById('add_triage_id').value = pa.id || '';
        document.getElementById('add_symptoms').value = pa.chief_complaint || '';

        // Vitals
        const bp = pa.vitals?.bp || '';
        const temp = pa.vitals?.temp || '';
        const hr = pa.vitals?.hr || '';
        const weight = pa.vitals?.weight || '';
        const height = pa.vitals?.height || '';

        // Vital sign fields removed from add form — skip setting them

        // Display Assessment Vitals Card
        const vitalsCard = document.getElementById('assessmentVitalsCard');
        if (vitalsCard) {
            document.getElementById('vitals_bp_display').textContent = bp || 'N/A';
            document.getElementById('vitals_temp_display').textContent = (temp && temp !== 'N/A') ? (temp + ' °C') : 'N/A';
            document.getElementById('vitals_hr_display').textContent = (hr && hr !== 'N/A') ? (hr + ' bpm') : 'N/A';
            document.getElementById('vitals_weight_display').textContent = (weight && weight !== 'N/A') ? (weight + ' kg / ' + (height !== 'N/A' ? height + ' cm' : '')) : 'N/A';
            document.getElementById('vitals_complaint_display').textContent = pa.chief_complaint || 'No complaint recorded';
            vitalsCard.classList.remove('hidden');
        }

        ModalSystem.open('addConsultationModal');
        if (typeof ModalSystem !== 'undefined' && ModalSystem.toast) {
            ModalSystem.toast.info('Patient vitals and assessment pre-loaded for consultation', { title: 'Patient Ready', duration: 3000 });
        }
    }

    // ============================================================
    // ICD-10-CM CLINICAL KNOWLEDGE BASE & AI CLASSIFICATION ENGINE
    // ============================================================
    const ICD10_CLINICAL_DATABASE = [
        // Circulatory & Endocrine Diseases (I00–I99, E00–E89)
        { 
            code: 'E78.5', 
            label: 'Hyperlipidemia, unspecified', 
            keywords: ['hyperlipidemia', 'hypercholesterolemia', 'cholesterol', 'high cholesterol', 'lipid', 'lipids', 'dyslipidemia', 'triglycerides', 'high triglycerides', 'taba sa dugo'] 
        },
        { 
            code: 'I10', 
            label: 'Essential (primary) hypertension', 
            keywords: ['hypertension', 'essential hypertension', 'high blood', 'high blood pressure', 'elevated bp', 'presyon', 'htn', 'mataas ang presyon', 'mataas na presyon'] 
        },
        { 
            code: 'E11.9', 
            label: 'Type 2 diabetes mellitus without complications', 
            keywords: ['type 2 diabetes', 't2dm', 'diabetes mellitus', 'diabetes', 'high sugar', 'mataas ang asukal', 'hyperglycemia', 'diabetic', 'glucose'] 
        },
        { 
            code: 'K29.70', 
            label: 'Gastritis, unspecified, without bleeding', 
            keywords: ['gastritis', 'hyperacidity', 'acid reflux', 'gerd', 'sikmura', 'heartburn', 'stomach ulcer', 'dyspepsia', 'epigastric pain', 'maasim ang sikmura', 'kabag sa sikmura'] 
        },

        // Infectious & Parasitic Diseases (A00–B99)
        { 
            code: 'A91', 
            label: 'Dengue hemorrhagic fever', 
            keywords: ['dengue hemorrhagic', 'dhf', 'dengue shock syndrome', 'severe dengue', 'dengue with warning signs', 'dengue bleeding'] 
        },
        { 
            code: 'A90', 
            label: 'Dengue fever [classical dengue]', 
            keywords: ['dengue fever', 'dengue', 'classical dengue', 'breakbone fever'] 
        },
        { 
            code: 'A09', 
            label: 'Infectious gastroenteritis and colitis, unspecified', 
            keywords: ['gastroenteritis', 'infectious gastroenteritis', 'diarrhea', 'lbm', 'pagtatae', 'watery stool', 'colitis', 'food poisoning', 'loose bowel movement', 'acute gastroenteritis', 'age'] 
        },
        { 
            code: 'A01.0', 
            label: 'Typhoid fever', 
            keywords: ['typhoid fever', 'typhoid', 'salmonella typhi', 'enteric fever'] 
        },
        { 
            code: 'B34.9', 
            label: 'Viral infection, unspecified', 
            keywords: ['viral infection', 'viral syndrome', 'viral fever', 'viral illness', 'viral exanthem', 'trangkasong viral'] 
        },
        { 
            code: 'A15.0', 
            label: 'Tuberculosis of lung', 
            keywords: ['tuberculosis', 'pulmonary tuberculosis', 'ptb', 'tb of lung', 'primary complex', 'koch disease', 'ubo na may dugo'] 
        },
        { 
            code: 'B01.9', 
            label: 'Varicella without complication', 
            keywords: ['chickenpox', 'bulutong', 'bulutong tubig', 'varicella'] 
        },
        { 
            code: 'B05.9', 
            label: 'Measles without complication', 
            keywords: ['measles', 'tigdas', 'rubeola'] 
        },

        // Respiratory System Diseases (J00–J99)
        { 
            code: 'J00', 
            label: 'Acute nasopharyngitis [common cold]', 
            keywords: ['common cold', 'nasopharyngitis', 'acute nasopharyngitis', 'sipon', 'runny nose', 'stuffy nose', 'rhinitis', 'colds'] 
        },
        { 
            code: 'J02.9', 
            label: 'Acute pharyngitis, unspecified', 
            keywords: ['pharyngitis', 'acute pharyngitis', 'sore throat', 'tonsillopharyngitis', 'tonsillitis', 'masakit ang lalamunan', 'throat infection'] 
        },
        { 
            code: 'J11.1', 
            label: 'Influenza due to unidentified influenza virus with other respiratory manifestations', 
            keywords: ['influenza', 'flu virus', 'flu-like illness', 'flu syndrome', 'trangkaso'] 
        },
        { 
            code: 'J18.9', 
            label: 'Pneumonia, unspecified organism', 
            keywords: ['pneumonia', 'pulmonya', 'community acquired pneumonia', 'cap', 'lung infection', 'hina sa baga', 'chest infection'] 
        },
        { 
            code: 'J20.9', 
            label: 'Acute bronchitis, unspecified', 
            keywords: ['acute bronchitis', 'bronchitis', 'bronchial inflammation'] 
        },
        { 
            code: 'J45.909', 
            label: 'Unspecified asthma, uncomplicated', 
            keywords: ['asthma', 'bronchial asthma', 'hika', 'wheezing', 'shortness of breath', 'humuhuning paghinga'] 
        },
        { 
            code: 'J06.9', 
            label: 'Acute upper respiratory infection, unspecified', 
            keywords: ['acute upper respiratory infection', 'upper respiratory infection', 'urti', 'uri', 'respiratory tract infection', 'cough and colds', 'ubo at sipon'] 
        },

        // Symptoms, Signs & Abnormal Clinical Findings (R00–R99)
        { 
            code: 'R50.9', 
            label: 'Fever, unspecified', 
            keywords: ['fever', 'lagnat', 'pyrexia', 'febrile', 'mataas ang lagnat', 'high grade fever', 'low grade fever', 'init ng katawan'] 
        },
        { 
            code: 'R05.9', 
            label: 'Cough, unspecified', 
            keywords: ['cough', 'ubo', 'persistent cough', 'dry cough', 'productive cough', 'chronic cough', 'inuubo'] 
        },
        { 
            code: 'R51.9', 
            label: 'Headache, unspecified', 
            keywords: ['headache', 'sakit ng ulo', 'head pain', 'cephalea', 'tension headache', 'pananakit ng ulo'] 
        },
        { 
            code: 'G43.909', 
            label: 'Migraine, unspecified, not intractable', 
            keywords: ['migraine', 'throbbing headache', 'hemicrania', 'one sided headache'] 
        },
        { 
            code: 'R11.2', 
            label: 'Nausea with vomiting, unspecified', 
            keywords: ['nausea with vomiting', 'nausea and vomiting', 'vomiting', 'pagsusuka', 'nausea', 'duduwal', 'nasusuka', 'nauseous', 'emesis'] 
        },
        { 
            code: 'R10.9', 
            label: 'Abdominal pain, unspecified', 
            keywords: ['abdominal pain', 'stomach pain', 'sakit ng tyan', 'sakit ng tiyan', 'tummy pain', 'belly ache', 'pananakit ng tiyan'] 
        },
        { 
            code: 'R53.83', 
            label: 'Other fatigue / Malaise', 
            keywords: ['fatigue', 'malaise', 'body malaise', 'panghihina', 'pagod', 'tiredness', 'weakness', 'lethargy', 'panlalata'] 
        },

        // Genitourinary, Skin, Eyes, Dental, Musculoskeletal
        { 
            code: 'N39.0', 
            label: 'Urinary tract infection, site not specified', 
            keywords: ['urinary tract infection', 'uti', 'dysuria', 'masakit umihi', 'balisawsaw', 'cloudy urine', 'frequent urination'] 
        },
        { 
            code: 'L30.9', 
            label: 'Dermatitis, unspecified', 
            keywords: ['dermatitis', 'eczema', 'skin rash', 'rash', 'allergy', 'pangangati', 'kati-kati', 'skin allergy'] 
        },
        { 
            code: 'L50.9', 
            label: 'Urticaria, unspecified', 
            keywords: ['urticaria', 'hives', 'pantal', 'allergies with hives', 'pamamantal'] 
        },
        { 
            code: 'H10.9', 
            label: 'Unspecified conjunctivitis', 
            keywords: ['conjunctivitis', 'sore eyes', 'sore eye', 'pink eye', 'namumulang mata', 'eye infection'] 
        },
        { 
            code: 'K02.9', 
            label: 'Dental caries, unspecified', 
            keywords: ['dental caries', 'tooth decay', 'toothache', 'sakit ng ngipin', 'sirang ngipin', 'dental cavity'] 
        },
        { 
            code: 'M79.1', 
            label: 'Myalgia', 
            keywords: ['myalgia', 'muscle pain', 'body pain', 'sakit ng katawan', 'pananakit ng kalamnan', 'muscle soreness'] 
        },
        { 
            code: 'M19.90', 
            label: 'Unspecified osteoarthritis, unspecified site', 
            keywords: ['osteoarthritis', 'arthritis', 'joint pain', 'sakit sa kasukasuan', 'rheumatism', 'rayuma'] 
        }
    ];

    function suggestIcdCode(isEdit = false) {
        const prefix = isEdit ? 'edit_' : 'add_';
        const symptomsInput = document.getElementById(`${prefix}symptoms`);
        const diagnosisInput = document.getElementById(`${prefix}diagnosis`);
        const icdInput = document.getElementById(`${prefix}icd_code`);

        const symptoms = (symptomsInput?.value || '').trim();
        const diagnosis = (diagnosisInput?.value || '').trim();

        // RESTRICTION: Chief Complaints / Symptoms must be filled in
        if (!symptoms) {
            if (typeof ModalSystem !== 'undefined' && ModalSystem.toast) {
                ModalSystem.toast.warning('Please enter Chief Complaints / Symptoms first before requesting an AI ICD-10 suggestion.', {
                    title: 'Symptoms Required',
                    duration: 4000
                });
            } else {
                alert('Please enter Chief Complaints / Symptoms first before requesting an AI ICD-10 suggestion.');
            }
            if (symptomsInput) {
                symptomsInput.focus();
                symptomsInput.classList.add('ring-2', 'ring-rose-400', 'border-rose-400');
                setTimeout(() => {
                    symptomsInput.classList.remove('ring-2', 'ring-rose-400', 'border-rose-400');
                }, 2500);
            }
            return;
        }

        const symLower = symptoms.toLowerCase();
        const diagLower = diagnosis.toLowerCase();

        let bestMatch = null;
        let highestScore = 0;

        for (const item of ICD10_CLINICAL_DATABASE) {
            let score = 0;

            // Check matching on diagnosis (weighted higher)
            if (diagLower) {
                for (const kw of item.keywords) {
                    if (diagLower === kw) {
                        score += 150; // Exact match on diagnosis
                    } else if (diagLower.includes(kw)) {
                        score += 80 + kw.length;
                    }
                }
            }

            // Check matching on symptoms / complaints
            for (const kw of item.keywords) {
                if (symLower === kw) {
                    score += 120; // Exact match on symptoms
                } else if (symLower.includes(kw)) {
                    score += 50 + kw.length;
                }
            }

            if (score > highestScore) {
                highestScore = score;
                bestMatch = item;
            }
        }

        if (bestMatch && highestScore > 0) {
            if (icdInput) {
                icdInput.value = bestMatch.code;
            }
            if (typeof ModalSystem !== 'undefined' && ModalSystem.toast) {
                ModalSystem.toast.success(`Suggested ICD-10: ${bestMatch.code} (${bestMatch.label})`, { 
                    title: 'AI ICD-10 Match', 
                    duration: 4000 
                });
            }
        } else {
            // General symptom fallback without misleading code
            if (icdInput) {
                icdInput.value = 'R69';
            }
            if (typeof ModalSystem !== 'undefined' && ModalSystem.toast) {
                ModalSystem.toast.info(`No specific code matched "${symptoms}". Assigned R69 (Illness, unspecified). Please refine diagnosis if needed.`, { 
                    title: 'General Clinical Code', 
                    duration: 5000 
                });
            }
        }
    }

    async function saveNewConsultation(event) {
        event.preventDefault();


        // Vital signs fields removed from add form — no validation needed

        const submitBtn = document.getElementById('submitAddBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin mr-1"></i> Saving...`;


        const appointmentId = document.getElementById('add_appointment_id')?.value || null;
        const triageId = document.getElementById('add_triage_id')?.value || null;
        const createPrescription = document.getElementById('add_create_prescription')?.checked || false;
        const createReferral = document.getElementById('add_create_referral')?.checked || false;
        const createImmReferral = document.getElementById('add_create_immunization_referral')?.checked || false;
        const immVaccine = document.getElementById('add_referral_vaccine')?.value || 'Influenza (Flu Shot)';
        const immUrgency = document.getElementById('add_referral_urgency')?.value || 'routine';

        const payload = {
            patient_id: parseInt(document.getElementById('add_patient_id').value),
            employee_id: parseInt(document.getElementById('add_employee_id').value),
            date: document.getElementById('add_date').value,
            time: document.getElementById('add_time').value,
            symptoms: document.getElementById('add_symptoms').value.trim(),
            diagnosis: document.getElementById('add_diagnosis').value.trim(),
            icd_code: document.getElementById('add_icd_code').value.trim(),
            status: document.getElementById('add_status').value,
            treatment_plan: document.getElementById('add_treatment_plan').value.trim(),
            notes: document.getElementById('add_notes').value.trim(),
            follow_up_date: document.getElementById('add_follow_up_date').value || null,
            appointment_id: appointmentId,
            triage_id: triageId
        };

        try {
            const csrfToken = CrudAjax.getCsrfToken();
            const res = await fetch('<?php echo site_url('api/consultations.php'); ?>', { 
                method:'POST', 
                headers:{
                    'Content-Type':'application/json',
                    'X-CSRF-Token': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                }, 
                body:JSON.stringify({ ...payload, csrf_token: csrfToken }) 
            });
            const data = await res.json();
            if (data.success) {
                ModalSystem.toast.success('Consultation created!');
                ModalSystem.close('addConsultationModal');
                
                const rec = data.record || data.data;
                const createdId = rec?.id || rec?.consultation_id || '';
                const patientId = payload.patient_id;

                if (createImmReferral) {
                    try {
                        const pat = PATIENTS_MAP[patientId] || {};
                        const pName = ((pat.first_name || '') + ' ' + (pat.last_name || '')).trim() || ('Patient #' + patientId);
                        const birthYear = pat.date_of_birth ? new Date(pat.date_of_birth).getFullYear() : 1990;
                        const ptType = (new Date().getFullYear() - birthYear >= 60) ? 'senior' : 'adult';
                        await fetch('<?php echo site_url('api/immunization.php?action=create_referral'); ?>', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-Token': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                patient_id: patientId,
                                patient_name: pName,
                                patient_type: ptType,
                                consultation_id: parseInt(createdId) || null,
                                vaccine_requested: immVaccine,
                                urgency: immUrgency,
                                notes: payload.notes || payload.treatment_plan || 'Referred from Doctor Consultation',
                                csrf_token: csrfToken
                            })
                        });
                        ModalSystem.toast.success('Immunization Referral dispatched to Tracker!');
                    } catch (refErr) {
                        console.error('Failed to create immunization referral:', refErr);
                    }
                }

                if (createPrescription) {
                    setTimeout(() => {
                        window.location.href = `prescriptions.php?patient_id=${patientId}&consultation_id=${createdId}&from_consultation=true`;
                    }, 800);
                } else if (createReferral) {
                    setTimeout(() => {
                        window.location.href = `referrals.php?patient_id=${patientId}&consultation_id=${createdId}&from_consultation=true`;
                    }, 800);
                } else {
                    const pat = PATIENTS_MAP[patientId] || {};
                    const doctorSelect = document.getElementById('add_employee_id');
                    const doctorName = doctorSelect?.options[doctorSelect.selectedIndex]?.text.split('(')[0].trim() || 'Attending Doctor';
                    const newRecord = rec || {
                        ...payload,
                        id: parseInt(createdId) || Date.now(),
                        consultation_id: rec?.consultation_id || ('CON-' + (createdId || Date.now())),
                        patient_name: ((pat.first_name || '') + ' ' + (pat.last_name || '')).trim() || ('Patient #' + patientId),
                        patient_code: pat.patient_id || ('P-' + patientId),
                        patient_avatar: (((pat.first_name?.[0] || 'P')) + ((pat.last_name?.[0] || 'T'))).toUpperCase(),
                        doctor_name: doctorName
                    };
                    insertConsultationCard(newRecord);
                    document.getElementById('addConsultationForm').reset();
                }
            } else {
                ModalSystem.toast.error(data.message || 'Failed');
            }
        } catch (err) { ModalSystem.toast.error('Network error'); console.error(err); }
        finally { submitBtn.disabled = false; submitBtn.innerHTML = `<i class="fa-solid fa-check"></i> Save Consultation`; }
    }

    // ============================================================
    // EDIT CONSULTATION
    // ============================================================
    function editConsultation(id) {
        const c = CONSULTATIONS_DATA[id];
        if (!c) { ModalSystem.toast.error('Consultation not found'); return; }

        if (c.status && String(c.status).toLowerCase() === 'completed') {
            const msg = 'This consultation transaction is completed and finalized. Edits are locked for completed records.';
            if (typeof ModalSystem !== 'undefined' && ModalSystem.toast) {
                ModalSystem.toast.warning(msg, { title: 'Transaction Finalized' });
            } else if (typeof toast !== 'undefined') {
                toast.warning(msg);
            } else {
                alert(msg);
            }
            return;
        }

        document.getElementById('edit_id').value = c.id;
        document.getElementById('edit_patient_id').value = c.patient_id;
        document.getElementById('edit_patient_name').value = c.patient_name + ' (' + c.patient_code + ')';
        document.getElementById('edit_appointment_id').value = c.appointment_id || '';
        
        const employeeSelect = document.getElementById('edit_employee_id');
        if (employeeSelect && c.employee_id) {
            const targetId = String(c.employee_id);
            let found = false;
            for (let i = 0; i < employeeSelect.options.length; i++) {
                if (String(employeeSelect.options[i].value) === targetId) { employeeSelect.selectedIndex = i; found = true; break; }
            }
            if (!found) {
                const doctorName = c.doctor_name || '';
                for (let i = 0; i < employeeSelect.options.length; i++) {
                    if (employeeSelect.options[i].text.toLowerCase().includes(doctorName.toLowerCase())) { employeeSelect.selectedIndex = i; break; }
                }
            }
        }
        
        document.getElementById('edit_date').value = c.date;
        document.getElementById('edit_time').value = c.time;
        document.getElementById('edit_symptoms').value = c.symptoms || '';
        document.getElementById('edit_diagnosis').value = c.diagnosis || '';
        document.getElementById('edit_icd_code').value = c.icd_code || '';
        document.getElementById('edit_status').value = c.status || 'completed';
        document.getElementById('edit_treatment_plan').value = c.treatment_plan || c.treatment || '';
        document.getElementById('edit_notes').value = c.notes || '';
        document.getElementById('edit_follow_up_date').value = c.follow_up_date || c.follow_up || '';

        if (c.vital_signs && typeof c.vital_signs === 'object') {
            document.getElementById('edit_bp').value = c.vital_signs.bp || '';
            document.getElementById('edit_hr').value = c.vital_signs.hr || '';
            document.getElementById('edit_temp').value = c.vital_signs.temp || '';
            document.getElementById('edit_weight').value = c.vital_signs.weight || '';
        } else {
            document.getElementById('edit_bp').value = '';
            document.getElementById('edit_hr').value = '';
            document.getElementById('edit_temp').value = '';
            document.getElementById('edit_weight').value = '';
        }

        ModalSystem.open('editConsultationModal');
    }

    // ============================================================
    // SAVE EDITED CONSULTATION
    // ============================================================
    async function saveEditedConsultation(event) {
        event.preventDefault();
        const id = document.getElementById('edit_id').value;

        const bp = document.getElementById('edit_bp').value.trim();
        const hr = document.getElementById('edit_hr').value.trim();
        const temp = document.getElementById('edit_temp').value.trim();
        const weight = document.getElementById('edit_weight').value.trim();

        const vitalError = validateVitalSigns({ bp, hr, temp, weight });
        if (vitalError) {
            ModalSystem.toast.error(vitalError);
            return;
        }

        const submitBtn = document.getElementById('submitEditBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin mr-1"></i> Saving...`;
        let vitalSigns = null;
        if (bp || hr || temp || weight) { vitalSigns = { bp, hr, temp, weight }; }

        const payload = {
            patient_id: parseInt(document.getElementById('edit_patient_id').value),
            employee_id: parseInt(document.getElementById('edit_employee_id').value),
            date: document.getElementById('edit_date').value,
            time: document.getElementById('edit_time').value,
            symptoms: document.getElementById('edit_symptoms').value.trim(),
            diagnosis: document.getElementById('edit_diagnosis').value.trim(),
            icd_code: document.getElementById('edit_icd_code').value.trim(),
            status: document.getElementById('edit_status').value,
            vital_signs: vitalSigns,
            treatment_plan: document.getElementById('edit_treatment_plan').value.trim(),
            notes: document.getElementById('edit_notes').value.trim(),
            follow_up_date: document.getElementById('edit_follow_up_date').value || null,
            appointment_id: document.getElementById('edit_appointment_id')?.value || null
        };

        try {
            const csrfToken = CrudAjax.getCsrfToken();
            const res = await fetch('<?php echo site_url('api/consultations.php?action=update&id='); ?>' + id, { 
                method:'POST', 
                headers:{
                    'Content-Type':'application/json',
                    'X-CSRF-Token': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                }, 
                body:JSON.stringify({ ...payload, csrf_token: csrfToken }) 
            });
            const data = await res.json();
            if (data.success) {
                ModalSystem.toast.success('Consultation updated!');
                ModalSystem.close('editConsultationModal');
                const doctorSelect = document.getElementById('edit_employee_id');
                const doctorName = doctorSelect?.options[doctorSelect.selectedIndex]?.text.split('(')[0].trim() || (CONSULTATIONS_DATA[id]?.doctor_name || 'Medical Staff');
                const rec = data.record || data.data;
                updateConsultationCard(id, rec || { ...payload, doctor_name: doctorName });
            }
            else { ModalSystem.toast.error(data.message || 'Failed'); }
        } catch (err) { ModalSystem.toast.error('Network error'); }
        finally { submitBtn.disabled = false; submitBtn.innerHTML = `<i class="fa-solid fa-check"></i> Save Changes`; }
    }

    // ============================================================
    // CANCEL CONSULTATION
    // ============================================================
    async function cancelConsultation(id) {
        const c = CONSULTATIONS_DATA[id];
        if (c && String(c.status || '').toLowerCase() === 'completed') {
            ModalSystem.toast.error('Completed consultations cannot be cancelled because the medical record is finalized.');
            return;
        }
        ModalSystem.confirm('This consultation record will be cancelled.', async () => {
            try {
                const csrfToken = CrudAjax.getCsrfToken();
                const res = await fetch('<?php echo site_url('api/consultations.php/'); ?>' + id, { 
                    method:'PUT',
                    headers:{
                        'Content-Type':'application/json',
                        'X-CSRF-Token': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ status: 'cancelled', csrf_token: csrfToken })
                });
                const data = await res.json();
                if (data.success) {
                    ModalSystem.toast.success('Consultation cancelled!');
                    const updatedRef = data.record || data.data;
                    if (updatedRef) {
                        const idx = allConsultations.findIndex(c => String(c.id) === String(id));
                        if (idx > -1) allConsultations[idx] = updatedRef;
                        filteredConsultations = [...allConsultations];
                        updateStats();
                        renderTable();
                    } else {
                        setTimeout(() => window.location.reload(), 1000);
                    }
                }
                else { ModalSystem.toast.error(data.message || 'Failed'); }
            } catch (err) { ModalSystem.toast.error('Error cancelling consultation'); }
        }, { title:'Cancel Consultation', confirmText:'Yes, Cancel', type:'danger' });
    }

    // ============================================================
    // FILTERING & SEARCHING
    // ============================================================
    document.getElementById('searchConsultation').addEventListener('input', filterConsultations);
    document.getElementById('filterStatus').addEventListener('change', filterConsultations);
    document.getElementById('filterDoctor').addEventListener('change', filterConsultations);

    function setDateFilter(range) {
        activeDateFilter = range;
        document.querySelectorAll('.date-filter-btn').forEach(btn => btn.classList.remove('active'));
        const indicator = document.getElementById('activeDateFilter');
        const label = document.getElementById('activeDateFilterLabel');
        if (range === 'all') { indicator.classList.add('hidden'); }
        else {
            document.querySelectorAll('.date-filter-btn').forEach(btn => {
                const t = btn.textContent.trim().toLowerCase();
                if ((range==='today'&&t.includes('today'))||(range==='week'&&t.includes('week'))||(range==='month'&&t.includes('month'))||(range==='year'&&t.includes('year'))) btn.classList.add('active');
            });
            label.textContent = {today:'Today',week:'This Week',month:'This Month',year:'This Year'}[range]||range;
            indicator.classList.remove('hidden');
        }
        filterConsultations();
    }

    function matchesDateFilter(d,r){if(!r||r==='all')return true;if(!d)return false;const dt=new Date(d+'T00:00:00'),td=new Date();td.setHours(0,0,0,0);const sw=new Date(td);sw.setDate(sw.getDate()-sw.getDay()+(sw.getDay()===0?-6:1));sw.setHours(0,0,0,0);const sm=new Date(td.getFullYear(),td.getMonth(),1),sy=new Date(td.getFullYear(),0,1);switch(r){case'today':return dt.getTime()===td.getTime();case'week':return dt>=sw&&dt<=td;case'month':return dt>=sm&&dt<=td;case'year':return dt>=sy&&dt<=td;default:return true;}}

 function filterConsultations() {
    const search = document.getElementById('searchConsultation').value.toLowerCase();
    const status = document.getElementById('filterStatus').value.toLowerCase();
    const doctor = document.getElementById('filterDoctor').value.toLowerCase();
    const dateRange = activeDateFilter;
    let visibleCount = 0;

    document.querySelectorAll('.consultation-card').forEach(card => {
        // Get BOTH real data (dataset) AND visible text
        const patientReal = card.dataset.patient || '';
        const patientCode = card.dataset.patientCode || '';
        const diagnosis = card.dataset.diagnosis || '';
        const icd = card.dataset.icd || '';
        
        // Get visible text from the card (masked version)
        const patientVisible = (card.querySelector('.maskable[data-real]')?.textContent || '').toLowerCase();
        const doctorVisible = (card.querySelector('span.maskable[data-real]')?.textContent || '').toLowerCase();
        const consultationId = (card.querySelector('.font-mono')?.textContent || '').toLowerCase();
        
        // Search against BOTH real and masked text
        const matchesSearch = 
            patientReal.includes(search) ||        // Real name from dataset
            patientVisible.includes(search) ||     // Masked name like "j**** g****"
            patientCode.includes(search) ||        // Patient code P-2024-001
            diagnosis.includes(search) || 
            icd.includes(search) ||
            consultationId.includes(search);       // CONS-0001
            
        const matchesStatus = !status || (card.dataset.status || '').toLowerCase() === status;
        const matchesDoctor = !doctor || (card.dataset.doctor || '').toLowerCase().includes(doctor);
        const matchesDate = matchesDateFilter(card.dataset.date, dateRange);

        const isVisible = matchesSearch && matchesStatus && matchesDoctor && matchesDate;
        card.style.display = isVisible ? '' : 'none';
        if (isVisible) visibleCount++;
    });

    document.getElementById('emptyState').style.display = visibleCount === 0 ? 'flex' : 'none';
}
    function changePage(page){if(page<1||page><?php echo $totalPages; ?>)return;window.location.href='?page='+page;}

    const LOGGED_IN_DOCTOR_ID = <?php echo json_encode($loggedInDoctorId); ?>;
    const LOGGED_IN_DOCTOR_NAME = <?php echo json_encode($loggedInDoctorName); ?>;
    const IS_NURSE = <?php echo json_encode($isNurse); ?>;
    const CAN_CREATE_CONSULTATION = <?php echo json_encode($canCreateConsultation); ?>;
    const IS_ADMIN = <?php echo json_encode(str_contains(strtolower($_SESSION['role_description'] ?? $_SESSION['role'] ?? ''), 'admin') || str_contains(strtolower($_SESSION['role_description'] ?? $_SESSION['role'] ?? ''), 'director')); ?>;

    // Safety guard: if a nurse somehow triggers addConsultationModal, block it
    const _origModalOpen = (typeof ModalSystem !== 'undefined' && ModalSystem.open) ? ModalSystem.open.bind(ModalSystem) : null;
    if (!CAN_CREATE_CONSULTATION) {
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof ModalSystem !== 'undefined' && ModalSystem.open) {
                const _safeOpen = ModalSystem.open.bind(ModalSystem);
                ModalSystem.open = function(id) {
                    if (id === 'addConsultationModal') {
                        ModalSystem.toast.warning('Nurses can only perform patient assessments. Consultations are for doctors only.', {title: 'Access Restricted', duration: 4000});
                        return;
                    }
                    _safeOpen(id);
                };
            }
        });
    }

    function lockDoctorSelect(selectId, doctorId, doctorName, isLocked = true) {
        const el = document.getElementById(selectId);
        if (!el) return;

        const targetId = doctorId || LOGGED_IN_DOCTOR_ID;
        const targetName = doctorName || LOGGED_IN_DOCTOR_NAME;

        if (targetId || targetName) {
            let matched = false;
            if (targetId) {
                const idStr = String(targetId);
                for (let i = 0; i < el.options.length; i++) {
                    if (String(el.options[i].value) === idStr) {
                        el.selectedIndex = i;
                        matched = true;
                        break;
                    }
                }
            }
            if (!matched && targetName) {
                for (let i = 0; i < el.options.length; i++) {
                    if (el.options[i].text.toLowerCase().includes(targetName.toLowerCase())) {
                        el.selectedIndex = i;
                        matched = true;
                        break;
                    }
                }
            }
            if (!matched && (targetId || targetName)) {
                const opt = document.createElement('option');
                opt.value = targetId ? String(targetId) : '';
                opt.textContent = targetName ? (targetName.startsWith('Dr.') ? targetName : 'Dr. ' + targetName) : `Doctor #${targetId}`;
                opt.selected = true;
                el.appendChild(opt);
                el.value = opt.value;
            }
        }

        if (isLocked) {
            el.classList.add('bg-slate-100', 'cursor-not-allowed', 'pointer-events-none');
            el.setAttribute('tabindex', '-1');
            
            let badge = el.parentElement.querySelector('.doctor-lock-badge');
            if (!badge) {
                badge = document.createElement('div');
                badge.className = 'doctor-lock-badge text-[10px] font-bold text-teal-700 bg-teal-50 px-2 py-0.5 rounded border border-teal-200 mt-1 flex items-center gap-1';
                badge.innerHTML = '<i class="fa-solid fa-lock text-[9px]"></i> Assigned Attending Doctor (Locked)';
                el.parentElement.appendChild(badge);
            }
        } else {
            el.classList.remove('bg-slate-100', 'cursor-not-allowed', 'pointer-events-none');
            el.removeAttribute('tabindex');
            const badge = el.parentElement.querySelector('.doctor-lock-badge');
            if (badge) badge.remove();
        }
    }

    // ============================================================
    // APPOINTMENT & TRIAGE PRE-FILL
    // ============================================================
    document.addEventListener('DOMContentLoaded',function(){
        // Always enforce logged in doctor pre-selection by default (unlock for admins)
        if (LOGGED_IN_DOCTOR_ID || LOGGED_IN_DOCTOR_NAME) {
            lockDoctorSelect('add_employee_id', LOGGED_IN_DOCTOR_ID, LOGGED_IN_DOCTOR_NAME, !IS_ADMIN);
        }

        const p=new URLSearchParams(window.location.search);
        if(p.get('from_appointment')==='true' || p.get('from_triage')==='true' || p.get('employee_id') || p.get('doctor_name') || (p.get('action')==='new' && p.get('patient_id'))){
            const pid=p.get('patient_id'),aid=p.get('appointment_id'),eid=p.get('employee_id'),dt=p.get('date'),tm=p.get('time'),dn=p.get('doctor_name'),tid=p.get('triage_id');
            setTimeout(()=>{
                ModalSystem.open('addConsultationModal');
                const ps=document.getElementById('add_patient_id');
                if(ps&&pid){
                    let matched = false;
                    for(let o of ps.options){
                        if(String(o.value)===String(pid)){o.selected=true;matched=true;break;}
                    }
                    if(!matched){
                        const opt=document.createElement('option');
                        opt.value=String(pid);
                        opt.textContent=`Patient #${pid}`;
                        opt.selected=true;
                        ps.appendChild(opt);
                    }
                }
                
                // Pre-select and LOCK assigned doctor (unlock for admins/directors)
                lockDoctorSelect('add_employee_id', eid || LOGGED_IN_DOCTOR_ID, dn || LOGGED_IN_DOCTOR_NAME, !IS_ADMIN);

                const di=document.getElementById('add_date');if(di&&dt)di.value=dt;
                const ti=document.getElementById('add_time');if(ti&&tm){const m=tm.match(/(\d{1,2}):(\d{2})\s*(AM|PM)/i);if(m){let h=parseInt(m[1]);if(m[3].toUpperCase()==='PM'&&h!==12)h+=12;if(m[3].toUpperCase()==='AM'&&h===12)h=0;ti.value=`${h.toString().padStart(2,'0')}:${m[2]}`;}else if(tm.includes(':'))ti.value=tm.substring(0,5);else ti.value=new Date().toTimeString().slice(0,5);}
                const ss=document.getElementById('add_status');if(ss)ss.value='completed';
                const ni=document.getElementById('add_notes');if(ni&&aid)ni.value=`Consultation from appointment #${aid}`;
                const ai=document.getElementById('add_appointment_id');if(ai&&aid)ai.value=aid;
                const tri=document.getElementById('add_triage_id');if(tri&&tid)tri.value=tid;
                checkDuplicateConsultation(pid, aid);
                ModalSystem.toast.info('Patient and assigned doctor auto-selected and locked for security',{title:'Auto-filled',duration:3000});
            },500);
        }

        // Check surveillance status if patient pre-loaded
        const initialPid = document.getElementById('add_patient_id')?.value;
        if (initialPid) {
            checkPatientSurveillanceSignals(initialPid);
            checkDuplicateConsultation(initialPid);
        }
    });

    window.COMPLETED_TODAY_PATIENTS = <?php echo json_encode(array_map('intval', array_keys($completedTodayPatientIds))); ?>;
    window.COMPLETED_APPOINTMENT_IDS = <?php echo json_encode(array_map('strval', array_keys($completedAppointmentIds))); ?>;

    function checkDuplicateConsultation(patientId, appointmentId = null) {
        const alertBox = document.getElementById('add_duplicate_consultation_alert');
        const submitBtn = document.getElementById('submitAddBtn');
        if (!alertBox || !submitBtn) return;

        const pid = parseInt(patientId || document.getElementById('add_patient_id')?.value || 0);
        const aid = appointmentId || document.getElementById('add_appointment_id')?.value || null;

        const isPatientCompletedToday = pid > 0 && window.COMPLETED_TODAY_PATIENTS && window.COMPLETED_TODAY_PATIENTS.includes(pid);
        const isApptCompleted = aid && window.COMPLETED_APPOINTMENT_IDS && window.COMPLETED_APPOINTMENT_IDS.includes(String(aid));

        if (isPatientCompletedToday || isApptCompleted) {
            alertBox.classList.remove('hidden');
            submitBtn.disabled = true;
            submitBtn.className = "px-4 py-2 bg-slate-200 text-slate-500 border border-slate-300 rounded-lg cursor-not-allowed text-sm font-semibold flex items-center gap-1.5 opacity-80";
            submitBtn.innerHTML = '<i class="fa-solid fa-lock"></i> Consultation Already Completed Today';
        } else {
            alertBox.classList.add('hidden');
            submitBtn.disabled = false;
            submitBtn.className = "px-4 py-2 bg-brand-dark text-white rounded-lg hover:bg-brand-medium transition text-sm font-semibold flex items-center gap-1.5";
            submitBtn.innerHTML = '<i class="fa-solid fa-check"></i> Save Consultation';
        }
    }

    // ============================================================
    // HEALTH SURVEILLANCE PRIMARY SOURCE BRIDGE
    // ============================================================
    function checkPatientSurveillanceSignals(patientId) {
        const banner = document.getElementById('add_surveillance_barangay_alert');
        if (!banner) return;
        if (!patientId || !PATIENTS_MAP || !PATIENTS_MAP[patientId]) {
            banner.classList.add('hidden');
            return;
        }

        const p = PATIENTS_MAP[patientId];
        const barangay = p.barangay || '';
        if (!barangay || barangay === 'N/A') {
            banner.classList.add('hidden');
            return;
        }

        fetch('<?= site_url("modules/surveillence/api/clinical_bridge.php?action=check_barangay_status&barangay=") ?>' + encodeURIComponent(barangay))
            .then(r => r.json())
            .then(res => {
                if (res.success && res.data && res.data.has_active) {
                    const info = res.data;
                    const diseasesSummary = Object.entries(info.disease_counts).map(([d, c]) => `<strong>${d}</strong>: ${c} case${c > 1 ? 's' : ''}`).join(', ');
                    const isHigh = info.total_cases >= 5;
                    
                    banner.className = `p-3.5 rounded-xl border flex items-start gap-3 text-xs transition mb-4 ${isHigh ? 'bg-red-50 border-red-200 text-red-800' : 'bg-amber-50 border-amber-200 text-amber-800'}`;
                    banner.innerHTML = `
                        <div class="mt-0.5 shrink-0 ${isHigh ? 'text-red-600' : 'text-amber-600'}">
                            <i class="fa-solid fa-triangle-exclamation text-base"></i>
                        </div>
                        <div class="flex-1">
                            <div class="font-bold flex items-center gap-2">
                                <span><i class="fa-solid fa-location-dot mr-1" aria-hidden="true"></i>${p.barangay} — Active Disease Surveillance Notice</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${isHigh ? 'bg-red-200 text-red-800' : 'bg-amber-200 text-amber-800'}">${info.risk_level}</span>
                            </div>
                            <p class="mt-0.5 text-[11px] leading-relaxed">
                                There are currently <strong>${info.total_cases} active reported case(s)</strong> in this patient's barangay (${diseasesSummary}). Watch for common symptoms and early warning signs during physical examination.
                            </p>
                        </div>
                    `;
                    banner.classList.remove('hidden');
                } else {
                    banner.classList.add('hidden');
                }
            })
            .catch(() => {
                banner.classList.add('hidden');
            });
    }

    const SURVEILLANCE_KW = {
        'Dengue': ['dengue', 'denv', 'breakbone'],
        'Influenza': ['influenza', 'flu', 'ari', 'ili', 'pneumonia', 'bronchitis'],
        'Leptospirosis': ['leptospirosis', 'lepto', 'weil'],
        'Tuberculosis': ['tuberculosis', 'ptb', 'tb'],
        'Measles': ['measles', 'tigdas', 'rubeola', 'rubella'],
        'Acute Gastroenteritis': ['gastroenteritis', 'age', 'diarrhea', 'cholera', 'typhoid'],
        'COVID-19': ['covid', 'covid-19', 'sars-cov-2'],
        'Hypertension': ['hypertension', 'htn', 'high blood pressure'],
        'Diabetes': ['diabetes', 'dm', 't2dm', 'hyperglycemia']
    };

    function checkDiagnosisSurveillanceKeyword(diagText) {
        const badge = document.getElementById('add_surveillance_diagnosis_badge');
        const badgeText = document.getElementById('add_surveillance_diagnosis_text');
        if (!badge || !badgeText) return;

        const lower = (diagText || '').toLowerCase().trim();
        if (!lower) {
            badge.classList.add('hidden');
            return;
        }

        let matched = null;
        for (const [disease, kws] of Object.entries(SURVEILLANCE_KW)) {
            if (kws.some(kw => lower.includes(kw))) {
                matched = disease;
                break;
            }
        }

        if (matched) {
            badgeText.innerHTML = `<strong>DOH Surveillance Trigger (${matched}):</strong> Saving will automatically bridge and report this case to District 1 Health Surveillance.`;
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    }

    // ============================================================
    // FORM VALIDATION
    // ============================================================
    function initConsultationValidation(){
        if(typeof ModalSystem==='undefined'||!ModalSystem.validateForm){setTimeout(initConsultationValidation,100);return;}
        ModalSystem.validateForm('addConsultationModal',{fields:{'add_patient_id':{label:'Patient'},'add_employee_id':{label:'Doctor / Staff'},'add_date':{label:'Date'},'add_time':{label:'Time'},'add_diagnosis':{label:'Diagnosis'}},onSubmit:saveNewConsultation});
        ModalSystem.validateForm('editConsultationModal',{fields:{'edit_employee_id':{label:'Doctor / Staff'},'edit_date':{label:'Date'},'edit_time':{label:'Time'},'edit_diagnosis':{label:'Diagnosis'}},onSubmit:saveEditedConsultation});
        console.log('Consultation form validation initialized');
    }
    if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',initConsultationValidation);}else{initConsultationValidation();}
</script>
<?php include_once '../../includes/footer.php'; ?>