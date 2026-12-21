# 🛠️ AI Agent Master Implementation Plan: 5 Sub-Modules Process & Panel Revisions

> **🤖 MANDATORY INSTRUCTIONS FOR AI CODING AGENTS READING THIS FILE:**
> 1. **DO NOT OVER-ENGINEER:** Do not create new frameworks, unnecessary database tables, or complex external dependencies. Work directly within the existing PHP MVC controllers (`app/Controllers/`), models (`app/Models/`), and module view files (`modules/`, `pages/`, `includes/`).
> 2. **PRESERVE EXISTING ARCHITECTURE:** Keep the existing Tailwind CSS styling (`brand-dark`, `brand-medium`, `brand-light`, `brand-border`), `ModalSystem`, `CrudAjax` CSRF token handling, and `EncryptionHelper` intact.
> 3. **FOLLOW EXACT FILE & LINE INSTRUCTIONS:** Execute each task below by inspecting the specified file paths and line ranges, and applying the exact business process guards described.

---

## 🗺️ Master Overview: The 5 Modules, Their Exact Sub-Pages & Correct LGU Process Flow

| Module # | Module Name | Exact Sub-Pages (Sidebar Order) | Correct Step-by-Step LGU Business Process |
| :--- | :--- | :--- | :--- |
| **Module 1** | **Health Center Services** (`modules/healthservices/`) | 1. `patients.php` *(Patient Management)*<br>2. `appointments.php` *(Appointments — Schedule/Slot Based)*<br>3. `triage.php` *(Patient Assessment)*<br>4. `consultations.php` *(Consultations)*<br>5. `prescriptions.php` *(Prescriptions)*<br>6. `referrals.php` *(Referrals)*<br>7. `medical_records.php` *(Patient Visit History)* | **Step 1:** Register / Check-In Patient (`patients.php`) or Book Duty Slot (`appointments.php`) $\rightarrow$ **Step 2:** Mandatory Nurse Vital Signs & Assessment (`triage.php`) $\rightarrow$ **Step 3:** Doctor Consultation (`consultations.php`) $\rightarrow$ **Step 4:** Issue Medicine (`prescriptions.php`) or Outbound Hospital Referral (`referrals.php`) $\rightarrow$ **Step 5:** Log into Structured Visit History Table (`medical_records.php`). |
| **Module 2** | **Immunization & Nutrition** (`modules/immunization/`) | 1. `child_records.php` *(Child & Immunization Registry)*<br>2. `nutrition_assessment.php` *(Nutrition & Growth)*<br>3. `vaccination_tracking.php` *(Vaccination Tracking)*<br>4. `vaccine_inventory.php` *(Vaccine Inventory)* | **Step 1:** Register / Check-In Child (`child_records.php`) $\rightarrow$ **Step 2:** Anthropometric Weight/Height/BMI & Nutritional Status Screening (`nutrition_assessment.php`) $\rightarrow$ **Step 3:** Pre-Vaccination Policy Screening (Temp $<38^\circ\text{C}$, Consent, Active Batch in `vaccine_inventory.php`) & Dose Administration (`vaccination_tracking.php`). |
| **Module 3** | **Health Surveillance** (`modules/surveillence/`) | 1. `case_reports.php` *(Case Reports)*<br>2. `mapping.php` *(Mapping & Clustering)*<br>3. `outbreak_command.php` *(Outbreak Surveillance + `AlertService.php`)* | **Step 1:** Encode Notifiable Contagious Disease Case linked to Patient & Barangay (`case_reports.php`) $\rightarrow$ **Step 2:** CESU Case Verification (`Reported` $\rightarrow$ `Verified` $\rightarrow$ `Confirmed`) $\rightarrow$ **Step 3:** Geo-Cluster Mapping across 188 Caloocan Barangays (`mapping.php`) $\rightarrow$ **Step 4:** DOH PIDSR Statistical Proof ($\mu + 2\sigma$) & Case Evidence Line-List (`outbreak_command.php`). |
| **Module 4** | **Sanitation Permits** (`modules/sanitation/`) | 1. `permit_applications.php` *(Permit Applications)*<br>2. `inspections.php` *(Inspections)*<br>3. `permit_records.php` *(Permit Records)*<br>4. `documents.php` *(Document Vault)*<br>*(Note: `payments.php` removed per Treasury rule)* | **Step 1:** Submit Regulated Business Application + Verify 100% Mandatory PD 856 Policy Requirements (`permit_applications.php` & `documents.php`) $\rightarrow$ **Step 2:** Assign Sanitary Inspector & Conduct Field Inspection (`inspections.php`) $\rightarrow$ **Step 3:** Passing Inspection Score ($\ge 75\%$) Unlocks Official Sanitary Permit (`permit_records.php`). |
| **Module 5** | **Wastewater Services** (`modules/services/`) | 1. `septic_tanks.php` *(Septic Tank Registry)*<br>2. `services_management.php` *(Service Requests & Maintenance)*<br>3. `providers.php` *(LGU Fleet & Accredited Providers)*<br>4. `wastewater_billing.php` *(Fee Schedule & Order of Payment)* | **Step 1:** Register Septic Tank + Verify PD 856 Structural/Setback Policy (`septic_tanks.php`) $\rightarrow$ **Step 2:** Log Desludging/Inspection Request (`services_management.php`) $\rightarrow$ **Step 3:** Issue LGU Regulatory Order of Payment for City Treasury (`wastewater_billing.php`) $\rightarrow$ **Step 4:** Dispatch LGU/Accredited Vacuum Truck (`providers.php`) & Complete Maintenance to Reset 3–5 Year Cycle (`services_management.php`). |

---

## 🌍 PART 0: Global Cross-Cutting Revisions (Scope, User Types, Payment Removal, Reports, Timestamps)

### Task 0.1: Whole Caloocan City Geographic Scope (North & South Caloocan)
* **Panel Requirement:** *"It should cover whole Caloocan scope not South and selected district only."*
* **Source of Truth:** Use [`app/Models/Barangay.php`](file:///opt/lampp/htdocs/capstone/app/Models/Barangay.php), which already defines the complete Caloocan City structure:
  * **District 1:** South Caloocan (Zones 1, 7, 8 — Brgy 1–4, 77–85) & North Caloocan (Zone 16 — Brgy 165–175, 177: Bagumbong, Deparo, Camarin, Kaybiga, Llano)
  * **District 2:** South Caloocan (Zones 2–6, Zones 9–15 — Brgy 5–76, 86–164: Grace Park West/East, Maypajo, Poblacion, Barrio San Jose)
  * **District 3:** North Caloocan (Zone 16 — Brgy 176-A to 176-F Bagong Silang, Brgy 178–188: Tala, Amparo, Pangarap, Malaria)
* **Exact Files & Lines to Fix:**
  1. **[`pages/custom_report.php`](file:///opt/lampp/htdocs/capstone/pages/custom_report.php#L49-L59):**
     * **Find (Lines 49–59):** Hardcoded `'South Sanitation Depot'` and `'Central Health Center'`.
     * **Replace With:** City-wide facility/scope labels:
       * `'Health Center Services' => 'Caloocan City Health Department (North & South Health Centers)'`
       * `'Sanitation Permits' => 'Caloocan City Environmental Sanitation Division (Districts 1, 2 & 3)'`
       * `'Immunization & Nutrition' => 'Caloocan City NIP & Nutrition Division (All 188 Barangays)'`
       * `'Wastewater Services' => 'Caloocan City Wastewater & Septage Management Office'`
       * `'Health Surveillance' => 'Caloocan City Epidemiology & Surveillance Unit (CESU)'`
  2. **[`modules/services/septic_tanks.php`](file:///opt/lampp/htdocs/capstone/modules/services/septic_tanks.php#L522-L554) & Line 613:**
     * **Find (Line 613):** `"Policy Standard: Siphon every 3 yrs for 5+ people; every 5 yrs for 2-4 people. In QC, free every 5 yrs via Maynilad (1626) / Manila Water (1627)."`
     * **Replace With:** `"Caloocan City Policy Standard (PD 856 & RA 9275): Mandatory desludging every 3 years for 5+ occupants or commercial establishments; every 5 years for 1–4 residential occupants across North & South Caloocan (Districts 1, 2 & 3)."`
     * **Update Zone/Barangay Dropdowns (Lines 524–553):** Add a **District / Area filter** (`All Caloocan`, `District 1 (South & North)`, `District 2 (South Caloocan)`, `District 3 (North Caloocan)`) above or grouped within `#tank_zone` and `#tank_barangay`, and include Barangays `176-A` through `176-F` (Bagong Silang) alongside `Barangay 1` to `188`.
  3. **All Module Barangay Dropdowns (`patients.php`, `child_records.php`, `case_reports.php`, `permit_applications.php`, `service_requests.php`):**
     * Ensure every Barangay `<select>` loads all Caloocan Barangays (`Barangay 1` to `Barangay 188` including `176-A` to `176-F`), grouped by `<optgroup label="District 1 - South Caloocan (Zones 1, 7, 8)">`, `<optgroup label="District 1 - North Caloocan (Zone 16)">`, `<optgroup label="District 2 - South Caloocan (Zones 2-6, 9-15)">`, and `<optgroup label="District 3 - North Caloocan (Zone 16)">`.

---

### Task 0.2: Standardize User Types to Exactly 4 Tiers
* **Panel Requirement:** *"User type: system admin, admin, other staff, staff"*
* **Exact Files to Update:**
  1. **[`dev_login.php`](file:///opt/lampp/htdocs/capstone/dev_login.php#L12-L85):**
     * **Remove** the `'Cashier'` entry (Lines 40–48) completely.
     * Organize and label all user accounts clearly under the **4 required `user_type` tiers**:
       1. **`System Admin` (`user_type = 'System Admin'`):**
          * Role: `System Administrator` (Department: `Administration`) — Manages users, roles, system settings, backups, and security logs.
       2. **`Admin` (`user_type = 'Admin'`):**
          * Role: `City Health Admin / Department Head` (e.g., Health Center Director, Sanitation Head, Immunization Head, Wastewater Head, Surveillance Head) — Approves permits/schedules, views all module transactions, generates reports.
       3. **`Other Staff` (`user_type = 'Other Staff'`):**
          * Role: `Medical / Technical Specialist` — Includes `Doctor`, `Dentist`, `Nutritionist`, `Sanitary Inspector`, `Public Health Nurse / Midwife` (performs clinical assessments, consultations, vaccinations, and inspections).
       4. **`Staff` (`user_type = 'Staff'`):**
          * Role: `Health Center Staff / Clerk` — Frontline encoding staff who register patients, check in walk-ins, schedule appointments, and encode permit/service applications.
  2. **[`includes/header.php`](file:///opt/lampp/htdocs/capstone/includes/header.php) & [`management/employees.php`](file:///opt/lampp/htdocs/capstone/management/employees.php) (or role badge display):**
     * Display the standardized User Type badge (`System Admin`, `Admin`, `Other Staff`, `Staff`) alongside the specific job title (`Doctor`, `Nurse`, `Sanitary Inspector`, `Clerk`) so the panel immediately sees the 4 user types in the top header and employee management table.

---

### Task 0.3: Complete Removal of In-System Payment Gateways
* **Panel Requirement:** *"Payment gateways should be in other module not in your project what your module do is only to process an application."*
* **Exact Files & Lines to Fix:**
  1. **[`modules/sanitation/permit_applications.php`](file:///opt/lampp/htdocs/capstone/modules/sanitation/permit_applications.php):**
     * **Lines 255–264 (Inside `#newPermitModal`):** Remove the `Payment Method` `<select id="permit_payment">` (`Cash`, `GCash`, `Bank Transfer`, `Over-the-Counter`). Applications do **not** select a payment gateway on submission.
     * **Lines 388–437 (`#processPaymentModal`) & Lines 442–530 (`#receiptModal`):** Remove `processPaymentModal` (Cash/GCash/Bank Transfer collection) and `receiptModal`.
     * **Lines 1512–1520 & 1885–1893:** Remove the `openProcessPaymentModal()` and `openReceiptModal()` buttons from the permit table actions and view modal. After requirements are verified, the action goes directly to **Assign Inspector (`openAssignInspectorModal`)** $\rightarrow$ **Conduct Inspection** $\rightarrow$ **Approve/Release Permit**.
  2. **[`modules/services/wastewater_billing.php`](file:///opt/lampp/htdocs/capstone/modules/services/wastewater_billing.php) & [`includes/sidebar.php`](file:///opt/lampp/htdocs/capstone/includes/sidebar.php) (Option B — Keep Fee Schedule & Order of Payment, Remove Payment Gateways):**
     * **In [`includes/sidebar.php`](file:///opt/lampp/htdocs/capstone/includes/sidebar.php#L282-L336):**
       * Hide/remove the `Payment Ledger` link (`modules/sanitation/payments.php`, Lines 282–294) from the Sanitation sidebar.
       * In Module 5 (Line 334), rename `<span>Billing</span>` to `<span>Fee Schedule &amp; Order of Payment</span>` (keep `wastewater_billing.php` linked).
     * **In [`modules/services/wastewater_billing.php`](file:///opt/lampp/htdocs/capstone/modules/services/wastewater_billing.php):**
       * Keep the **Fee Structure Reference** (`#feeStructureBody`, Lines 383–448) and **Fee Management Modals** (`#feeStructureModal`, `#addFeeModal`, `#editFeeModal`) intact for Department Heads & Admins.
       * **Lines 473–480:** Remove the `#filterMethod` dropdown (`Over-the-Counter`, `GCash`, `Maya`, `Bank Transfer`).
       * **Lines 583–588 & 1235–1237:** Remove the `processPayment()` (`fa-credit-card`) button. Replace it with a **"Print Order of Payment (Endorse to City Treasury)"** button (`fa-print` / `fa-building-columns`).
       * **Lines 766–770:** Remove the `"Proceed directly to Process Payment after generation"` checkbox (`#quote_auto_pay`).
       * **Lines 831–927 (`#paymentModal`):** Delete the entire `#paymentModal` containing GCash (`gcash.png`), Maya (`maya.png`), Landbank (`landbank.png`), and Over-the-Counter Cash Tendered/Change calculator.

---

### Task 0.4: Module & Transaction Report Generator (`PDF`, `CSV`, `Filter`, `All Report`)
* **Panel Requirement:** *"Check how to create report for module or transaction — Report: PDF, CSV, filter, all report."*
* **Exact Files & Lines to Fix:**
  1. **[`pages/custom_report.php`](file:///opt/lampp/htdocs/capstone/pages/custom_report.php#L61-L78):**
     * **Lines 61–65:** Change `$exportFormats` to:
       ```php
       $exportFormats = [
           'pdf' => 'PDF Document (.pdf)',
           'csv' => 'CSV Spreadsheet (.csv)'
       ];
       ```
     * Ensure `$availableReportTypes` includes `'all'` / `'unified' => 'All Reports (All Modules)'` plus all 5 individual modules (`health_center`, `immunization`, `surveillance`, `sanitation`, `wastewater`).
  2. **[`includes/reports/generate_form.php`](file:///opt/lampp/htdocs/capstone/includes/reports/generate_form.php#L78-L120):**
     * **Lines 86–108:** Replace the 3 format cards (`PDF`, `Excel`, `Word`) with **2 clear cards: `PDF (.pdf)` and `CSV (.csv)`** (`value="pdf"` and `value="csv"`).
     * Add a **Transaction Type Filter** `<select id="reportTransactionType">` that dynamically updates based on the selected Department Module:
       * `unified` (*All Reports*): `All Module Transactions`
       * `health_center`: `All Health Center Transactions`, `Patient Visit History`, `Appointments`, `Patient Assessments (Triage)`, `Consultations`, `Prescriptions`, `Outbound Referrals`
       * `immunization`: `All Immunization & Nutrition`, `Child Registry`, `Vaccination Records`, `Nutrition & Growth Assessments`, `Vaccine Inventory`
       * `surveillance`: `All Surveillance Records`, `Disease Case Reports`, `Outbreak Alerts & Clusters`
       * `sanitation`: `All Sanitation Records`, `Permit Applications`, `Sanitary Inspections`, `Issued Sanitary Permits`
       * `wastewater`: `All Wastewater Records`, `Septic Tank Registry`, `Desludging Service Requests`, `Maintenance Records`
     * Add a **Location / District / Barangay Filter** (`All Caloocan City`, `District 1`, `District 2`, `District 3`, or specific `Barangay`) and **Status Filter** (`All Statuses`, `Completed/Approved`, `Pending`, `Referred/Critical`).
  3. **[`assets/js/pages/custom_report.js`](file:///opt/lampp/htdocs/capstone/assets/js/pages/custom_report.js) & [`api/reports/export.php`](file:///opt/lampp/htdocs/capstone/api/reports/export.php):**
     * Ensure clicking **Export PDF** generates a clean printable/downloadable PDF table of the filtered module transactions with official **Caloocan City Health Department** headers and signature blocks (*Prepared by*, *Noted by*).
     * Ensure clicking **Export CSV** downloads a standard `.csv` file (`text/csv;charset=utf-8;`) of the exact filtered transaction rows.

---

### Task 0.5: Fix Inaccurate Timestamps Across All Modules, APIs & System Logs (`Asia/Manila` / `UTC+08:00`)
* **Panel Requirement:** *"The timestamp is not accurate."*
* **Root Cause Found in Codebase:**
  1. `date_default_timezone_set('Asia/Manila')` is currently only called in [`includes/header.php`](file:///opt/lampp/htdocs/capstone/includes/header.php#L2), **NOT** in [`config/paths.php`](file:///opt/lampp/htdocs/capstone/config/paths.php) or [`config/database.php`](file:///opt/lampp/htdocs/capstone/config/database.php). Every `/api/` endpoint, `login.php`, `logout.php`, and background controller that skips `includes/header.php` defaults to XAMPP's server timezone (`UTC` / `Europe/Berlin`), causing timestamps to be **6 to 8 hours off**!
  2. [`app/Models/ActivityLog.php`](file:///opt/lampp/htdocs/capstone/app/Models/ActivityLog.php#L176) inserts `'created_at' => date('Y-m-d H:i:s')` **without** the `+08:00` timezone offset into Supabase PostgreSQL, while Supabase `DEFAULT now()` columns return UTC timestamps (`+00:00` or naive UTC strings). When rendered with `strtotime()`, UTC timestamps without explicit conversion display 8 hours behind Philippine Standard Time.
* **Exact Files & Lines to Fix:**
  1. **[`config/paths.php`](file:///opt/lampp/htdocs/capstone/config/paths.php#L1-L5) & [`config/database.php`](file:///opt/lampp/htdocs/capstone/config/database.php#L1-L6):**
     * Add `date_default_timezone_set('Asia/Manila');` at **Line 2** of both [`config/paths.php`](file:///opt/lampp/htdocs/capstone/config/paths.php) and [`config/database.php`](file:///opt/lampp/htdocs/capstone/config/database.php) so 100% of web pages, AJAX `/api/` endpoints, CLI scripts, and login/logout handlers run in Philippine Standard Time (`UTC+08:00`).
     * Add a global helper function `format_ph_datetime($timestamp, string $format = 'M d, Y h:i A'): string` in [`config/paths.php`](file:///opt/lampp/htdocs/capstone/config/paths.php):
       ```php
       if (!function_exists('format_ph_datetime')) {
           function format_ph_datetime($ts, string $format = 'M d, Y h:i A'): string {
               if (empty($ts)) return '—';
               try {
                   $str = trim((string)$ts);
                   // If Supabase returns a timestamp without offset (e.g. '2026-10-23 09:15:00' from UTC now()),
                   // or ISO string with Z/+00:00, parse and convert explicitly to Asia/Manila:
                   $hasOffset = (bool)preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $str);
                   $dt = new DateTime($str, new DateTimeZone($hasOffset ? 'UTC' : 'Asia/Manila'));
                   $dt->setTimezone(new DateTimeZone('Asia/Manila'));
                   return $dt->format($format);
               } catch (Throwable $e) {
                   return date($format, strtotime((string)$ts));
               }
           }
       }
       ```
  2. **[`app/Models/ActivityLog.php`](file:///opt/lampp/htdocs/capstone/app/Models/ActivityLog.php#L176) & [`config/database.php`](file:///opt/lampp/htdocs/capstone/config/database.php):**
     * In [`ActivityLog::log()`](file:///opt/lampp/htdocs/capstone/app/Models/ActivityLog.php#L176) (Line 176), change `'created_at' => date('Y-m-d H:i:s')` to explicit ISO-8601 Manila time with offset:
       ```php
       'created_at' => (new DateTime('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d\TH:i:sP')
       ```
     * In [`Database::insert()`](file:///opt/lampp/htdocs/capstone/config/database.php) (when inserting into operational tables if `created_at` is omitted or passed without offset), ensure `Asia/Manila` (`+08:00`) offset is used so Supabase `TIMESTAMPTZ` columns store the exact Philippine time.
  3. **[`management/system_logs.php`](file:///opt/lampp/htdocs/capstone/management/system_logs.php#L296) (Lines 296, 358, 434, 488) & Module Tables:**
     * Replace raw `date('M d, Y h:i A', strtotime($log['created_at']))` with `format_ph_datetime($log['created_at'], 'M d, Y h:i:s A')` across `management/system_logs.php`, `triage.php`, `consultations.php`, `medical_records.php`, `case_reports.php`, `permit_applications.php`, and `wastewater_billing.php`.
     * In any frontend JavaScript `new Date(ts).toLocaleString()` calls, pass `{ timeZone: 'Asia/Manila' }` so client-side modals and tables also render exact Philippine Standard Time.

---

### Task 0.6: Enforce Strict Web-Based LGU Management Scope (Remove "Citizen" User Role & Mobile App Scope Creep)
* **Architectural & Title Basis:**
  * Official Capstone Title: ***"DEVELOPMENT OF A WEB-BASED HEALTH AND SANITATION MANAGEMENT INFORMATION SYSTEM WITH GEMINI-POWERED AI ANALYTICS, DECISION SUPPORT AND AUTOMATED REPORT GENERATION FOR LOCAL GOVERNMENT UNIT"***.
  * This system is strictly an **Internal LGU Management Information System (MIS)** operated by the **4 LGU Staff User Types (`System Admin`, `Admin`, `Other Staff`, `Staff`)**.
  * In the LGU Microservices Architecture ([`TODO.md` Lines 1597–1602](file:///opt/lampp/htdocs/capstone/TODO.md#L1597-L1602)), citizen-facing portals/apps belong to the external **Citizenship Information and Engagement** subsystem, just as payment collection belongs to **Revenue and Treasury Services**.
* **Exact Files & Lines to Fix:**
  1. **[`management/system_logs.php`](file:///opt/lampp/htdocs/capstone/management/system_logs.php#L349-L350):**
     * **Find (Lines 349–350):** `$logRole = $log['role'] ?? 'Citizen';`
     * **Replace With:** `$logRole = $log['role'] ?? 'Staff';` so no activity log ever displays `'Citizen'` as a user role.
  2. **[`TODO.md`](file:///opt/lampp/htdocs/capstone/TODO.md) (Manuscript Alignment when updating documentation):**
     * Remove references to building a standalone *Citizen Mobile Application (React Native)* in Chapter 1 (`Lines 195, 232, 242, 252, 263, 290–303, 328, 347`) and Chapter 3 (`PBI-46 to PBI-52`, `Sprint 6`), or move the Citizen Mobile App to **Out-of-Scope (`Line 304`) / Future Expansion (`Line 166`)**, keeping the focus 100% on the **Web-Based Health and Sanitation Management Information System for LGU Personnel (`System Admin`, `Admin`, `Other Staff`, `Staff`)**.

---

## 🏥 PART 1: Sub-Module 1 — Health Center Services (`modules/healthservices/`)

### Required Step-by-Step Business Process
$$\text{1. Patient Registration/Check-In} \rightarrow \text{2. Appointments} \rightarrow \text{3. Patient Assessment (Nurse)} \rightarrow \text{4. Consultation (Doctor)} \rightarrow \text{5. Prescription / Referral} \rightarrow \text{6. Medical Records (Patient Visit History)}$$

### Task 1.1: Fix Sidebar Menu Order
* **File:** [`includes/sidebar.php`](file:///opt/lampp/htdocs/capstone/includes/sidebar.php#L112-L163)
* **Action:** Reorder the `<a>` links inside `#healthCenterDropdown` (Lines 114–161) to this exact sequence:
  1. `patients.php` — **Patient Management**
  2. `appointments.php` — **Appointments** (`My Appointments` for Doctors)
  3. `triage.php` — **Patient Assessment**
  4. `consultations.php` — **Consultations** (`My Consultations` for Doctors)
  5. `prescriptions.php` — **Prescriptions**
  6. `referrals.php` — **Referrals**
  7. `medical_records.php` — **Patient Visit History** *(rename sidebar label from "Medical Records" to "Patient Visit History" or "Medical Records (Visit History)")*

### Task 1.2: Replace "Mark Doctor Not Available" Button with Schedule & Slot-Based Doctor Availability + Enforce Nurse Assessment First
* **Panel Requirement:** *"The doctor's availability is questionable—it should be based on the schedule of the doctor if he's available, not a clickable button that marks as 'Not Available', because doctors in health centers should not refuse like that; it should be based on their scheduled slot at that health center."*
* **Files:**
  * [`modules/healthservices/appointments.php`](file:///opt/lampp/htdocs/capstone/modules/healthservices/appointments.php)
  * [`modules/healthservices/triage.php`](file:///opt/lampp/htdocs/capstone/modules/healthservices/triage.php)
* **Exact Fixes:**
  1. **DELETE the "Doctor Not Available" Refusal Button & Modal (`appointments.php`):**
     * **Lines 770–774 & 800–808:** Remove the `Doctor Not Available` / `On Hold` / `Reassigned to Other Doctor` refusal badges.
     * **Lines 831–834 & 848–853:** Remove the `<button onclick="requestDoctorNotAvailable(...)">` (`fa-user-slash`) button from the Appointments table actions. Doctors cannot click a button to refuse an already-scheduled appointment.
     * **Lines 1143–1188:** Delete the entire `#markDoctorNotAvailableModal` (`Mark Doctor / Director Not Available` form) and its JS functions (`requestDoctorNotAvailable`, `submitFormalNotAvailableRequest`).
  2. **Implement Schedule & Slot-Based Doctor Availability During Booking (`appointments.php` Lines 971–1007 & `triage.php`):**
     * Define a clean **Health Center Doctor Duty Schedule & Slot Matrix** (`DOCTOR_SCHEDULES` in PHP/JS):
       * Each consulting provider (`Doctor`, `Dentist`, `Nutritionist`, `Nurse/Midwife`) has:
         * `duty_days`: Array of scheduled weekdays (e.g., `['Mon', 'Wed', 'Fri']` or `['Tue', 'Thu']` or `['Mon', 'Tue', 'Wed', 'Thu', 'Fri']`)
         * `sessions`: Morning Session (`08:00 - 12:00`, max `15` slots) and Afternoon Session (`13:00 - 17:00`, max `15` slots)
         * `specialty_services`: Mapped service types (e.g., `Dental Services` $\rightarrow$ Dentist; `General Checkup / Pediatric` $\rightarrow$ Medical Officer; `Prenatal / Vaccination` $\rightarrow$ Public Health Nurse / Midwife).
     * **In `#addAppointmentModal` (`appointments.php` Lines 971–1007):**
       * Reorder fields so the staff/patient selects **1. Service Type**, **2. Appointment Date (`#add_appointment_date`)**, and **3. Time Slot / Session (`08:00 AM - 12:00 PM Morning Slot` or `01:00 PM - 05:00 PM Afternoon Slot`)** FIRST.
       * Based on the selected **Date + Time Slot + Service Type**, dynamically filter `#add_doctor_dropdown` to show:
         * ✅ **On-Duty Doctors with Available Slots:** e.g., `Dr. Juan Dela Cruz — Mon/Wed/Fri Duty (6 / 15 slots booked — 9 slots left)` (Selectable)
         * 🚫 **Off-Duty Doctors (Disabled):** e.g., `Dr. Miguel Reyes — Not Scheduled on Tuesdays (Duty: Mon/Wed/Fri)` (Disabled / Cannot be booked)
         * 🚫 **Full Quota Doctors (Disabled):** e.g., `Dr. Elena Santos — Session Slot Full (15 / 15 booked)` (Disabled / Cannot be booked)
     * **In `triage.php` (When Nurse assigns a walk-in patient to an Attending Doctor):**
       * Show the same live **Today's Duty Schedule & Remaining Slot Counter** beside each doctor in the assignment dropdown so walk-ins can only be assigned to a doctor who is **on duty today** and has **open slot capacity**.
  3. **Stop Scheduled Appointments from Skipping Nurse Assessment (`appointments.php` Lines 842–859 & 1201–1222):**
     * Change Line 854 condition to:
       ```php
       <?php if (($a['status'] === 'approved' || $a['status'] === 'confirmed') && $alreadyFromAssessment): ?>
       ```
       So **Start Consultation** (`fa-stethoscope`) ONLY appears **after** the patient has gone through **Patient Assessment (`triage.php`)**.
     * In `checkInScheduledPatient()` (Line 1201), include `X-CSRF-Token` and `reason_for_visit` when posting to `api/triage-queue.php`.

### Task 1.3: Show "Assessed Patients Waiting for Doctor" Queue & Enforce Assessment Before Consultation
* **File:** [`modules/healthservices/consultations.php`](file:///opt/lampp/htdocs/capstone/modules/healthservices/consultations.php)
* **Exact Fixes:**
  1. **Render `$pendingAssessments` Queue Table (Insert at Line 490, right above `<!-- Search & Filters -->`):**
     * `$pendingAssessments` is already built on lines 296–348 in PHP! Render a clean table titled **"Patients Ready for Consultation (Assessed by Nurse)"** showing:
       `Triage ID | Patient Name & ID | Age/Sex | Recorded Vitals (BP, Temp, HR, Wt/Ht) | Chief Complaint | Priority | Action: [Start Consultation]`.
     * Clicking **Start Consultation** on a row opens `addConsultationModal`, selects the patient, sets `#add_triage_id`, and populates `#assessmentVitalsCard` with the nurse's recorded BP, Temp, HR, Weight/Height, and Chief Complaint.
  2. **Restrict `#add_patient_id` Dropdown in `addConsultationModal` (Line 662):**
     * Build a map of `$assessedPatientVitalsMap` from `$rawTriage` (patients who have an assessment record).
     * In `#add_patient_id` (Line 662), only enable patients who have completed **Patient Assessment (`triage.php`)** (or mark un-assessed patients as `disabled` with `— [Requires Nurse Assessment First]`).
     * In `onchange` of `#add_patient_id`, automatically populate and unhide `#assessmentVitalsCard` using `PENDING_ASSESSMENTS_MAP[this.value]` so the doctor always sees the nurse's recorded vitals inside the modal.

### Task 1.4: Require Consultation Before Prescription & Require Assessment/Consultation Before Referral
* **Files:**
  * [`modules/healthservices/prescriptions.php`](file:///opt/lampp/htdocs/capstone/modules/healthservices/prescriptions.php)
  * [`modules/healthservices/referrals.php`](file:///opt/lampp/htdocs/capstone/modules/healthservices/referrals.php)
* **Exact Fixes:**
  1. **In [`modules/healthservices/prescriptions.php`](file:///opt/lampp/htdocs/capstone/modules/healthservices/prescriptions.php):**
     * Fetch `Consultation` records (`$consultationModel->all()`) in the PHP header and pass `$consultedPatientIds` (map of `patient_id => latest consultation info: doctor_id, diagnosis, date`) to JavaScript.
     * When populating `#rx_patient` in `newPrescriptionModal`, **only allow selecting patients who have a recorded Consultation** (`$consultedPatientIds`), and when a patient is selected, auto-select their consulting doctor in `#rx_doctor` and display their consultation diagnosis.
  2. **In [`modules/healthservices/referrals.php`](file:///opt/lampp/htdocs/capstone/modules/healthservices/referrals.php):**
     * Fetch `Consultation` and `Triage` (`Assessment`) records in the PHP header and pass `$eligibleReferralPatients` (patients who have been assessed in `triage.php` or consulted in `consultations.php`) to JavaScript.
     * In `#newReferralModal` (Lines 371–387):
       * Change the default `#ref_type` option (Line 372) to `<option value="hospital" selected>Outbound Hospital / Facility Referral</option>` and `<option value="specialist">Specialist / Inter-Center Referral</option>` so `#ref_hospital_wrapper` (*e.g., Caloocan City Medical Center - South, Caloocan City North Medical Center*) is shown by default.
       * Restrict `#ref_patient` (`populateFormSelects()` at Line 666) to patients in `$eligibleReferralPatients`, and auto-fill `#ref_diagnosis` and `#ref_from_doctor` from their latest consultation/assessment when selected.

### Task 1.5: Replace "Timeline" with a Structured "Patient Visit History" Table
* **Panel Requirement:** *"It should have a patient visit history not a timeline."*
* **Files:**
  * [`modules/healthservices/medical_records.php`](file:///opt/lampp/htdocs/capstone/modules/healthservices/medical_records.php)
  * [`modules/healthservices/patients.php`](file:///opt/lampp/htdocs/capstone/modules/healthservices/patients.php)
* **Exact Fixes:**
  1. **In [`modules/healthservices/medical_records.php`](file:///opt/lampp/htdocs/capstone/modules/healthservices/medical_records.php):**
     * Change the first tab label from **`Timeline`** to **`Patient Visit History`**.
     * Rewrite `renderTimelineView(timeline, container)` (Lines 898–929) to render a **Patient Visit History Table** (where 1 row = 1 visit encounter) instead of vertical timeline bubbles (`border-l-2`).
     * **Columns for Patient Visit History Table:**
       1. `Visit Date & Time`
       2. `Visit Type / Program` (*General Consultation, Assessment Intake, Immunization, Nutrition, Referral*)
       3. `Chief Complaint / Reason`
       4. `Vital Signs` (*BP, Temp, Weight, Height/BMI*)
       5. `Clinical Diagnosis / Findings`
       6. `Action / Medicine / Referral`
       7. `Attending Staff / Doctor`
  2. **In [`modules/healthservices/patients.php`](file:///opt/lampp/htdocs/capstone/modules/healthservices/patients.php):**
     * In the `viewPatientModal` clinical history tab, render the history as a clean **Visit History Table** (`Date | Visit Type | Complaint/Findings | Provider | Status`) instead of a vertical timeline list.

---

## 💉 PART 2: Sub-Module 2 — Immunization & Nutrition (`modules/immunization/`)

### Required Step-by-Step Business Process
$$\text{1. Child / Patient Check-In (\texttt{child\_records.php})} \rightarrow \text{2. Nutrition & Growth Screening (\texttt{nutrition\_assessment.php})} \rightarrow \text{3. Pre-Vaccine Policy Check \& Dose Administration (\texttt{vaccination\_tracking.php})}$$

### Task 2.1: Reorder Immunization & Nutrition Sidebar Links
* **File:** [`includes/sidebar.php`](file:///opt/lampp/htdocs/capstone/includes/sidebar.php#L181-L207)
* **Action:** Order the links inside `#immunizationDropdown` in logical clinical order:
  1. `child_records.php` — **Child & Immunization Registry**
  2. `nutrition_assessment.php` — **Nutrition & Growth Assessment**
  3. `vaccination_tracking.php` — **Vaccination Tracking**
  4. `vaccine_inventory.php` — **Vaccine Inventory**

### Task 2.2: Auto-Calculate Nutritional Status & Enforce Policy in `nutrition_assessment.php`
* **File:** [`modules/immunization/nutrition_assessment.php`](file:///opt/lampp/htdocs/capstone/modules/immunization/nutrition_assessment.php)
* **Exact Fixes:**
  1. When entering `Weight (kg)` and `Height (cm)` in the Nutrition Assessment modal, automatically calculate `BMI` and auto-select the **Nutritional Status** (`Normal`, `Moderate / Underweight`, `Critical / Severely Wasted`, `Overweight`) and **Risk Level** (`Low`, `Moderate`, `High/Critical`) based on WHO/DOH thresholds so staff cannot accidentally leave an inconsistent status.
  2. Ensure Barangay filters and child records support all **188 Caloocan Barangays (Districts 1, 2, 3)**.

### Task 2.3: Add Mandatory Pre-Vaccination Policy Requirements Checklist in `vaccination_tracking.php`
* **File:** [`modules/immunization/vaccination_tracking.php`](file:///opt/lampp/htdocs/capstone/modules/immunization/vaccination_tracking.php)
* **Exact Fixes:**
  1. Inside the **Record Vaccination / Administer Vaccine** modal, add a mandatory **DOH NIP Pre-Vaccination Screening & Policy Checklist** before the form can be submitted:
     * `<input type="checkbox" required>` **Identity & Age Verified against DOH EPI Target Schedule**
     * `<input type="checkbox" required>` **Pre-Vaccination Vital Screening Passed** *(Temperature $< 38.0^\circ\text{C}$, Weight recorded, no acute contraindications)*
     * `<input type="checkbox" required>` **Parent / Guardian Informed Consent Obtained**
  2. Ensure the selected vaccine batch is validated against active, non-expired stock in `vaccine_inventory.php`.

---

## 🦠 PART 3: Sub-Module 3 — Health Surveillance (`modules/surveillence/`)

### Required Step-by-Step Business Process & Scientific Outbreak Proof
$$\text{1. Clinical Case Intake (\texttt{case\_reports.php})} \rightarrow \text{2. Case Verification (\texttt{Reported} \rightarrow \texttt{Verified} \rightarrow \texttt{Confirmed})} \rightarrow \text{3. Caloocan GIS Mapping (\texttt{mapping.php})} \rightarrow \text{4. Evidence-Based Outbreak Alert (\texttt{outbreak\_command.php})}$$

### Task 3.1: Connect Case Reports to Registered Patients & Enforce Verification Policy
* **File:** [`modules/surveillence/case_reports.php`](file:///opt/lampp/htdocs/capstone/modules/surveillence/case_reports.php)
* **Exact Fixes:**
  1. In the **Report New Case** modal:
     * Load registered patients from `Patient` model (`patients` table) into a searchable `<select>` (or auto-fill `patient_name`, `age`, `gender`, `address`, `barangay`, `contact_number` when a registered patient is selected) so surveillance cases are tied to actual health center patients.
     * Replace any limited barangay dropdown with the full **Caloocan City District 1, 2, 3 (Barangays 1 to 188 / 176-A to 176-F)** selector.
     * Add a **PIDSR Case Reporting Policy Checklist** before submission:
       * `<input type="checkbox" required>` **Clinical Case Definition Met (DOH PIDSR Standard)**
       * `<input type="checkbox" required>` **Onset Date & Barangay Geo-Location Verified**

### Task 3.2: Provide Scientific Proof, Mathematical Basis, and Case Evidence for Outbreak Detection
* **Panel Requirement:** *"How did the system know if it's gonna outbreak now? Is there a proof? You need basis or evidence to make it accurate."*
* **Files:**
  * [`app/services/AlertService.php`](file:///opt/lampp/htdocs/capstone/app/services/AlertService.php)
  * [`modules/surveillence/outbreak_command.php`](file:///opt/lampp/htdocs/capstone/modules/surveillence/outbreak_command.php)
  * [`modules/surveillence/mapping.php`](file:///opt/lampp/htdocs/capstone/modules/surveillence/mapping.php)
* **Why the Panel Questioned It & Exact Fixes to Implement:**
  1. **Remove Non-Contagious Diseases (`Hypertension` & `Diabetes`) from Outbreak Alerts (`AlertService.php` Lines 20–30):**
     * Currently, `AlertService::$trackedDiseases` (Lines 28–29) includes `'Hypertension'` and `'Diabetes Mellitus'`. Those are chronic Non-Communicable Diseases (NCDs) and **cannot cause a contagious outbreak**.
     * **Fix:** Restrict `AlertService::$trackedDiseases` strictly to **DOH PIDSR Contagious / Epidemic-Prone Notifiable Diseases**:
       `['Dengue', 'Measles', 'Leptospirosis', 'Acute Gastroenteritis', 'Influenza', 'Tuberculosis', 'COVID-19']`.
  2. **Remove Arbitrary Manual Threshold Override (`AlertService.php` Lines 105–108):**
     * Remove `$outbreakThreshold = Settings::get('modules.surveillance.outbreak_threshold', 10)` from `getActiveAlerts()` so the system strictly uses the **DOH PIDSR / WHO Epidemiological Formula** computed in `syncThresholdBreaches()`:
       * **12-Week Historical Mean ($\mu$):**
         $$\mu = \frac{1}{12}\sum_{w=1}^{12} C_{t-w}$$
       * **12-Week Sample Standard Deviation ($\sigma$):**
         $$\sigma = \sqrt{\frac{1}{11}\sum_{w=1}^{12} (C_{t-w} - \mu)^2}$$
       * **Watch / Alert Threshold:** $T_{\text{watch}} = \max(2, \text{round}(\mu + 1\sigma))$ (or $\ge 1$ case for Measles — DOH PIDSR Category I Zero-Tolerance)
       * **Outbreak / Epidemic Threshold:** $T_{\text{outbreak}} = \max(3, \text{round}(\mu + 2\sigma))$ (minimum cluster of $\ge 3$ linked cases in the same Zone/Barangay within a 14-day window).
  3. **Return & Display the Exact Mathematical Proof + Patient Evidence Line-List (`AlertService.php` & `outbreak_command.php`):**
     * In `AlertService::getActiveAlerts()`, compute and attach the exact proof fields to every alert object:
       * `mean_12wk` ($\mu$ — 12-week baseline average, e.g., `1.25`)
       * `sd_12wk` ($\sigma$ — 12-week standard deviation, e.g., `0.87`)
       * `formula_used` (`"DOH PIDSR C-SUM / Moving 12-Week Baseline: μ (1.25) + 2σ (1.74) = 3 Cases"`)
       * `evidence_cases`: Array of the actual matching patient case records from `surveillance_cases` (`case_code`, `patient_name`, `age`, `gender`, `barangay`, `onset_date`, `symptoms`, `status`) in that Zone/Barangay that triggered the breach!
     * **In `outbreak_command.php` (Lines 184–245 & `viewAlertDetails()` Modal at Lines 370–409):**
       * Add a **"DOH PIDSR Methodology & Proof Banner"** at the top of the Active Alerts tab explaining the exact mathematical basis ($\text{Watch} = \mu + 1\sigma$, $\text{Outbreak} = \mu + 2\sigma$ with $\ge 3$ clustered cases in 14 days).
       * In the table column `Cases vs Threshold` (Line 224), display the baseline proof underneath:
         `e.g., 5 Cases vs 3 Threshold (12-Wk Baseline: μ = 1.2, σ = 0.9 | Formula: μ + 2σ)`.
       * Inside the **Alert Details Modal (`viewAlertDetails(alert)`)**, display:
         1. **Mathematical Proof Card:** Shows `12-Week Mean (μ)`, `Standard Deviation (σ)`, `Formula (μ + 2σ)`, `Computed Threshold`, and `Current Week Cases`.
         2. **Clinical Evidence Table (Case Line-List):** A table listing the exact patient cases (`Case Code | Patient | Barangay | Onset Date | Symptoms | Verification Status`) that proved the outbreak in that zone!
  4. **Ensure Whole Caloocan City Scope in `mapping.php` & `outbreak_command.php`:**
     * In `outbreak_command.php` Lines 201 & 253, change `"All District 1 zones"` / `"Caloocan District 1 Zones"` to **"All 16 Zones & 188 Barangays (North & South Caloocan — Districts 1, 2 & 3)"**.

---

## 📋 PART 4: Sub-Module 4 — Sanitation Permits (`modules/sanitation/`)

### Required Step-by-Step Business Process
$$\text{1. Permit Application + Policy Requirements Check (\texttt{permit\_applications.php})} \rightarrow \text{2. Assign Inspector \& Conduct Inspection (\texttt{inspections.php})} \rightarrow \text{3. Passed Inspection Unlocks Permit Certificate (\texttt{permit\_records.php})}$$

### Task 4.1: Enforce Strict Policy Requirements Before Application Processing
* **File:** [`modules/sanitation/permit_applications.php`](file:///opt/lampp/htdocs/capstone/modules/sanitation/permit_applications.php)
* **Exact Fixes:**
  1. **Remove Non-Regulated Business Types (Lines 194–200):**
     * Remove `Construction Site`, `Bank / Financial Institution`, `Agricultural`, and generic `Office/Commercial` from `#permit_business_type` (and `#filterType`), keeping only **PD 856 Sanitation Code Regulated Establishments** (*Food Establishment / Restaurant, Bakery, Water Refilling Station, Market Vendor / Supermarket / Abattoir, Beauty Parlor / Salon / Barbershop, Spa / Massage / Therapeutic Clinic, Facial / Skin Clinic, Hotel / Lodging / Condominium, Medical / Dental Clinic / Hospital / Laboratory, Pharmacy, Funeral Parlor, Recreational Facility, Movie House, Industrial Establishment*).
  2. **Require All Policy Requirements to be Checked Before Submitting Application (Lines 1036–1063):**
     * In `renderRequirementsChecklist(businessType)` (Line 1039):
       * Remove `checked` by default so staff must actively verify and check each mandatory policy requirement.
       * Remove `<option value="To Follow / Pending">⏳ To Follow / Pending</option>` (Line 1061) or block form submission / inspector assignment if any mandatory requirement checkbox (`.req-doc-checkbox`) is unchecked!
       * Add a JS validation in the `#newPermitForm` submit handler:
         ```javascript
         const uncheckedReqs = document.querySelectorAll('#permit_requirements_list .req-doc-checkbox:not(:checked)');
         if (uncheckedReqs.length > 0) {
             ModalSystem.toast.warning('All mandatory Sanitation Policy Requirements must be verified and checked before processing the application.');
             return;
         }
         ```
  3. **Add Whole Caloocan Barangay Selector to `#newPermitModal`:**
     * Add/ensure a District/Zone/Barangay selector (`Barangay 1` to `188` across North & South Caloocan) in the application form.

### Task 4.2: Require Passed Inspection Before Approving Permit
* **Files:**
  * [`modules/sanitation/inspections.php`](file:///opt/lampp/htdocs/capstone/modules/sanitation/inspections.php)
  * [`modules/sanitation/permit_records.php`](file:///opt/lampp/htdocs/capstone/modules/sanitation/permit_records.php)
* **Exact Fixes:**
  1. Ensure an application in `permit_applications.php` must first be **Assigned to an Inspector** (`assignInspectorModal`), then inspected in `inspections.php` with a **Passed / Compliant** score (`>= 75%`), which automatically transitions the permit to **Approved / Issued** in `permit_records.php`.

---

## 🚰 PART 5: Sub-Module 5 — Wastewater & Septic Services (`modules/services/`)

### Public LGU Mandate & What Manual Process This Sub-Module Digitizes
* **Legal Basis:** **PD 856 (Code on Sanitation of the Philippines, Chapter XVII — Sewage Collection and Excreta Disposal)**, **RA 9275 (Philippine Clean Water Act)**, and the **Caloocan City Septage Management Ordinance**.
* **Why It Is Strictly Public LGU (Not a Private Plumbing Company):**
  * The **Caloocan City Health Department (Environmental Sanitation Division)** does **not** install new commercial septic tanks, issue commercial sales quotations with 6% sales tax, or collect GCash/Maya payments.
  * Its public health mandate is **preventing waterborne disease outbreaks** (*Cholera, Acute Gastroenteritis, Typhoid, Leptospirosis, Dengue*) by regulating household/establishment septic tanks across all **188 Barangays of North & South Caloocan**, enforcing the mandatory **3-to-5-year desludging cycle**, dispatching LGU/Accredited desludging trucks, and issuing **Regulatory Orders of Payment (OP)** endorsed to the **Caloocan City Treasurer's Office (CTO)**.
* **Required Step-by-Step Public LGU Business Process:**
  $$\text{1. Septic Tank Registration + PD 856 Policy Check (\texttt{septic\_tanks.php})} \rightarrow \text{2. Desludging / Inspection Service Request (\texttt{services\_management.php})} \rightarrow \text{3. Regulatory Fee Schedule \& Order of Payment for Treasury (\texttt{wastewater\_billing.php})} \rightarrow \text{4. LGU / Accredited Provider Dispatch \& Cycle Reset (\texttt{providers.php} \& \texttt{services\_management.php})}$$

---

### Task 5.1: Part 1 — Septic Tank Registry & PD 856 Policy Gate (`septic_tanks.php`)
* **Manual Process Digitized:** Replaces paper sanitary permit logbooks where nobody knew when a tank's 3-to-5-year desludging cycle expired until sewage overflowed into barangay canals.
* **File:** [`modules/services/septic_tanks.php`](file:///opt/lampp/htdocs/capstone/modules/services/septic_tanks.php)
* **Exact Fixes:**
  1. **Add Mandatory PD 856 & RA 9275 Policy Compliance Checklist Inside `#registerTankModal` (Insert around Line 610, before the Submit button):**
     * Add a required **PD 856 Chapter XVII Policy Compliance Checklist** box:
       * `<input type="checkbox" id="policy_chamber_check" required>` **Multi-Chamber Watertight Design Verified** *(Minimum 2–3 chambers reinforced concrete; strictly no bottomless leaching cesspool)*
       * `<input type="checkbox" id="policy_setback_check" required>` **Safe Water Source Setback Verified** *(At least 25 meters away from any water supply well/source per PD 856)*
       * `<input type="checkbox" id="policy_manhole_check" required>` **Accessible Desludging Manhole / Inspection Port** *(Accessible for vacuum truck siphoning hose)*
       * `<input type="checkbox" id="policy_clearance_check" required>` **Caloocan Sanitary / Plumbing Clearance Verified**
     * In `saveTankRegistration(event)`, verify all 4 policy checkboxes are checked before saving the tank registration.
  2. **Replace "In QC" Text with Whole Caloocan City Scope (Line 613 & Lines 524–553):**
     * **Line 613:** Replace *"In QC, free every 5 yrs via Maynilad (1626) / Manila Water (1627)"* with *"Caloocan City Policy Standard (PD 856 & RA 9275): Mandatory desludging every 3 years for 5+ occupants or commercial establishments; every 5 years for 1–4 residential occupants across North & South Caloocan (Districts 1, 2 & 3)."*
     * **Lines 524–553:** Ensure the Zone & Barangay dropdowns cover all **16 Zones** and **188 Barangays** (`Barangay 1` to `188` plus `176-A` to `176-F` Bagong Silang) across Districts 1, 2, and 3.

---

### Task 5.2: Part 2 — Service Requests & Closed-Loop Maintenance (`services_management.php`)
* **Manual Process Digitized:** Replaces walk-in paper request slips and disconnected field job orders with a linked registry lookup that automatically resets the tank's 3-to-5-year compliance cycle upon completion.
* **File:** [`modules/services/services_management.php`](file:///opt/lampp/htdocs/capstone/modules/services/services_management.php)
* **Exact Fixes:**
  1. **Scope Service Types Strictly to Public LGU Regulatory & Desludging Services:**
     * Replace private commercial plumbing labels (*"New Tank Installation"*, *"CCTV Pipe Inspection"*) in the Request & Maintenance dropdowns with Public LGU services:
       * `Residential Desludging / Siphoning (LGU / Accredited Truck)`
       * `Commercial Septage Compliance Desludging`
       * `PD 856 Septic Tank Sanitary Inspection`
       * `Overflow / Sanitary Nuisance Complaint Investigation`
       * `Septage Transport & Disposal Manifest Verification`
  2. **Enforce Registered Tank & Pre-Dispatch Policy Check:**
     * In the **New Service Request** modal, require selecting a registered `Tank ID` from `septic_tanks` (auto-filling Owner, Address, Barangay, and GPS coordinates) and checking a **Pre-Service Policy Verification** checkbox (*Tank is registered under PD 856, vacuum truck hose access confirmed, and Order of Payment issued for City Treasury if applicable*).
  3. **Closed-Loop Compliance Update:**
     * When a Maintenance / Desludging record in Tab 2 (`maintenance`) is marked **`completed`**, ensure it updates the linked tank's `last_maintenance` date to today and status to `good` so [`SepticTankPolicy.php`](file:///opt/lampp/htdocs/capstone/app/Policies/SepticTankPolicy.php) automatically recalculates the next 3-to-5-year due date.

---

### Task 5.3: Part 3 — Accredited Desludging Providers & LGU Fleet (`providers.php`)
* **Manual Process Digitized:** Prevents illegal "colorum" pozo negro trucks from operating and dumping raw sewage into Caloocan waterways by tracking only **LGU CENRO/Sanitation Vacuum Trucks** and **DOH/DENR-Accredited Desludging Providers**.
* **File:** [`modules/services/providers.php`](file:///opt/lampp/htdocs/capstone/modules/services/providers.php)
* **Exact Fixes:**
  1. Update page subtitle and labels to **"LGU Sanitation Fleet & Accredited Desludging Providers (Caloocan City North & South)"** so it is clear these are LGU-regulated/accredited septage haulers and municipal vacuum trucks, not private freelance plumbers.

---

### Task 5.4: Part 4 — Option B: Keep `wastewater_billing.php` as **"Fee Schedule & Order of Payment"** (For Treasury Endorsement Only, Zero Payment Gateways)
* **Manual Process Digitized:** Replaces manual paper fee computation slips with an automated **LGU Ordinance Fee Schedule & Order of Payment (OP) Generator** that computes the exact municipal fee and endorses the citizen to the **Caloocan City Treasurer's Office (CTO)** (since revenue collection belongs to the Treasury module, not the Health/Sanitation module).
* **Files:**
  * [`config/fee_structure.json`](file:///opt/lampp/htdocs/capstone/config/fee_structure.json)
  * [`modules/services/wastewater_billing.php`](file:///opt/lampp/htdocs/capstone/modules/services/wastewater_billing.php)
  * [`includes/sidebar.php`](file:///opt/lampp/htdocs/capstone/includes/sidebar.php#L332-L335)
* **Exact Fixes:**
  1. **Replace Commercial Plumbing Rates with Public LGU Ordinance Fees in [`config/fee_structure.json`](file:///opt/lampp/htdocs/capstone/config/fee_structure.json) and `$defaultFees` in [`wastewater_billing.php`](file:///opt/lampp/htdocs/capstone/modules/services/wastewater_billing.php#L29-L38):**
     * Remove `"Installation (New Tank)"` (`₱5,000`), `"Pipe Inspection (CCTV)"` (`₱600`), and `"Wastewater Treatment"` (`₱3,000`).
     * Replace with official **Caloocan City Environmental Sanitation & Septage Regulatory Fees**:
       ```json
       [
           {
               "category": "Septic Tank Sanitary Inspection & Registration",
               "base_fee": 300.00,
               "per_unit": "Per Tank",
               "description": "Mandatory PD 856 structural, chamber, and setback inspection"
           },
           {
               "category": "Residential Desludging Service (Subsidized LGU Rate)",
               "base_fee": 1200.00,
               "per_unit": "Up to 5 cu.m.",
               "description": "LGU / Accredited vacuum truck desludging for residential households"
           },
           {
               "category": "Commercial / Institutional Desludging Compliance",
               "base_fee": 2000.00,
               "per_unit": "Up to 5 cu.m.",
               "description": "Mandatory 3-year septage desludging & manifest verification for businesses"
           },
           {
               "category": "Septage Transport & Disposal Manifest Clearance",
               "base_fee": 500.00,
               "per_unit": "Per Trip",
               "description": "Regulatory environmental clearance for septage hauling & treatment disposal"
           },
           {
               "category": "Re-Inspection / Sanitary Notice Compliance Verification",
               "base_fee": 400.00,
               "per_unit": "Per Visit",
               "description": "Follow-up sanitary inspection after rectification of septic defects"
           },
           {
               "category": "Public Drainage / Overflow Nuisance Investigation",
               "base_fee": 0.00,
               "per_unit": "Free Public Service",
               "description": "Emergency barangay public health & sanitation complaint investigation"
           }
       ]
       ```
  2. **Remove Commercial "6% Tax" & Rename "Quotation / Invoice" to "Order of Payment (OP)" in [`modules/services/wastewater_billing.php`](file:///opt/lampp/htdocs/capstone/modules/services/wastewater_billing.php):**
     * **Page Header & Sidebar (`includes/sidebar.php` Line 334 & `wastewater_billing.php` Line 290):**
       * Rename sidebar link from `Billing` to **`Fee Schedule & Order of Payment`**.
       * Change page title/header to **`Municipal Fee Schedule & Order of Payment (Endorsed to City Treasury)`**.
       * Add an info banner at the top: *"🏛️ LGU Treasury Policy: This module only assesses regulatory wastewater/septage fees based on the Municipal Fee Structure and issues an **Order of Payment (OP)**. Actual payment collection and Official Receipt (OR) issuance are processed exclusively at the **Caloocan City Treasurer's Office (CTO)**."*
     * **Remove 6% Commercial Tax (`wastewater_billing.php` Lines 403, 748, 821, and JS `updateQuotePricing()`):**
       * LGU regulatory fees under the Local Government Code are **exempt from 6% commercial sales tax**. Set `$tax = 0` (`total = base_fee`) and change Line 403 to `"Official LGU Ordinance Tariff Schedule (Exempt from Commercial Tax — Payable at Caloocan City Treasurer's Office)"`.
     * **Rename "Generate Quotation" (`#quotationModal`, Lines 495–498 & 634–783) to "Issue Order of Payment":**
       * Change button text from `Generate Quotation` to **`Issue Order of Payment`**.
       * Change table headers (Lines 516–524) from `Invoice ID | Client | Service | Total | Due Date | Status | Payment | Actions` to **`OP No. | Applicant / Owner | Regulatory Service | Assessed Fee | Validity Date | Treasury Status | Endorsement | Actions`**.
     * **Delete `#paymentModal` and Payment Gateways (Lines 473–480, 583–588, 766–770, 831–927):**
       * Delete `#paymentModal` (GCash, Maya, Landbank, Over-the-Counter Cash Tendered calculator) and `#filterMethod`.
       * In the table row actions (Line 583), replace the `Pay` credit card button with a **"Print Order of Payment (For CTO Cashier)"** button that opens `#viewInvoiceModal` formatted as an official **Caloocan City Health & Sanitation Department — Order of Payment Slip** to be presented to the **City Treasurer's Office**.

---

## ✅ Final Verification Checklist for the AI Agent

After implementing Parts 0 through 5, run these checks:
1. **PHP Syntax Check:** Run `/opt/lampp/bin/php -l` on every modified `.php` file to ensure `0` syntax errors.
2. **No Payment Gateways Check:** Run `grep -rn "GCash\|Maya\|processPaymentModal\|#paymentModal" modules/` and verify that no payment gateway modals remain in `permit_applications.php` or `wastewater_billing.php`.
3. **No "In QC" or "South Sanitation Depot" Check:** Run `grep -rn "In QC\|South Sanitation Depot" modules/ pages/` and verify `0` matches.
4. **Process Order Check:** Verify `includes/sidebar.php` displays links in exact chronological workflow order for both `Health Center Services` and `Immunization & Nutrition`, and renames Wastewater `Billing` to `Fee Schedule & Order of Payment`.

