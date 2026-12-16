# GSMS Health & Sanitation — BPMN 2.0 Diagram Creation Guide

> **Scope:** Complete, codebase-verified guide for creating **6 BPMN 2.0 diagrams** for the **Government Service Management System (GSMS) — Health & Sanitation Management Module**:
> 1. **Module 1:** Health Center Services
> 2. **Module 2:** Immunization & Nutrition
> 3. **Module 3:** Disease Surveillance & AI/DSS Analytics
> 4. **Module 4:** Sanitation Permits & Inspections
> 5. **Module 5:** Wastewater & Septic Management
> 6. **Integrated Collaboration Diagram:** End-to-End Multi-Pool View (All 5 Modules + External Microservices: Master Citizen Registry, Central Treasury, and BPLO)

Every pool, lane, task, gateway, data store, and message flow below is grounded directly in the verified codebase (`modules/`, `api/`, `app/Controllers/`, `app/Policies/`, `app/services/`, and `docs/`).

---

## Part 1: BPMN 2.0 Foundations, Tooling & Project Standards

### 1.1 Recommended Free BPMN 2.0 Tools

| Tool | Best For | Export Formats | Cost |
| :--- | :--- | :--- | :--- |
| **Draw.io / diagrams.net** (Enable **BPMN 2.0** shape library via *More Shapes → Business → BPMN 2.0*) | Fastest visual layout for capstone manuscripts & defense slides; total control over colors, fonts, and page sizing | PNG (300 DPI), SVG, PDF, `.drawio` | Free |
| **Camunda Modeler** (Desktop) or **demo.bpmn.io** (Web) | Strict BPMN 2.0 XML syntax enforcement (automatically prevents illegal sequence flows across pools) | `.bpmn` (XML), SVG, PNG | Free |
| **Bizagi Modeler** (Windows) | Built-in BPMN 2.0 validator + auto-generated Word/PDF process documentation | `.bpm`, `.bpmn`, PNG, Word, PDF | Free (account required) |

> **Recommendation for Capstone:** Draft and validate logic in **bpmn.io** (or **Camunda Modeler**) if your adviser requires `.bpmn` XML or strict spec validation, or draw directly in **Draw.io** with the **BPMN 2.0** library for clean, high-resolution manuscript figures.

---

### 1.2 BPMN 2.0 Notation Cheat Sheet (Tailored to GSMS)

| Category | Symbol / Type | When to Use in GSMS |
| :--- | :--- | :--- |
| **Start Events** | **None Start Event** (thin green/plain circle) | Walk-in arrival, manual staff intake, septic tank registration |
| | **Message Start Event** (circle with unfilled envelope) | Incoming API request (e.g., BPLO clearance query), Treasury webhook, cross-module referral |
| | **Timer Start Event** (circle with clock) | Expiring permit 30-day renewal window, periodic 12-week 2-SD surveillance sync, scheduled follow-up |
| **Intermediate Events** | **Message Catch / Throw** (double circle + envelope) | Waiting for Treasury payment webhook / sending invoice to Treasury |
| | **Timer Intermediate Event** (double circle + clock) | 15-day Sanitary Order compliance period (R16), 14-day spatial cluster window |
| **End Events** | **None End Event** (thick red/bold circle) | Normal process completion (consultation completed, permit issued, tank reset to `good`) |
| | **Message End Event** (thick circle + filled envelope) | Returning JSON clearance status to BPLO, sending referral/alert to another pool |
| | **Error / Escalation End Event** (thick circle + lightning/arrow) | Rejected permit, deferred febrile vaccination, HTTP 409/422 blocked duplicate |
| **Activities (Tasks)** | **User Task** (rounded rectangle + person icon) | Staff/Nurse/Doctor/Inspector UI action (e.g., *Record Vital Signs*, *Conduct Field Inspection*) |
| | **Service Task** (rounded rectangle + gear icon) | Automated PHP/API/DB logic (e.g., *Calculate 2-SD Threshold*, *Auto-Decrement Vaccine Stock*) |
| | **Manual Task** (rounded rectangle + hand icon) | Offline physical work (e.g., *Administer Vaccine*, *Physical Septic Siphoning*, *Pay OTC at CTO*) |
| | **Collapsed Sub-Process** (rounded rectangle + `[+]` box) | Used in the **Integrated Diagram** to represent each of the 5 modules without clutter |
| **Gateways** | **Exclusive Gateway (`XOR` — diamond with `X`)** | Exactly **one** branch is taken (e.g., *Patient Exists?*, *Inspection Verdict?*, *Temp ≥ 38.0°C?*) |
| | **Parallel Gateway (`AND` — diamond with `+`)** | **All** outgoing branches run concurrently (e.g., *Immunization* & *Nutrition* parallel tracks; *Service Request* auto-creating `maintenance_records` + `wastewater_invoices`) |
| | **Inclusive Gateway (`OR` — diamond with `O`)** | **One or more** branches may execute (e.g., Post-consultation: Prescription, Referral, and/or Immunization Referral) |
| **Swimlanes** | **Pool** (large outer container) | Independent organization or external system (**Citizen/Applicant**, **GSMS**, **Master Citizen Registry**, **Central Treasury**, **BPLO**) |
| | **Lane** (horizontal subdivision inside a Pool) | Internal user role/tier inside GSMS (e.g., *Frontdesk / Clerk*, *Nurse / Triage*, *Doctor*, *Sanitary Inspector*, *Admin / Dept Head*, *Automated System*) |
| **Flows & Data** | **Sequence Flow** (solid line + solid arrow `───▶`) | Order of execution **strictly inside one Pool** (may cross Lanes, **never** cross Pools) |
| | **Message Flow** (dashed line + open circle start + open arrow `o - - ▶`) | Communication **strictly between different Pools** (API calls, webhooks, physical forms/receipts) |
| | **Data Store** (cylinder) / **Data Object** (folded page) | Supabase PostgreSQL tables (`public.permits`, `public.consultations`), JSON catalogs (`fee_structure.json`), printed documents (*Order of Payment*, *Sanitary Permit Certificate*) |

---

### 1.3 Five Golden BPMN 2.0 Rules (Avoid Panelist Deductions)

1. **Never cross a Pool boundary with a Sequence Flow (`───▶`).** Use **Message Flows (`o - - ▶`)** between Pools (e.g., GSMS ↔ Central Treasury, GSMS ↔ Citizen, BPLO ↔ GSMS).
2. **Keep Citizens/Applicants in a separate External Pool.** Per `recommended_process_revisions.md` and `docs/RESEARCH_BASIS_LOCAL_POLICIES.md`, citizens and business owners **never log into the internal GSMS web application**. Model them as a collapsed (Black-Box) or minimal External Pool exchanging Message Flows with GSMS staff.
3. **Always label every outgoing branch of an Exclusive (`XOR`) or Inclusive (`OR`) Gateway** (e.g., `[Yes]` / `[No]`, `[Compliant]` / `[Partially Compliant]` / `[Non-Compliant]`).
4. **Match Parallel (`AND`) splits with Parallel (`AND`) joins** when branches reconverge, and use **Action Verb + Noun** naming for every task (e.g., *Register Patient*, *Verify Payment O.R.*, not *Patient Screen*).
5. **Every process must have at least one Start Event and one End Event**, flowing consistently **left-to-right** so reviewers can read each diagram without backtracking.

---

## Part 2: Individual Module BPMN 2.0 Blueprints

---

### Module 1: Health Center Services

#### 1. Scope & Codebase Anchors
* **Modules & APIs:** `modules/healthservices/{patients,appointments,triage,consultations,prescriptions,referrals,medical_records}.php`, `api/{patients,appointments,triage-queue,triage,consultations,prescriptions,referrals,drugs}.php`, `app/services/DoctorScheduleService.php`, `app/helpers/HealthPolicy.php`.
* **Key Policy Rules:**
  * **R1:** Both walk-in and scheduled patients enter the **same Nurse Triage / Assessment queue** before consultation.
  * **R2:** **Patient Visit History** (`medical_records.php`) is auto-aggregated read-only across clinical tables; patient deletion is blocked (HTTP 403).
  * **R4:** Emergency referrals may be issued directly from Nurse Assessment when `HealthPolicy::allowEmergencyReferralFromAssessment()` is enabled.
  * **R5:** Prescriptions require a prior consultation; refill validity defaults to 90 days (`HealthPolicy::refillConsultValidityDays()`).

#### 2. Pools & Swimlanes Setup
* **External Pool A (Collapsed/Black-Box):** `Patient / Citizen`
* **External Pool B (Collapsed/Black-Box):** `Master Citizen Registry (External API)` *(simulated via `api/v1/citizens.php`)*
* **Main Pool (White-Box):** `GSMS — Health Center Services`
  * **Lane 1:** `Frontdesk / Clerks` *(Appointment Clerk, Medical Records Clerk — Tier: Staff)*
  * **Lane 2:** `Nurse / Triage Intake` *(Nurse, Midwife — Tier: Other Staff)*
  * **Lane 3:** `Doctor / Clinician` *(Doctor, Dentist — Tier: Other Staff)*
  * **Lane 4:** `Automated System Services` *(Controllers, DSS, Schedule Validator, ClinicalSurveillanceService)*

#### 3. Visual Flow Preview (Mermaid)
```mermaid
flowchart LR
    subgraph EXT["External Pools"]
        PAT["Patient / Citizen"]
        MCR["Master Citizen Registry API"]
    end

    subgraph HC["GSMS — Health Center Services"]
        subgraph L1["Lane 1: Frontdesk / Clerks"]
            S1(("Start: Walk-in / Appt"))
            T1["Search Patient Record"]
            G1{"XOR: Patient Exists?"}
            T2["Register New Patient"]
            G2{"XOR: Visit Type?"}
            T3["Book Scheduled Appointment"]
            T4["Approve & Check-in on Arrival"]
            T5["1-Click Walk-in Check-in"]
        end

        subgraph L4["Lane 4: Automated System Services"]
            SYS1["Validate Schedule, Quota & AM/PM Capacity"]
            SYS2["Enqueue in triage_queue (status: waiting)"]
            SYS3["Compute DSS Triage Priority & Save assessment"]
            SYS4["Verify Assessment-First Guard & Save consultation"]
            SYS5["Sync ClinicalSurveillanceService & Auto-Complete Appt"]
            SYS6["Auto-Aggregate Longitudinal Visit History"]
        end

        subgraph L2["Lane 2: Nurse / Triage Intake"]
            T6["Call Next Patient (Exclude Imm/Nutr)"]
            T7["Record Vitals, Symptoms & Confirm/Override Priority"]
            G3{"XOR: Emergency Referral Needed? (R4)"}
        end

        subgraph L3["Lane 3: Doctor / Clinician"]
            T8["Conduct Consultation & Enter Diagnosis/ICD-10"]
            G4{"OR: Post-Consult Orders"}
            T9["Create Prescription (Valid Consult R5)"]
            T10["Dispense Medication"]
            T11["Create Hospital / Specialist Referral"]
            T12["Queue Immunization Referral"]
            E1(("End: Visit Complete"))
            E2(("End: Referred Out"))
        end
    end

    PAT -.->|"Arrives / Requests Appt"| S1
    T2 -.->|"GET /api/v1/citizens.php"| MCR
    S1 --> T1 --> G1
    G1 -->|"No"| T2 --> G2
    G1 -->|"Yes"| G2
    G2 -->|"Scheduled"| T3 --> SYS1 --> T4 --> SYS2
    G2 -->|"Walk-in"| T5 --> SYS2
    SYS2 --> T6 --> T7 --> SYS3 --> G3
    G3 -->|"Yes (Critical)"| T11
    G3 -->|"No (Standard)"| T8 --> SYS4 --> SYS5 --> G4
    G4 -->|"Rx Needed"| T9 --> T10 --> SYS6
    G4 -->|"Referral Needed"| T11 --> E2
    G4 -->|"Imm Referral"| T12 --> SYS6
    G4 -->|"Consult Only"| SYS6
    SYS6 --> E1
```

#### 4. Element-by-Element BPMN 2.0 Specification Table

| ID | BPMN 2.0 Symbol | Lane / Pool | Label | Gateways / Guard Conditions & Data Stores | Codebase Reference |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `HC-01` | None Start Event | Frontdesk / Clerks | Patient Arrives or Requests Appointment | Triggered by walk-in, scheduled visit, or critical nutrition referral | `patients.php`, `appointments.php` |
| `HC-02` | User Task | Frontdesk / Clerks | Search Patient Record | Reads `public.patients` | `api/patients.php` |
| `HC-03` | Exclusive Gateway (`XOR`) | Frontdesk / Clerks | Patient Exists? | `[No]` → `HC-04`; `[Yes]` → `HC-05` | `PatientController::store()` |
| `HC-04` | User Task + Service Task | Frontdesk / System | Register New Patient & Lookup Citizen ID | Blocks duplicate `first_name + last_name` (HTTP 409); encrypts PII; writes `public.patients` (`P-2024-XXX`); optional Message Flow to Master Citizen Registry | `PatientController.php:132-152`, `api/v1/citizens.php` |
| `HC-05` | Exclusive Gateway (`XOR`) | Frontdesk / Clerks | Walk-in or Scheduled? | `[Scheduled]` → `HC-06`; `[Walk-in]` → `HC-08` | `appointments.php` |
| `HC-06` | User Task + Service Task | Frontdesk / System | Book Appointment & Validate Doctor Schedule | `DoctorScheduleService` checks online booking enabled, daily quota (50), duty day (`doctor_schedules.json`), AM/PM session capacity (8 slots); writes `public.appointments` (`pending` → `approved`) | `AppointmentController.php`, `DoctorScheduleService.php` |
| `HC-07` | Intermediate Message Catch | Frontdesk / Clerks | Patient Arrives for Appointment | Staff clicks Check-in (`checkInScheduledPatient()`) → routes to same triage queue (R1) | `appointments.php` |
| `HC-08` | Service Task | Automated System | Enqueue Patient in Triage Queue | Blocks duplicate active check-in today for same `reason_for_visit` (HTTP 409); writes `public.triage_queue` (`Q-YYYYMMDD-XXX`, `waiting`) | `TriageQueueController::store()` |
| `HC-09` | User Task | Nurse / Triage | Call Next Patient & Record Vital Signs | `call-next` excludes Immunization/Nutrition reasons; transitions `triage_queue` to `in_triage` | `TriageQueueController::nextPatient()`, `triage.php` |
| `HC-10` | Service Task | Automated System | Suggest DSS Priority & Save Assessment | Auto-flags `critical`/`high`/`medium`/`low` from Temp, SpO₂, BP, HR; nurse may override; writes `public.assessment` (`TRG-XXXX`, `triaged`), marks `triage_queue` `completed` | `triage.php:1262`, `TriageController::store()` |
| `HC-11` | Exclusive Gateway (`XOR`) | Nurse / Triage | Emergency Referral from Assessment? (R4) | `[Yes & Policy Enabled]` → `HC-16` (Emergency Referral); `[No]` → `HC-12` | `HealthPolicy.php`, `referrals.php:713-731` |
| `HC-12` | User Task | Doctor / Clinician | Conduct Consultation & Record Diagnosis | Selects assessed patient; enters symptoms, diagnosis, ICD-10, treatment plan | `consultations.php` |
| `HC-13` | Service Task | Automated System | Enforce Assessment Guard, Save Consultation & Sync | Blocks if no `assessment` row (HTTP 422) or already consulted today (HTTP 409); locks edits once `completed` (HTTP 403); updates `appointments` & `assessment`; invokes `ClinicalSurveillanceService` | `ConsultationController::store()`, `ClinicalSurveillanceService.php` |
| `HC-14` | Inclusive Gateway (`OR`) | Doctor / Clinician | Post-Consultation Actions | One or more: `[Prescription]`, `[Outbound Referral]`, `[Immunization Referral]`, `[None]` | `consultations.php:1696-1734` |
| `HC-15` | User Task → Manual Task | Doctor / Staff | Issue & Dispense Prescription | Enforces consulted-patient gate & 90-day refill validity (R5); reads `storage/medicine_inventory.json`; writes `public.prescriptions` (`pending` → `dispensed`) | `prescriptions.php`, `PrescriptionController.php`, `api/drugs.php` |
| `HC-16` | User Task | Doctor / Nurse | Create & Track Outbound Referral | Writes `public.referrals` (`pending` → `accepted` → `completed` / `rejected`) | `referrals.php`, `ReferralController.php` |
| `HC-17` | Send Task / Message Throw | Doctor / System | Queue Immunization Referral | Writes `public.immunization_referrals` (`pending`) for Module 2 | `api/immunization.php?action=create_referral` |
| `HC-18` | Service Task → None End Event | Automated System | Auto-Aggregate Visit History & Close Visit | Read-only aggregation in `medical_records.php` (R2); logs to `public.activity_logs` | `Patient::getHistory()`, `medical_records.php` |

#### 5. Step-by-Step Drawing Guide (Module 1)
1. **Create 3 Pools:** Place `Patient / Citizen` (collapsed) at the top, `GSMS — Health Center Services` (with 4 horizontal lanes) in the middle, and `Master Citizen Registry` (collapsed) at the bottom.
2. **Draw Intake & Scheduling (Left):** Start in *Frontdesk* with `HC-01` → `HC-02` → `XOR` (`Patient Exists?`). Drop a dashed **Message Flow** from *Register New Patient* down to `Master Citizen Registry` and back.
3. **Unify Walk-in & Scheduled Queues (R1):** Merge both the Walk-in and Approved-Appointment paths into a single `XOR` merge gateway feeding `Enqueue in triage_queue` in the *Automated System* lane.
4. **Draw Triage & DSS Loop:** Move up to *Nurse / Triage* for `Call Next` and `Record Vitals`, drop down to *Automated System* for `Compute DSS Priority & Save assessment`, then place the **R4 Emergency Referral `XOR`** before entering the *Doctor* lane.
5. **Use an Inclusive (`OR`) Split & Join for Post-Consult Orders:** After `Save Consultation`, draw an `OR` gateway (`O`) branching to *Prescription*, *Referral*, *Immunization Referral*, and *Direct Close*, converging into `Auto-Aggregate Visit History` → End Event.
6. **Attach Data Stores:** Place cylinder icons along the bottom edge of the *Automated System* lane for `patients`, `triage_queue`, `assessment`, `appointments`, `consultations`, `prescriptions`, `referrals`, and `medicine_inventory.json`.

---

### Module 2: Immunization & Nutrition

#### 1. Scope & Codebase Anchors
* **Modules & APIs:** `modules/immunization/{child_records,vaccination_tracking,nutrition_assessment,vaccine_inventory}.php` (`growth_charts.php` redirects to `nutrition_assessment.php?open_growth=1`), `api/{immunization,immunization_clearance,nutrition,growth,inventory}.php`.
* **Key Policy Rules:**
  * **R8 (Parallel Programs):** Immunization and Nutrition run as **two independent parallel tracks** sharing the same Child/Patient Registry—there is **no** mandatory nutrition-before-vaccine gate.
  * **DOH NIP 3-Check Safety Gate:** Pre-vaccination screening (`temp < 38.0°C`), identity/allergy verification, and informed consent are all mandatory before recording a dose.
  * **Auto-Cascades:** Recording a dose recalculates 14-dose DOH EPI compliance %, decrements `vaccine_inventory.quantity` by 1, and completes `immunization_referrals`, `triage_queue`, and `assessment`.

#### 2. Pools & Swimlanes Setup
* **External Pool (Collapsed):** `Child / Adult Patient & Parent/Guardian`
* **Main Pool (White-Box):** `GSMS — Immunization & Nutrition`
  * **Lane 1:** `Immunization Staff / Midwife / Nurse` *(Tier: Staff / Other Staff)*
  * **Lane 2:** `Nutritionist / BNS` *(Tier: Other Staff)*
  * **Lane 3:** `Admin / Immunization Coordinator` *(Tier: Admin)*
  * **Lane 4:** `Automated System Services` *(Child Sync, EPI Compliance, WHO Percentile/BMI Engine, Stock Auto-Decrement)*

#### 3. Visual Flow Preview (Mermaid)
```mermaid
flowchart LR
    subgraph EXT["External Pool"]
        GUA["Patient / Parent / Guardian"]
    end

    subgraph IM["GSMS — Immunization & Nutrition"]
        subgraph L1["Lane 1: Immunization Staff / Midwife"]
            S1(("Start: Walk-in / Triage / Doctor Ref"))
            T1["Search or Register Child / Patient"]
            P1{"AND: Parallel Program Tracks (R8)"}
            T2["Pre-Vaccination Screening (Temp, Contraindications)"]
            G1{"XOR: Eligible? (Temp < 38.0C & No Contraindication)"}
            T3["Verify 3-Item DOH NIP Checklist & Valid Batch"]
            T4["Administer Vaccine & Record Dose"]
            E_DEF(("Escalation End: Defer & Refer to Doctor"))
        end

        subgraph L4["Lane 4: Automated System Services"]
            SYS1["Auto-Sync Under-5 Patients (1x/hr)"]
            SYS2["Recalc 14-Dose EPI Compliance %, Decrement Stock (-1), Close Queue/Ref"]
            SYS3["Compute WHO WFA/WFH Percentiles or Adult BMI"]
            SYS4["Sync children.nutrition_status & Insert growth_measurements"]
            SYS5["Recompute Vaccine Stock Status (in_stock / low / critical / out)"]
        end

        subgraph L2["Lane 2: Nutritionist / BNS"]
            T5["Record Weight, Height & Supplements"]
            G2{"XOR: Critical Malnutrition?"}
            T6["Trigger Emergency Intervention & Refer to Doctor Triage"]
            T7["Update Growth Chart & Next Assessment Date"]
        end

        subgraph L3["Lane 3: Admin / Coordinator"]
            T8["Manage Vaccine Batches & Reorder Stock"]
            T9["Export Immunization Card PDF / TCL / Masterlist"]
            E_OK(("End: Program Visit Logged"))
        end
    end

    GUA -.->|"Brings Child / Consent"| S1
    SYS1 --> T1
    S1 --> T1 --> P1
    P1 -->|"Track A: Immunization"| T2 --> G1
    G1 -->|"No (Fever >= 38C)"| E_DEF
    G1 -->|"Yes (Cleared)"| T3 --> T4 --> SYS2 --> E_OK
    P1 -->|"Track B: Nutrition"| T5 --> SYS3 --> SYS4 --> G2
    G2 -->|"Yes (Critical)"| T6 --> E_OK
    G2 -->|"No (Normal/Moderate)"| T7 --> E_OK
    SYS2 -.->|"Low/Critical Stock"| SYS5 --> T8
    T9 --> E_OK
```

#### 4. Element-by-Element BPMN 2.0 Specification Table

| ID | BPMN 2.0 Symbol | Lane / Pool | Label | Gateways / Guard Conditions & Data Stores | Codebase Reference |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `IM-01` | None / Message Start Event | Immunization Staff | Visit Triggered (Walk-in, Triage Queue, or Doctor Referral) | Reads `triage_queue` (reason matching `immuniz`/`nutrit`) or `immunization_referrals` (`pending`) | `vaccination_tracking.php:30-152`, `nutrition_assessment.php:30-161` |
| `IM-02` | User Task + Service Task | Staff / System | Search/Register Child (`IMM-YYYY-XXX`) | `Child::syncUnder5Patients()` auto-imports under-5 `patients` (1x/hr); encrypts PII; writes `public.children` | `ChildController::store()`, `Child.php` |
| `IM-03` | Parallel / Inclusive Gateway (`AND`/`OR`) | Staff / Nutritionist | Program Selection (R8 Parallel Tracks) | Track A (Immunization) and Track B (Nutrition) can run independently or together—no cross-block | `HEALTH_CENTER_PROCESS_REVISION_PLAN.md` (R8) |
| `IM-04` | User Task + Service Task | Immunization Staff / System | Pre-Vaccination Screening & Eligibility Check | Evaluates `temp >= 38.0°C`, `contraindications != 'None'`, or `health_status === 'Fever'`; writes `public.immunization_assessments` | `vaccination_tracking.php:1454-1553`, `api/immunization_clearance.php` |
| `IM-05` | Exclusive Gateway (`XOR`) | Immunization Staff | Eligible for Vaccination? | `[No — Deferred]` → Escalation End (advise physician consult); `[Yes — Cleared]` → `IM-06` | `vaccination_tracking.php:1467-1479` |
| `IM-06` | User Task | Immunization Staff | Verify 3-Item DOH NIP Checklist & Active Batch | Requires `#screen_temp`, `#screen_allergy`, `#screen_consent` checked; blocks expired (`expiry_date < today`) or zero-stock batches | `vaccination_tracking.php:1228-1273, 1850-1890` |
| `IM-07` | Manual Task + User Task | Immunization Staff | Administer Vaccine & Record Dose | Writes `public.immunizations` (`completed`, optional `next_due_date`) | `api/immunization.php?action=record` |
| `IM-08` | Service Task | Automated System | Update EPI Compliance, Stock & Queues | Recalculates 14-dose compliance %; decrements `vaccine_inventory.quantity` (-1); marks `immunization_referrals`, `triage_queue`, `assessment` `completed` | `api/immunization.php:576-867` |
| `IM-09` | User Task | Nutritionist / BNS | Record Anthropometrics & Supplements | Enters weight, height, head circumference, plan of action | `nutrition_assessment.php` |
| `IM-10` | Service Task | Automated System | Compute WHO Percentiles / Adult BMI & Sync Growth | Auto-classifies `normal`/`moderate`/`critical` & `risk_level` (override banner if staff disagrees); writes `nutrition_assessments`, updates `children.nutrition_status`, inserts `growth_measurements` | `NutritionController::store()`, `NutritionAssessment.php:78-104` |
| `IM-11` | Exclusive Gateway (`XOR`) | Nutritionist / BNS | Critical Malnutrition? | `[Yes]` → `IM-12` (Emergency Intervention + `POST api/triage-queue.php` to Doctor); `[No]` → `IM-13` | `nutrition_assessment.php`, `api/nutrition.php?action=emergency` |
| `IM-12` | Send Task / User Task | Nutritionist / BNS | Emergency Intervention & Doctor Triage Referral | Sets `status='critical'` & queues patient into Module 1 `triage_queue` | `api/nutrition.php`, `api/triage-queue.php` |
| `IM-13` | User Task | Admin / Coordinator | Manage Vaccine Inventory & Export Reports | Dynamic status (`in_stock`/`low_stock`/`critical`/`out_of_stock` via `VaccineInventory::computeStatus()`); exports PDF Immunization Card, TCL, Masterlist | `vaccine_inventory.php`, `api/inventory.php`, `ExportService.php` |

#### 5. Step-by-Step Drawing Guide (Module 2)
1. **Emphasize R8 Visually:** After *Register/Select Child*, draw an **Inclusive (`OR`) or Parallel (`AND`) Gateway** splitting cleanly into an upper track (*Lane 1: Immunization*) and a lower track (*Lane 2: Nutrition*). Add a text annotation: `"R8: Parallel programs — no nutrition-before-vaccine gate."`
2. **Highlight the Fever Deferral Exit:** Immediately after *Pre-Vaccination Screening*, draw an `XOR` gateway with `[Temp ≥ 38.0°C / Contraindication]` exiting to an **Escalation End Event** labeled *"Vaccination Deferred (Refer to Doctor)"*.
3. **Show the Automated Cascade Box:** Group the 3 post-dose updates (*Recalculate 14-Dose Compliance %*, *Decrement Vaccine Stock*, *Complete Queue/Referral*) in the *Automated System* lane right below *Record Dose*.
4. **Show Inventory as a Supporting Loop:** Place *Vaccine Inventory Management* (`IM-13`) in *Lane 3 (Admin)* connected via a Data Store association to `vaccine_inventory` so reviewers see how stock depletion triggers reorders without cluttering the clinical path.

---

### Module 3: Disease Surveillance & AI/DSS Analytics

#### 1. Scope & Codebase Anchors
* **Modules & APIs:** `modules/surveillence/{case_reports,mapping,outbreak_command}.php` (`alerts.php` and `outbreak_detection.php` redirect to `outbreak_command.php`), `modules/surveillence/api/{cases,alerts,clinical_bridge}.php`, `app/services/{SurveillanceService,ClinicalSurveillanceService,AlertService,AiAnalyticsService,GeminiAiService}.php`, `pages/ai_insights.php`, `api/analytics.php`.
* **Key Statistical & Clinical Rules:**
  * **3 Unified Data Sources:** Manual/CSV `surveillance_cases` + Health Center `consultations` (ICD-10/keyword) + Overdue `immunizations` (`VPD Risk`).
  * **DOH PIDSR 2-SD Moving Baseline (`AlertService`):** 12-week rolling mean ($\mu$) & SD ($\sigma$) per Caloocan Zone (`Zone 1`–`Zone 16`, 193 barangays) across 11 tracked communicable diseases:
    * **Critical Outbreak Alert:** `count >= 3` AND `count >= max(3, round(μ + 2σ))`
    * **Warning / Watch:** `count >= max(2, round(μ + 1σ))`
  * **14-Day Spatial Clustering (`SurveillanceService`):** `>= 3` cases in same `(barangay, disease)` within 14 days (`>= 5` = High Outbreak, `3–4` = Moderate).
  * **AI Advisory Rule (`WORKFLOW_RULES.md`):** Gemini AI (`gemini-2.5-flash` with OLS Linear Regression fallback) provides forecasting/DSS only—never diagnoses or prescribes.

#### 2. Pools & Swimlanes Setup
* **External Pool (Collapsed):** `Gemini AI API (External LLM)` *(optional fallback to local OLS regression)*
* **Main Pool (White-Box):** `GSMS — Disease Surveillance & AI/DSS`
  * **Lane 1:** `Surveillance Officer / Epidemiologist` *(Tier: Other Staff)*
  * **Lane 2:** `Surveillance Coordinator / System Admin` *(Tier: Admin / System Admin)*
  * **Lane 3:** `Automated Detection & Mapping Engines` *(ClinicalSurveillanceService, AlertService 2-SD Engine, SurveillanceService Clusterer)*
  * **Lane 4:** `AI Analytics & DSS Engine` *(Supabase Realtime, AiAnalyticsService, GeminiAiService)*

#### 3. Visual Flow Preview (Mermaid)
```mermaid
flowchart LR
    subgraph EXT["External Pool"]
        GEM["Gemini AI API"]
    end

    subgraph SURV["GSMS — Disease Surveillance & AI/DSS"]
        subgraph L1["Lane 1: Surveillance Officer / Epidemiologist"]
            S1(("Start: Manual Report / CSV Import"))
            T1["Submit Case Report (CS-YYYY-NNN)"]
            T2["Investigate Case & Log Notes"]
            T3["Verify 2-Item DOH PIDSR Checklist"]
            G1{"XOR: Case Confirmed?"}
            T4["Resolve or Dismiss Case"]
        end

        subgraph L3["Lane 3: Automated Detection & Mapping Engines"]
            S2(("Message Start: Clinical Consult / Overdue Imm"))
            SYS1["Deduplicate (14-Day) & Encrypt PII"]
            SYS2["Run 2-SD Moving Baseline (12-Wk C-SUM) by Zone"]
            G2{"XOR: Threshold Breach?"}
            SYS3["Upsert Critical Alert (ALT-*) or Watch (WCH-*)"]
            SYS4["Aggregate 3 Sources & Detect 14-Day Spatial Clusters"]
            SYS5["Render GIS Risk Map (193 Barangays / 16 Zones)"]
        end

        subgraph L2["Lane 2: Surveillance Coordinator / Admin"]
            T5["Monitor Outbreak Command (15s Heartbeat) & Evidence Line-List"]
            T6["Review DSS Action Cards & Route Response"]
            E1(("End: Case Resolved / Alert Closed"))
        end

        subgraph L4["Lane 4: AI Analytics & DSS Engine"]
            SYS6["Supabase Realtime Push -> GET api/analytics.php"]
            SYS7["Generate 6-Month Forecast (Gemini AI or OLS Fallback)"]
            SYS8["Log to ai_analytics_logs"]
        end
    end

    S1 --> T1 --> SYS1
    S2 --> SYS1
    SYS1 --> T2 --> T3 --> G1
    G1 -->|"No (Dismissed)"| T4 --> E1
    G1 -->|"Yes (Confirmed)"| SYS2 --> G2
    G2 -->|"Normal"| SYS4
    G2 -->|"Watch (>= u+1s) / Outbreak (>= u+2s & >=3)"| SYS3 --> SYS4
    SYS4 --> SYS5 --> T5
    SYS3 --> SYS6 --> SYS7 --> SYS8 --> T6 --> E1
    SYS7 -.->|"Sanitized 6-mo buckets (2s timeout)"| GEM
    T5 --> T4
```

#### 4. Element-by-Element BPMN 2.0 Specification Table

| ID | BPMN 2.0 Symbol | Lane / Pool | Label | Gateways / Guard Conditions & Data Stores | Codebase Reference |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `SV-01` | None Start Event | Surveillance Officer | Manual Case Report or Batch CSV/XLSX Import | Validates age `<= 99`, 11-digit contact; generates `CS-YYYY-NNN`; status `'reported'` | `case_reports.php:44-166`, `api/cases.php` |
| `SV-02` | Message Start Event | Automated Engines | Upstream Clinical / Immunization Signal | Receives clinician-confirmed consultation (`ClinicalSurveillanceService`) or overdue VPD record (`fetchImmunizationAlerts()`) | `ClinicalSurveillanceService.php:91-246`, `SurveillanceService.php:216-279` |
| `SV-03` | Service Task | Automated Engines | Encrypt PII & 14-Day Deduplication | Encrypts sensitive fields via `EncryptionHelper`; updates existing row if same patient+disease within 14 days; writes `public.surveillance_cases` | `ClinicalSurveillanceService.php:172-215`, `case_reports.php` |
| `SV-04` | User Task | Surveillance Officer | Investigate Case & Verify DOH PIDSR Checklist | Transitions `reported` → `investigating` (logs `investigator_id`, notes) → requires 2-item PIDSR checklist (`confirm_pidsr_def`, `confirm_pidsr_loc`) | `case_reports.php:168-216, 1411-1418` |
| `SV-05` | Exclusive Gateway (`XOR`) | Surveillance Officer | Case Confirmed? | `[Yes]` → `status = 'confirmed'` → `SV-06`; `[No]` → `Dismissed/Archived` → End | `case_reports.php`, `api/cases.php` |
| `SV-06` | Service Task | Automated Engines | Compute 12-Week 2-SD C-SUM Thresholds | Groups 11 tracked diseases across Caloocan `Zone 1`–`Zone 16`; calculates $\mu$ and $\sigma$ | `AlertService::syncThresholdBreaches()` (`AlertService.php:289-441`) |
| `SV-07` | Exclusive Gateway (`XOR`) | Automated Engines | Statistical Threshold Breached? | `[count >= 3 AND >= round(μ+2σ)]` → Critical Outbreak (`ALT-*`); `[count >= max(2, round(μ+1σ))]` → Watch (`WCH-*`); `[Normal]` → `SV-09` | `AlertService.php:360-420` |
| `SV-08` | Service Task | Automated Engines | Upsert Surveillance Alert | Idempotent upsert into `public.surveillance_alerts` | `AlertService.php` |
| `SV-09` | Service Task | Automated Engines | Aggregate 3 Sources & Detect 14-Day Spatial Clusters | Merges `surveillance_cases` + `consultations` + `immunizations`; flags `>= 3` cases in 14 days (`>= 5` High Outbreak); renders GIS map (`mapping.php`) | `SurveillanceService::getUnifiedCases()`, `detectSpatialClusters()`, `mapping.php` |
| `SV-10` | User Task (with 15s Timer Poll) | Coordinator / Admin | Monitor Outbreak Command & Evidence Line-List | Polls `api/alerts.php?action=heartbeat` every 15s; inspects 12-week epi-curve & case line-list; exposes barangay status back to Doctors via `clinical_bridge.php` | `outbreak_command.php:516-526`, `api/clinical_bridge.php` |
| `SV-11` | Service Task | AI Analytics / DSS | Realtime Sync & Predictive Forecast | Supabase WebSocket push → `GET api/analytics.php` (30 req/min rate limit, dept-scoped) → calls `GeminiAiService` (2s timeout, sanitized prompt) OR falls back to OLS Linear Regression ($R^2$ certainty 75–99%); logs to `ai_analytics_logs` | `AiAnalyticsService.php:557-900, 1934-2017`, `GeminiAiService.php`, `api/analytics.php` |
| `SV-12` | User Task → None End Event | Coordinator / Officer | Route DSS Action & Resolve Case/Alert | Navigates to operational module; sets case `resolved` / alert `Resolved` | `ai-insights-app.js:175-195`, `case_reports.php` |

#### 5. Step-by-Step Drawing Guide (Module 3)
1. **Show Dual Entry Points:** Place a **None Start Event** in *Lane 1 (Surveillance Officer)* for manual/CSV intake and a **Message Start Event** in *Lane 3 (Automated Engines)* for clinical/immunization triggers.
2. **Label the 2-SD Gateway Clearly:** Inside the `XOR` gateway `SV-07`, label the three outgoing arrows with the exact DOH PIDSR formulas (`≥ μ+2σ & ≥3` = Critical Outbreak, `≥ μ+1σ` = Watch, `< μ+1σ` = Normal). Panelists love seeing exact quantitative rules on gateways.
3. **Model Gemini AI as a Collapsed External Pool:** Connect `Generate 6-Month Forecast` to the `Gemini AI API` pool with a dashed **Message Flow**, and attach a **Timer/Error Boundary Event** (`2s Timeout / Unavailable`) on the task leading to *"Fallback: OLS Linear Regression"*.
4. **Add the Reverse Clinical Feedback Loop (Optional Note):** Annotate `Outbreak Command / GIS` with a dotted note: `"Consultations query clinical_bridge.php to warn doctors of active barangay outbreaks."`

---

### Module 4: Sanitation Permits & Inspections

#### 1. Scope & Codebase Anchors
* **Modules & APIs:** `modules/sanitation/{permit_applications,inspections,payments,renewals,permit_certificate,verify_permit}.php`, `api/{permits,permit_documents,inspections,payments,renewals,permitrecord,treasury-webhook}.php`, `api/v1/{treasury_bills,clearance_status}.php`, `app/Policies/InspectionPolicy.php`, `app/helpers/HealthPolicy.php`.
* **Key Policy Rules:**
  * **R14 (Separation of Duties & Timing):** Health Department **never collects physical cash**; it issues an **Order of Payment** (`OP-YYYY-XXXXX`), the applicant pays at **LGU Central Treasury**, and O.R. verification (`require_or_before_release = true`) unlocks permit issuance. `inspection_timing` defaults to `post_issuance` per ARTA-DTI-DILG-DICT JMC 01 s. 2021 (configurable to `pre_issuance`).
  * **R15 (Incomplete Documents Allowed at Intake):** Applications can be filed with unchecked PD 856 requirements (logged as `[PENDING]` in `notes`), but **assigning an inspector** in `permit_applications.php` requires all `[PENDING]` items resolved.
  * **R16 (Compliance Period):** `partially_compliant` inspections require a `follow_up_date >= today` (default `+15` calendar days); `non_compliant` sets `permits.status = 'rejected'` with `rejection_reason`.
  * **R20 (Admin Override):** `PermitController::updateStatus()` / `review()` enforces payment verification unless `bypass_payment_verification` or `fee_waived` is explicitly passed by an authorized approver.

#### 2. Pools & Swimlanes Setup
* **External Pool A (Collapsed):** `Business Owner / Applicant`
* **External Pool B (Collapsed):** `LGU Central Treasury (CTO)` *(receives `POST /api/v1/treasury_bills.php`, fires `POST /api/treasury-webhook.php` or issues physical O.R.)*
* **External Pool C (Collapsed):** `BPLO — Business Permits & Licensing Office` *(queries `GET /api/v1/clearance_status.php`)*
* **Main Pool (White-Box):** `GSMS — Sanitation Permits & Inspections`
  * **Lane 1:** `Frontdesk / Permit Clerk` *(Tier: Staff)*
  * **Lane 2:** `Sanitary Inspector` *(Tier: Other Staff — scoped to own `scheduled` inspections via `InspectionPolicy`)*
  * **Lane 3:** `Admin / Sanitation Director` *(Tier: Admin — `permits.approve`, inspector assignment, document verification, R20 override)*
  * **Lane 4:** `Automated System Services` *(Permit/Payment/Inspection Controllers, QR Certificate Generator, Renewal Reminder)*

#### 3. Visual Flow Preview (Mermaid)
```mermaid
flowchart LR
    subgraph EXT["External Pools"]
        APP["Business Owner / Applicant"]
        TRS["LGU Central Treasury (CTO)"]
        BPLO["BPLO Portal"]
    end

    subgraph SAN["GSMS — Sanitation Permits & Inspections"]
        subgraph L1["Lane 1: Frontdesk / Permit Clerk"]
            S1(("Start: New App / 30-Day Renewal"))
            T1["File Permit Application (Incomplete Docs Allowed R15)"]
            T2["Print Order of Payment (OP-YYYY-XXXXX)"]
            T3["Record Treasury O.R. / Upload Supporting Docs"]
        end

        subgraph L4["Lane 4: Automated System Services"]
            SYS1["Generate SP-yymmdd-XXXX & Save permits (pending)"]
            SYS2["Complete Payment (Webhook or O.R.), Set paid=true"]
            SYS3["Auto-Generate Verified Sanitary Permit + QR Code"]
            SYS4["Sync Inspection Verdict -> permits.status"]
            SYS5["Serve GET /api/v1/clearance_status.php"]
        end

        subgraph L3["Lane 3: Admin / Sanitation Director"]
            G1{"XOR: Docs Complete & Paid?"}
            T4["Assign Sanitary Inspector (Schedule INS-*)"]
            T5["Verify Docs / Approve Permit or Renewal (R20 Override if Waived)"]
            E_ISS(("End: Permit Issued & Active"))
            E_REJ(("Error End: Permit Rejected"))
        end

        subgraph L2["Lane 2: Sanitary Inspector"]
            T6["Conduct Field Inspection & Log Criteria"]
            G2{"XOR: Inspection Verdict?"}
        end
    end

    APP -.->|"Submits App / Docs"| S1
    S1 --> T1 --> SYS1 --> T2
    T2 -.->|"Order of Payment / POST treasury_bills.php"| TRS
    TRS -.->|"Official Receipt / POST treasury-webhook.php"| T3
    T3 --> SYS2 --> G1
    G1 -->|"No (Pending Docs/Fee)"| T3
    G1 -->|"Yes"| T4 --> T6 --> G2
    G2 -->|"Compliant"| SYS4 --> T5 --> SYS3 --> E_ISS
    G2 -->|"Partially Compliant (+15d Follow-up R16)"| T4
    G2 -->|"Non-Compliant"| SYS4 --> E_REJ
    BPLO -.->|"GET clearance_status.php"| SYS5
    SYS5 -.->|"clearance_valid: true / false"| BPLO
```

#### 4. Element-by-Element BPMN 2.0 Specification Table

| ID | BPMN 2.0 Symbol | Lane / Pool | Label | Gateways / Guard Conditions & Data Stores | Codebase Reference |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `SN-01` | None / Timer Start Event | Frontdesk / Clerk | New Application or 30-Day Expiring Renewal | Checks `modules.sanitation.enable_online_applications`; renewals surfaced via `Renewal::getExpiringSoon(30)` | `permit_applications.php`, `renewals.php` |
| `SN-02` | User Task + Service Task | Frontdesk / System | Intake Application & Save Permit (`SP-yymmdd-XXXX`) | Allows incomplete docs marked `[PENDING]` (R15); validates PH mobile; encrypts PII; inserts `public.permits` (`pending`, `paid=false`) | `PermitController::store()`, `permit_applications.php:1929-1956` |
| `SN-03` | User Task + Send Task | Frontdesk / System | Print Order of Payment & Register Treasury Bill | Fee schedule: Food/Water ₱2,000, Personal Care ₱1,400, Non-Food ₱1,600; Message Flow to Treasury (`POST /api/v1/treasury_bills.php`) | `Payment::getFeeStructure()`, `api/v1/treasury_bills.php` |
| `SN-04` | Intermediate Message Catch / User Task | Frontdesk / System | Receive Treasury Webhook or Record O.R. | Cash/OTC completes immediately (`completed`); GCash/Maya/Bank starts `pending` until verified (`complete` or `fail`); sets `permits.paid = true` | `api/treasury-webhook.php`, `PaymentController.php:144-190, 270-339` |
| `SN-05` | Exclusive Gateway (`XOR`) | Admin / Director | All `[PENDING]` Docs Cleared & Permit Paid? | `openAssignInspectorModal()` blocks if `[PENDING]` in `notes`; `InspectionPolicy::canSchedule()` requires Management role, `permit['paid'] == true`, `date >= today`, and no open `scheduled` inspection (HTTP 409) | `permit_applications.php:1802-1805`, `InspectionPolicy::canSchedule()` |
| `SN-06` | User Task + Service Task | Admin / System | Assign Inspector & Schedule Inspection (`INS-*`) | Sets `permits.status = 'under_review'`; creates `public.inspections` (`scheduled`) | `PermitController::assignInspector()`, `ensureInspectionScheduled()` |
| `SN-07` | User Task | Sanitary Inspector | Conduct Field Inspection & Submit Findings | Inspector sees only own `scheduled` inspections (`InspectionPolicy::canAccess()`); autosaves draft every 350ms; submits `POST api/inspections.php?action=conduct` | `inspections.php`, `InspectionController::conduct()` |
| `SN-08` | Exclusive Gateway (`XOR`) | Sanitary Inspector | Inspection Verdict? | `[Compliant]` → `SN-09` (`permits.status = 'approved'`); `[Partially Compliant]` → Timer Event (+15 days R16) → loop back to `SN-06` (`under_review`); `[Non-Compliant]` → `permits.status = 'rejected'` → Error End | `InspectionPolicy::permitStatusFor()`, `InspectionController.php:279-413` |
| `SN-09` | User Task + Service Task | Admin / System | Approve Permit / Renewal & Auto-Generate QR Certificate | Payment guard enforced unless R20 override (`bypass_payment_verification`/`fee_waived`); sets `approved_date` & `expiry_date` (+365 days); writes `permit_documents` with `QR-SAN-YYYY-XXXX`; printable via `permit_certificate.php`, verifiable via `verify_permit.php?qr=...` | `PermitController::review()`, `PermitDocument::autoGenerateForPermit()`, `RenewalController.php` |
| `SN-10` | Message Start → Service Task → Message End | Automated System | Respond to BPLO Clearance Gatekeeper Query | `GET /api/v1/clearance_status.php?business_id={id}` returns `clearance_valid: true` only if `status` in `['APPROVED','ACTIVE','PAID']` and unexpired; else `false` (BPLO blocks Mayor's Permit) | `api/v1/clearance_status.php:35-138` |

#### 5. Step-by-Step Drawing Guide (Module 4)
1. **Stack External Pools Cleanly:** Put `Business Owner / Applicant` at the top, `GSMS — Sanitation Permits & Inspections` in the middle, and `LGU Central Treasury` + `BPLO` side-by-side at the bottom so dashed Message Flows drop cleanly downward without crossing.
2. **Draw the Re-Inspection Loop Cleanly:** From the `Inspection Verdict?` (`XOR`) gateway, route `[Partially Compliant]` **down or backward** through an **Intermediate Timer Event** (`15-Day Compliance Period — R16`) back into `Assign / Schedule Follow-up Inspection`.
3. **Show Both Payment Channels:** On the Treasury boundary, annotate the Message Flow: `"Async Webhook (POST /api/treasury-webhook.php) OR Manual CTO O.R. Entry (POST /api/payments.php)"` — this accurately reflects both the microservice architecture and the operational MIS flow.
4. **Isolate the BPLO Gatekeeper Sub-Flow:** Draw `BPLO Clearance Query` as a small Event Sub-Process or right-hand Message Start → Service Task → Message End connected to the `public.permits` Data Store and `BPLO` Pool.

---

### Module 5: Wastewater & Septic Management

#### 1. Scope & Codebase Anchors
* **Modules & APIs:** `modules/services/{septic_tanks,services_management,wastewater_billing}.php` (plus `service_requests.php`, `maintenance.php`), `api/{septic_tanks,service_requests,maintenance,wastewater_billing}.php`, `app/Policies/{SepticTankPolicy,SepticSiphoningPolicy}.php`, `config/fee_structure.json`.
* **Key Policy Rules:**
  * **R18 (Septic Registration — Details Only):** Backend `SepticTankPolicy::validate()` validates tank metadata only (owner, address, type, capacity, install year, maintenance frequency, lat/lng) without blocking registration on a field structural inspection.
  * **Siphoning FSM (`SepticSiphoningPolicy`):** 5+ occupants = 36-month cycle; 1–4 occupants = 60-month cycle; classifies `SIPHON_NOW` (emergency signs: `slow_drain`, `foul_odor`, `backflow`), `OVERDUE`, `DUE_SOON` (≤90 days — surfaces Maynilad `1626` / Manila Water `1627`), or `OK`.
  * **Automated Parallel Cascade:** Creating a Service Request (`SR-*`) **automatically creates** a `maintenance_records` (`SRV-*`) row AND a `wastewater_invoices` (`INV-*`, with 6% auto-tax) row in parallel.
  * **PD 856 Ch. XVII 3-Item Completion Checklist:** `septic_accessible`, `no_illegal_discharge`, and `manifest_signed` are required before closing a service in `services_management.php` and resetting the tank to `good`.

#### 2. Pools & Swimlanes Setup
* **External Pool A (Collapsed):** `Property Owner / Household / Business Client`
* **External Pool B (Collapsed):** `LGU Central Treasury (CTO)` *(RA 7160 Sec. 170)*
* **External Pool C (Collapsed, Advisory):** `Water Concessionaires (Maynilad 1626 / Manila Water 1627)`
* **Main Pool (White-Box):** `GSMS — Wastewater & Septic Management`
  * **Lane 1:** `Dispatcher / Wastewater Staff` *(Tier: Staff / Other Staff)*
  * **Lane 2:** `Field Technician / Accredited Provider` *(Tier: Other Staff)*
  * **Lane 3:** `Wastewater Lead / Admin` *(Tier: Admin — fee catalog `config/fee_structure.json`, duplicate billing override)*
  * **Lane 4:** `Automated System Services` *(SepticSiphoningPolicy FSM, Triple-Record Generator, Tank Reset Cascade)*

#### 3. Visual Flow Preview (Mermaid)
```mermaid
flowchart LR
    subgraph EXT["External Pools"]
        OWN["Property Owner / Client"]
        TRS["LGU Central Treasury (CTO)"]
        CON["Maynilad 1626 / Manila Water 1627"]
    end

    subgraph WW["GSMS — Wastewater & Septic Management"]
        subgraph L1["Lane 1: Dispatcher / Wastewater Staff"]
            S1(("Start: Register Tank / Service Request"))
            T1["Register Septic Tank (Details Only R18)"]
            T2["File Service Request (SR-*)"]
            T3["Assign Technician / Accredited Provider"]
            T4["Issue Order of Payment & Record Treasury O.R."]
        end

        subgraph L4["Lane 4: Automated System Services"]
            SYS1["Evaluate Siphoning FSM (36m/60m Cycle & Emergency Signs)"]
            G1{"XOR: Siphoning Tier?"}
            G2{"XOR: Tank Active & No Duplicate SR?"}
            P1{"AND: Auto-Generate Linked Records"}
            SYS2["Create maintenance_records (SRV-*)"]
            SYS3["Create wastewater_invoices (INV-*, +6% Tax)"]
            SYS4["Mark Invoice Paid & Cascade SR/Maintenance = completed"]
            SYS5["Reset septic_tanks (last_maintenance=today, status=good)"]
        end

        subgraph L2["Lane 2: Field Technician / Provider"]
            T5["Conduct Desludging / Maintenance"]
            T6["Complete PD 856 Ch. XVII 3-Item Checklist & Log Findings"]
        end

        subgraph L3["Lane 3: Wastewater Lead / Admin"]
            T7["Manage Fee Catalog (fee_structure.json) / Duplicate Override"]
            E1(("End: Tank Reset to OK & Settled"))
            E_BLK(("Error End: Blocked 409"))
        end
    end

    OWN -.->|"Reports Tank / Requests Desludging"| S1
    S1 --> T1 --> SYS1 --> G1
    G1 -->|"OK (>90d)"| E1
    G1 -->|"DUE_SOON (<=90d)"| CON
    G1 -->|"SIPHON_NOW / OVERDUE"| T2 --> G2
    G2 -->|"Decommissioned / Duplicate Active"| E_BLK
    G2 -->|"Valid"| P1
    P1 --> SYS2 --> T3 --> T5 --> T6 --> SYS5
    P1 --> SYS3 --> T4
    T4 -.->|"Order of Payment"| TRS
    TRS -.->|"Official Receipt (OR-*)"| T4
    T4 --> SYS4 --> SYS5 --> E1
    T7 -.->|"Updates Rates"| SYS3
```

#### 4. Element-by-Element BPMN 2.0 Specification Table

| ID | BPMN 2.0 Symbol | Lane / Pool | Label | Gateways / Guard Conditions & Data Stores | Codebase Reference |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `WW-01` | None Start Event | Dispatcher / Staff | Tank Registration or Desludging Request | Triggered from `septic_tanks.php`, `services_management.php`, or `wastewater_billing.php` | `SepticTankController::store()`, `ServiceRequestController::store()` |
| `WW-02` | User Task + Service Task | Staff / System | Register Septic Tank (`ST-yymmdd-XXXX`) | Validates tank metadata only (R18 — no structural inspection required at intake); writes `public.septic_tanks` | `SepticTankPolicy::validate()` (`SepticTankPolicy.php:100-163`) |
| `WW-03` | Service Task | Automated System | Evaluate Siphoning Policy FSM | 5+ occupants = 36m; 1–4 occupants = 60m; checks emergency signs (`slow_drain`, `foul_odor`, `backflow`) | `SepticSiphoningPolicy::evaluateSchedule()` (`SepticSiphoningPolicy.php:200-297`) |
| `WW-04` | Exclusive Gateway (`XOR`) | Automated System | Siphoning Tier? | `[OK]` → End; `[DUE_SOON ≤90d]` → Advisory Message to Maynilad 1626 / Manila Water 1627; `[OVERDUE / SIPHON_NOW]` → `WW-05` | `SepticSiphoningPolicy.php` |
| `WW-05` | User Task + Exclusive Gateway (`XOR`) | Staff / System | File Service Request & Check Active/Duplicate Guard | `SepticTankPolicy::canRequestService()` blocks `decommissioned` tanks or duplicate active (`pending`/`approved`/`in_progress`/`scheduled`) requests (HTTP 409) | `ServiceRequestController::store()`, `SepticTankPolicy.php:281-296` |
| `WW-06` | Parallel Gateway (`AND` Split) | Automated System | Triple-Record Parallel Cascade | Simultaneously creates: (1) `maintenance_records` (`SRV-*`, `scheduled`) and (2) `wastewater_invoices` (`INV-*`, base fee from `fee_structure.json` + 6% tax, due +14d), plus `activity_logs` | `ServiceRequestController.php:197-250` |
| `WW-07` | User Task → Manual Task | Dispatcher / Technician | Dispatch & Execute Desludging / Maintenance | Assigns `technicians` (`available` → `en_route`/`on_site`) or DENR-accredited `service_providers` (`PRV-*`) | `services_management.php`, `MaintenanceRecordController.php` |
| `WW-08` | User Task | Field Technician | Verify PD 856 Ch. XVII 3-Item Compliance Checklist | Requires `septic_accessible`, `no_illegal_discharge`, and `manifest_signed` before completing | `services_management.php:45-95` |
| `WW-09` | User Task + Message Exchange | Staff / Treasury | Print Order of Payment & Record Treasury O.R. | Rates from `config/fee_structure.json` (Res ₱1,500, Comm ₱3,500, Ind ₱6,000, Inst ₱0, Insp ₱800); duplicate invoice blocked (HTTP 409) unless Admin `allow_duplicate` override; `markPaid()` sets `paid` & cascades `completed` | `wastewater_billing.php`, `WastewaterInvoiceController.php:102-250` |
| `WW-10` | Parallel Gateway (`AND` Join) → Service Task → End | Automated System | Reset Septic Tank Status & Close Request | Updates `septic_tanks` (`last_maintenance = today`, `status = 'good'`), resetting FSM to `OK`; optional 1–5 star client rating logged | `ServiceRequestController.php:297-338`, `SepticTankController::completeSiphoning()` |

#### 5. Step-by-Step Drawing Guide (Module 5)
1. **Highlight the Parallel (`AND`) Split & Join:** Immediately after `File Service Request` passes the duplicate/decommissioned guard, place an **`AND` (`+`) Split Gateway** showing the **Field Operations Track** (`maintenance_records` → Technician → PD 856 Checklist) running in parallel with the **Billing Track** (`wastewater_invoices` → Order of Payment → Treasury O.R.), reconverging at an **`AND` (`+`) Join Gateway** before `Reset Septic Tank to good`.
2. **Show the Siphoning FSM Cleanly:** Place `Evaluate Siphoning FSM` right after `Register Septic Tank` with a 3-way `XOR` (`OK`, `DUE_SOON` → Concessionaire advisory, `OVERDUE / SIPHON_NOW` → Service Request).
3. **Keep Fee Catalog in Lane 3 (Admin):** Attach `config/fee_structure.json` as a Data Store read by `Create wastewater_invoices` and updated by `Manage Fee Catalog` in the Admin lane.

---

## Part 3: Integrated End-to-End Collaboration Diagram (All 5 Modules + External Microservices)

### 3.1 Why Use Collapsed Sub-Processes (`[+]`) for the Integrated Diagram?
A single BPMN 2.0 diagram that expands every task of all 5 modules would contain 65+ nodes and become unreadable in a capstone manuscript. The **BPMN 2.0 standard solution** is a **Multi-Pool Collaboration Diagram**:
* Each of the **5 internal modules** is represented as a **Collapsed Sub-Process (`[+]`)** (or high-level milestone chain) inside its own Lane of the central **GSMS Pool**—referencing Diagrams 1–5 for full internal detail.
* All **cross-module handoffs** (Sequence Flows / Data Store links) and **external microservice APIs / webhooks** (dashed **Message Flows**) take center stage.

### 3.2 Pool Architecture (5 Pools Total)

| Pool # | Pool Name | Type | Role in Architecture |
| :---: | :--- | :--- | :--- |
| **1** | **Citizen / Patient / Business Owner** | External (Collapsed / Black-Box) | Initiates visits, permit applications, and septic requests; pays at Treasury; never logs into internal MIS |
| **2** | **GSMS — Health & Sanitation Management Module** | Internal (White-Box — 6 Lanes) | **Lanes:** (1) Health Center Services, (2) Immunization & Nutrition, (3) Disease Surveillance, (4) Sanitation Permits & Inspections, (5) Wastewater & Septic Management, (6) Cross-Cutting AI Analytics, DSS & System Admin |
| **3** | **Master Citizen Registry** | External Microservice (Tier 1) | `GET /api/v1/citizens.php?citizen_id={id}` — verified demographic auto-fill for Patient & Child registration |
| **4** | **LGU Central Treasury (CTO)** | External Microservice (Tier 1) | `POST /api/v1/treasury_bills.php` (outgoing invoice) + `POST /api/treasury-webhook.php` (incoming `payment.succeeded` callback) / OTC O.R. |
| **5** | **BPLO — Business Permits & Licensing Office** | External Consumer (Tier 1) | `GET /api/v1/clearance_status.php?business_id={id}` — digital gatekeeper blocking/allowing Mayor's Business Permit |

*(Optional Tier 2 dashed annotations if requested by panelists: DRRM Epidemic Alert `POST /api/v1/drrm/epidemic-alert` and Social Services AICS Aid `POST /api/v1/social-services/aid-enrollment` — documented in `docs/planning/GSMS_Microservices_Integration_Plan.md` as roadmap specs.)*

### 3.3 Verified Cross-Module Handoffs Matrix

| From Module | To Module | Trigger / Mechanism | Codebase Verification |
| :--- | :--- | :--- | :--- |
| **M1: Health Center** | **M2: Immunization & Nutrition** | Doctor checks Immunization Referral (`immunization_referrals`); Under-5 `patients` auto-sync to `children`; `triage_queue` routes imm/nutr check-ins | `consultations.php:1696`, `Child::syncUnder5Patients()`, `vaccination_tracking.php:120-152` |
| **M2: Immunization & Nutrition** | **M1: Health Center** | Critical malnutrition (`referToDoctorTriage()`) or febrile vaccination deferral queues patient into Health Center `triage_queue` | `nutrition_assessment.php`, `api/triage-queue.php` |
| **M1: Health Center** | **M3: Disease Surveillance** | Clinician-confirmed diagnosis syncs via `ClinicalSurveillanceService::syncConsultation()`; `SurveillanceService::getUnifiedCases()` reads `consultations` | `ConsultationController.php:230`, `ClinicalSurveillanceService.php`, `SurveillanceService.php:141` |
| **M3: Disease Surveillance** | **M1: Health Center** | Reverse outbreak warning: Consultation UI queries `clinical_bridge.php?action=check_barangay_status` to alert doctors of active barangay outbreaks | `consultations.php:2169`, `modules/surveillence/api/clinical_bridge.php` |
| **M2: Immunization & Nutrition** | **M3: Disease Surveillance** | Overdue `immunizations` feed `SurveillanceService::fetchImmunizationAlerts()` as `VPD Risk` signals on GIS map | `SurveillanceService.php:216-279` |
| **M4: Sanitation Permits** ↔ **M5: Wastewater** | **Shared Roles, Treasury Pattern & GIS** | Cross-department Inspector/Director/Wastewater permissions (`PermissionService.php:636-690`), shared Central Treasury billing/O.R. pattern, shared `public.barangays` (193 barangays) | `PermissionService.php`, `api/v1/treasury_bills.php`, `docs/DATA_FLOW_ARCHITECTURE.md` |
| **All 5 Modules (M1–M5)** | **Layer 6: AI Analytics & DSS** | Supabase Realtime `postgres_changes` across all module tables → `GET api/analytics.php` → `AiAnalyticsService` (Gemini AI / OLS fallback) → DSS Action Cards back to modules | `pages/ai_insights.php:1171`, `api/analytics.php`, `AiAnalyticsService.php` |

### 3.4 Visual Collaboration Preview (Mermaid)
```mermaid
flowchart TB
    CIT["POOL 1: Citizen / Patient / Business Owner (External)"]

    subgraph GSMS["POOL 2: GSMS — Health & Sanitation Management Module"]
        M1["Lane 1: [+] Module 1 — Health Center Services<br/>(Reg -> Triage -> Consult -> Rx / Referral)"]
        M2["Lane 2: [+] Module 2 — Immunization & Nutrition<br/>(Parallel EPI Vaccine + WHO Nutrition/Growth)"]
        M3["Lane 3: [+] Module 3 — Disease Surveillance<br/>(PIDSR 2-SD Engine + 14-Day GIS Clustering)"]
        M4["Lane 4: [+] Module 4 — Sanitation Permits & Inspections<br/>(App R15 -> Fee -> Field Inspection -> QR Permit)"]
        M5["Lane 5: [+] Module 5 — Wastewater & Septic Management<br/>(Tank R18 -> Siphoning FSM -> Dispatch -> Billing)"]
        AI["Lane 6: Cross-Cutting AI Analytics, DSS & System Admin<br/>(Supabase Realtime -> Gemini/OLS Forecast -> RBAC & Audit Logs)"]
    end

    MCR["POOL 3: Master Citizen Registry<br/>(GET /api/v1/citizens.php)"]
    TRS["POOL 4: LGU Central Treasury<br/>(POST /api/v1/treasury_bills.php & POST /api/treasury-webhook.php)"]
    BPLO["POOL 5: BPLO Portal<br/>(GET /api/v1/clearance_status.php)"]

    CIT -.->|"Walk-in / Appt / Permit App / Septic Req"| M1
    CIT -.->|"Brings Child / Consent"| M2
    CIT -.->|"Files Permit App"| M4
    CIT -.->|"Requests Desludging"| M5

    M1 <-->|"Imm Referrals / Under-5 Sync / Critical Malnutrition Triage"| M2
    M1 -->|"Reportable Diagnoses (ClinicalSurveillanceService)"| M3
    M3 -.->|"Active Barangay Outbreak Alert (clinical_bridge.php)"| M1
    M2 -->|"Overdue VPD Defaulter Alerts"| M3
    M4 <-->|"Shared Inspectors & Barangay GIS"| M5

    M1 & M2 & M3 & M4 & M5 -->|"Supabase Realtime Stream"| AI
    AI -.->|"DSS Action Routing"| M1 & M3 & M4

    M1 -.->|"GET citizen_id"| MCR
    M2 -.->|"GET citizen_id"| MCR
    M4 -.->|"POST Invoice / Order of Payment"| TRS
    M5 -.->|"POST Invoice / Order of Payment"| TRS
    TRS -.->|"POST payment.succeeded Webhook / O.R."| M4
    TRS -.->|"Official Receipt (OR-*)"| M5
    BPLO -.->|"GET clearance_status?business_id"| M4
    M4 -.->|"JSON clearance_valid: true/false"| BPLO
```

### 3.5 Integrated External Message Flow Specification Table

| Flow ID | Source Pool → Target Pool | Protocol / Endpoint | Trigger | Key Payload / Response |
| :--- | :--- | :--- | :--- | :--- |
| `MF-01` | GSMS (M1/M2) → Master Citizen Registry | `GET /api/v1/citizens.php?citizen_id={id}` | New Patient / Child registration | Returns verified Name, DOB, Gender, Address, Contact, Guardian |
| `MF-02` | GSMS (M4/M5) → Central Treasury | `POST /api/v1/treasury_bills.php` | Permit fee, septic quotation, or violation fine issued | Sends `service_module`, `invoice_number`, `amount`, `payer_name`; returns `treasury_bill_id`, `treasury_reference`, `PENDING` |
| `MF-03` | Citizen → Central Treasury | Physical OTC / GCash / Maya / Landbank | Citizen pays Order of Payment | Treasury issues Official Receipt (`OR-YYYY-...`) |
| `MF-04` | Central Treasury → GSMS (M4/M5) | `POST /api/treasury-webhook.php` (or Staff O.R. entry) | Payment confirmed | Sends `event: "payment.succeeded"`, `invoice_number`, `official_receipt_no`, `amount_paid`; unlocks permit/service release |
| `MF-05` | BPLO → GSMS (M4) | `GET /api/v1/clearance_status.php?business_id={id}` | Business applies/renews Mayor's Permit | Returns `clearance_valid: true/false`, `sanitation_status`, `inspection_passed`, `expiry_date` |
| `MF-06` | GSMS (Layer 6) → Gemini AI API | HTTPS POST (`GeminiAiService.php`) | 6-month predictive forecast request | Sends sanitized historical buckets (2s timeout; falls back to local OLS regression if unavailable) |

### 3.6 Step-by-Step Drawing Guide (Integrated Diagram)
1. **Set Page to Landscape (A4/Letter or 16:9 Wide Canvas):** Collaboration diagrams need horizontal breathing room for 5 Pools.
2. **Stack Pools Vertically in Exact Order:**
   * **Top:** `Citizen / Patient / Business Owner` (thin collapsed bar)
   * **Center (Large):** `GSMS — Health & Sanitation Management Module` with **6 horizontal Lanes** (M1–M5 + AI/DSS & Admin). Inside Lanes 1–5, place a **Collapsed Sub-Process (`[+]`)** box for each module (plus 2–3 milestone badges if desired).
   * **Bottom (3 Side-by-Side Collapsed Pools):** `Master Citizen Registry` (left, aligned under M1/M2), `LGU Central Treasury` (center, aligned under M4/M5), and `BPLO` (right, aligned under M4).
3. **Route Flows Without Crossings:**
   * Keep internal cross-module arrows (M1↔M2, M1↔M3, M2→M3, M1–M5→AI) as **solid Sequence Flows** or **Data Associations** strictly **inside Pool 2**.
   * Keep all external API/webhook/payment arrows as **dashed Message Flows (`o - - ▶`)** strictly **crossing Pool borders**, labeled with the exact HTTP method and endpoint (`GET /api/v1/citizens.php`, `POST /api/treasury-webhook.php`, `GET /api/v1/clearance_status.php`).
4. **Add a Clean Legend Box** in the bottom-right corner explaining `[+]` Collapsed Sub-Process, `───▶` Sequence Flow, `o - - ▶` Message Flow, `✕` XOR, `+` AND, and `○` OR.

---

## Part 4: Capstone Manuscript Packaging, Quality Audit & Defense Q&A Prep

### 4.1 Recommended Manuscript Structure & Export Specs
* **Figure Order in Chapter 3 / System Design:**
  * *Figure 3.X:* Integrated GSMS Health & Sanitation BPMN 2.0 Collaboration Diagram (Overview First)
  * *Figure 3.X+1:* Module 1 — Health Center Services BPMN 2.0 Process Diagram
  * *Figure 3.X+2:* Module 2 — Immunization & Nutrition BPMN 2.0 Process Diagram
  * *Figure 3.X+3:* Module 3 — Disease Surveillance & AI/DSS BPMN 2.0 Process Diagram
  * *Figure 3.X+4:* Module 4 — Sanitation Permits & Inspections BPMN 2.0 Process Diagram
  * *Figure 3.X+5:* Module 5 — Wastewater & Septic Management BPMN 2.0 Process Diagram
* **Export Settings:** Export as **SVG** (best for LaTeX/Google Docs/Word lossless scaling) or **PNG at 300 DPI** with transparent/white background. Use a **minimum 10–11pt readable font** inside task boxes after scaling to page width.

### 4.2 Pre-Submission BPMN 2.0 Compliance Checklist
- [ ] Every Pool has a clear organization/system name; every Lane matches a verified GSMS role/tier (`USER_TYPE_PROCESS_MATRIX.md`).
- [ ] Zero solid Sequence Flows (`───▶`) cross any Pool boundary (all cross-pool arrows are dashed Message Flows `o - - ▶`).
- [ ] Citizen / Patient / Business Owner is modeled as an **External Pool** (not an internal MIS user lane).
- [ ] Every diagram has explicit Start Event(s) and End Event(s) with no "dead-end" tasks.
- [ ] Every `XOR` (`X`) and `OR` (`O`) gateway has labeled outgoing branches (e.g., `[Yes]`/`[No]`, `[Compliant]`/`[Partially Compliant]`/`[Non-Compliant]`).
- [ ] Every `AND` (`+`) split (e.g., Wastewater triple-record generation) has a matching `AND` join or distinct terminal End Events.
- [ ] All tasks use **Verb + Noun** naming and appropriate icons (User 👤, Service ⚙️, Manual ✋).
- [ ] Key policy gates (`R1`, `R4`, `R5`, `R8`, `R14`, `R15`, `R16`, `R18`, `R20`, DOH PIDSR 2-SD, PD 856) are visible on gateways or annotations.
- [ ] External endpoints match the codebase (`api/v1/citizens.php`, `api/v1/treasury_bills.php`, `api/treasury-webhook.php`, `api/v1/clearance_status.php`).

### 4.3 Likely Panelist Questions & Verified Answers
1. **"Why is the Citizen/Applicant in a separate Pool instead of a Lane inside GSMS?"**
   * *Answer:* Per LGU operational policy (`docs/RESEARCH_BASIS_LOCAL_POLICIES.md`), citizens and business owners do not log into the internal Health Department MIS. In BPMN 2.0, external participants who interact via physical counter visits, printed Orders of Payment, or external portals must be modeled as separate Pools communicating via Message Flows.
2. **"How does your system prevent the Health Department from handling cash directly?"**
   * *Answer:* Enforced by **R14** and RA 7160 Sec. 170. GSMS only assesses fees and issues an **Order of Payment** (or posts an invoice to `POST /api/v1/treasury_bills.php`). Collection occurs exclusively at the **LGU Central Treasury** Pool, which returns either an asynchronous `payment.succeeded` webhook (`POST /api/treasury-webhook.php`) or an Official Receipt (`OR-...`) recorded by staff before permit release.
3. **"Are the Master Citizen Registry, Treasury, and BPLO integrations live external servers?"**
   * *Answer:* They are implemented as decoupled Tier-1 REST API & Webhook endpoints (`api/v1/citizens.php`, `api/v1/treasury_bills.php`, `api/treasury-webhook.php`, `api/v1/clearance_status.php`) and demonstrated end-to-end via `management/integration_simulator.php`, allowing zero-coupling handoffs to external LGU departments once deployed on the city network.
4. **"How does a doctor's consultation trigger a Disease Surveillance alert without flooding the system with false positives?"**
   * *Answer:* `ClinicalSurveillanceService` scans ICD-10 codes and keywords with a clinician-confirmation gate and 14-day patient+disease deduplication, while `AlertService` applies the DOH PIDSR 12-week moving baseline ($2\sigma$ threshold, minimum 3 cases) per Caloocan Zone before raising a Critical Outbreak Alert (`ALT-*`).
