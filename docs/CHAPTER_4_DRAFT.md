# CHAPTER 4
# SYSTEM DESIGN, DEVELOPMENT, AND IMPLEMENTATION

## 4.1 Requirements Engineering

Requirements were elicited, analyzed, specified, and validated following the **IEEE 29148** systems and software engineering standard. Because the system serves the **Caloocan City Government's Health and Sanitation Office** across five distinct operational domains—Health Center Services, Sanitation Permit Management, Immunization and Nutrition Management, Wastewater Services Management, and Health Surveillance Management—requirements were prioritized using the **MoSCoW method** (*Must have, Should have, Could have, Won't have*) in coordination with the Research Adviser acting as Product Owner and aligned with Philippine statutory health and sanitation regulations (PD 856, RA 9275, RA 10173, DOH AO No. 2012-0029, and ARTA-DTI-DILG-DICT JMC No. 01 s. 2021).

### 4.1.1 Stakeholder Analysis

The system enforces a **four-tier User-Type Role-Based Access Control (RBAC) model**—**System Admin**, **Admin**, **Other Staff**, and **Staff**—scoped across the office's operational departments, alongside external municipal subsystems and citizen beneficiaries. Table 4.1 summarizes the identified stakeholders, their roles, interest and influence levels, and primary needs.

**Table 4.1: Stakeholder Analysis**

| Stakeholder | System Role / Tier | Interest | Influence | Key Needs |
| :--- | :--- | :--- | :--- | :--- |
| **Department Directors & Coordinators** (Health Center Director, Sanitation Director, Immunization Coordinator, Surveillance Coordinator, Wastewater Lead) | **Admin** (Approvers & Department Heads) | High | High | Real-time operational KPIs, permit issuance & Treasury Official Receipt (OR) verification, outbreak alerts, Gemini AI executive summaries, automated reports, and department user oversight. |
| **System Administrator** | **System Admin** (IT Support & Governance) | High | High | Centralized user-type RBAC and account management across the 4 user types, configurable local health policies, audit trails, automated database backups/restore, and security monitoring. |
| **Licensed Clinical & Technical Specialists** (Doctors, Dentists, Nurses, Midwives, Nutritionists, Lab Technicians, Sanitary Inspectors, Surveillance Officers, Wastewater Officers) | **Other Staff** (Primary Clinical & Field Processors) | High | Medium | Fast patient triage and longitudinal EMR access, duty-roster appointment scheduling, digital inspection checklists, automated WHO growth/BMI computation, and PIDSR outbreak alerts without redundant manual encoding. |
| **Frontline Clerks & Encoders** (Medical Records Clerk, Appointment Clerk, Permit Clerk, Sanitation Permit Clerk/Cashier, Nutrition Educator) | **Staff** (Intake & Administrative Processors) | High | Medium | Unified patient/child registration, single-screen triage check-in, sanitation permit intake (including incomplete-document staging), septic tank registration, and Order of Payment generation. |
| **Citizens / Residents & Business Owners of Caloocan City** | **External End-Users** (Mobile App & Public Verification) | High | Medium | Remote appointment booking, sanitation permit applications, digital immunization/prescription viewing, septic desludging requests, public QR permit verification, and timely multi-channel notifications. |
| **LGU External Subsystems** (Master Citizen Registry, Central Treasury Office [CTO], Business Permits & Licensing Office [BPLO]) | **External Integrations** (Tier 1 Microservices) | Medium | High | Standardized REST API contracts (`citizen_id`, `business_id`, `transaction_id`), strict separation of cash collection (CTO webhooks), and automated sanitary clearance gating for Mayor's Business Permits. |
| **Google Gemini API (with Local OLS Fallback)** | **External AI Service** | Low | Low | Clean, sanitized, rate-limited API payloads with strict prompt-injection isolation and graceful offline fallback. |

**Figure 4.1: Stakeholder Power-Interest Grid**

```mermaid
quadrantChart
    title Figure 4.1: Stakeholder Power-Interest Grid
    x-axis Low Interest --> High Interest
    y-axis Low Influence --> High Influence
    quadrant-1 Manage Closely
    quadrant-2 Keep Satisfied
    quadrant-3 Monitor
    quadrant-4 Keep Informed / Involved
    "Dept. Directors & Coordinators": [0.85, 0.88]
    "System Administrator": [0.82, 0.80]
    "External LGU Subsystems (CTO/BPLO)": [0.55, 0.82]
    "Clinical & Field Specialists": [0.88, 0.45]
    "Frontline Clerks & Encoders": [0.80, 0.35]
    "Citizens & Business Owners": [0.75, 0.30]
    "Gemini AI / External APIs": [0.20, 0.20]
```

*Placement rationale:* Department Directors, Coordinators, and the System Administrator are placed in **Manage Closely** because they govern policy compliance, permit approval, and system security. External LGU Subsystems (CTO, BPLO, Citizen Registry) sit at the boundary of **Keep Satisfied / Manage Closely** due to statutory separation-of-duties mandates. Clinical/Field Specialists, Frontline Clerks, and Citizens sit in **Keep Informed / Involved** as primary daily operators and service beneficiaries, while external AI/SMTP APIs are placed in **Monitor**.

---

### 4.1.2 Elicitation Techniques

Requirements were gathered through a combination of statutory document analysis, iterative prototype reviews with the Adviser (Product Owner), formal pre-oral defense panel evaluation, and structured validation instruments prepared for City Health Office (CHO) personnel and Caloocan City residents. Table 4.2 details each technique and its outputs.

**Table 4.2: Requirements Elicitation Techniques and Outcomes**

| Technique | Participants / Sources | Date | Key Findings | Resulting Requirements |
| :--- | :--- | :--- | :--- | :--- |
| **Document & Policy Analysis** | Philippine statutes & DOH/LGU issuances: PD 856 (Sanitation Code), RA 9275 (Clean Water Act), RA 10173 (Data Privacy Act), RA 7160 Sec. 170 (LGU Treasury separation), DOH AO 2012-0029 (PhilPEN), ARTA JMC 01 s. 2021, CSC MC 21 s. 1991 | Jul – Oct 2026 | Health offices cannot directly collect cash (must issue Order of Payment for CTO); sanitary inspections require 48-hour order service and 15-day compliance cycles; patient PII/PHI requires encryption, consent, and RBAC; disease surveillance requires 12-week baseline outbreak thresholds. | FR-01, FR-03, FR-06, FR-11, NFR-02, NFR-06, Data Model (4.5) |
| **UI Prototyping & Iterative Sprint Reviews** | Research Adviser (Product Owner) & 5-member Development Team (Figma wireframes & working increments) | Jul 11 – Oct 10, 2026 | Fragmented workflows across 5 modules caused redundant patient encoding; staff needed a unified dashboard, assessment-first triage flow, and automated report scheduling. | FR-02, FR-04, FR-05, FR-08, NFR-04 |
| **Pre-Oral Defense Panel Review** | Capstone Review Panel (Dr. Ian L. Tiao, Khristian Hosena, Ronald G. Roldan Jr.) | Oct 10, 2026 | Identified 12 critical domain revisions: replace ER triage with primary care assessment, enforce doctor duty-roster slots, decouple cash payments to CTO, expand Caloocan GIS to all 188 barangays/16 zones, and adopt DOH PIDSR 12-week 2-SD baselines. | Refined FR-02, FR-03, FR-05, FR-06, FR-07 |
| **Structured Policy Validation Interview** | Caloocan City Health Office (CHO) Focal Personnel (12-item validation sheet covering R3, R5, R7, R14, R16) | Scheduled (Pending CHO Sign-Off) | Configurable statutory defaults active in `HealthPolicy.php` pending formal CHO focal-person sign-off. | Validates configurable thresholds in FR-02, FR-03 |
| **Stakeholder & Resident Survey (ISO/IEC 25010)** | Planned **N = 40** respondents (30 Caloocan residents, 10 Health & Sanitation staff via convenience sampling) | Scheduled (Sprint 7 UAT) | Instrument validated; respondent data collection scheduled for service accessibility, usability, and performance evaluation. | Validates FR-09, FR-10, NFR-01, NFR-04 |

The CHO Policy Validation Interview Sheet and the ISO/IEC 25010 Evaluation Questionnaire are provided in **Appendix C**.

---

### 4.1.3 Functional Requirements

All functional requirements are written to be atomic, unambiguous, and verifiable, and are mapped to the study's seven Specific Objectives (**O1–O7**) defined in Section 1.4.2.

**Table 4.3: Functional Requirements Specification**

| ID | Functional Requirement | Priority (MoSCoW) | Source | Linked Objective |
| :--- | :--- | :--- | :--- | :--- |
| **FR-01** | The system shall authenticate personnel using bcrypt-hashed passwords, 6-digit email OTP verification (3-minute TTL) for privileged roles, and enforce 4-tier user-type RBAC (`System Admin`, `Admin`, `Other Staff`, `Staff`) scoped by department. | Must | Policy Analysis, Sprint Reviews | O1, O7 |
| **FR-02** | The system shall manage Health Center Services—including patient registration, duty-roster appointment scheduling (AM/PM 8-slot capacity), vital-signs assessment/triage queue, clinical consultations, EMR history, prescriptions (90-day refill validity), and outbound hospital referrals. | Must | Policy Analysis, Panel Review | O1, O2 |
| **FR-03** | The system shall manage Sanitation Permits & Inspections—including permit intake (supporting incomplete-document staging), Order of Payment generation, Central Treasury Official Receipt (OR) webhook/manual verification, digital sanitary inspection checklists, 15-day compliance tracking, QR-coded PDF permit issuance (`modules/sanitation/verify_permit.php`), and BPLO clearance status API. | Must | Policy Analysis, Panel Review | O1, O2 |
| **FR-04** | The system shall manage Immunization & Nutrition—including child registration, DOH NIP 3-item pre-vaccination safety screening, 14-dose EPI compliance tracking, automatic vaccine inventory deduction, WHO child growth/adult BMI assessments, and doctor-to-vaccinator referrals. | Must | Policy Analysis, Sprint Reviews | O1, O2 |
| **FR-05** | The system shall manage Wastewater & Septic Services—including septic tank registry (`ST-*`), PD 856 / RA 9275 3–5 year desludging cycle status computation, service request dispatch to accredited providers, maintenance checklists, and billing/invoicing. | Must | Policy Analysis, Panel Review | O1, O2 |
| **FR-06** | The system shall perform Health Surveillance—including manual/bulk CSV case logging, automated clinical-to-surveillance ICD-10/keyword bridging, 12-week moving-baseline mean + 2 SD (PIDSR) outbreak alert generation across 188 barangays/16 zones, 14-day spatial clustering, and interactive GIS mapping. | Must | Policy Analysis, Panel Review | O1, O2 |
| **FR-07** | The system shall integrate the Google Gemini API (with deterministic local OLS linear regression fallback) to analyze centralized records, detect trends, and generate advisory decision-support summaries with strict human-in-the-loop review. | Must | Adviser/PO, Sprint Reviews | O3 |
| **FR-08** | The system shall generate, schedule (`bin/scheduler.php`), and export standardized operational and executive reports in PDF (Dompdf), Excel (PhpSpreadsheet), and CSV (UTF-8 BOM, formula-injection sanitized) formats. | Must | Adviser/PO, QA Audit | O4 |
| **FR-09** | The system shall provide backend API and Supabase Realtime integration for the Citizen Mobile Application—supporting appointment reservations, permit applications, digital immunization cards, prescription viewing, desludging requests, and RA 10173 consent capture. | Must | Adviser/PO, System Specs | O5 |
| **FR-10** | The system shall dispatch notifications and advisories across in-app alerts, email (PHPMailer/SMTP), and configurable SMS/push channels for appointments, permit updates, vaccination schedules, wastewater alerts, and outbreak notices. | Should | Adviser/PO, Sprint Reviews | O6 |
| **FR-11** | The system shall record an immutable audit trail (`activity_logs`) of all user logins, record mutations, policy overrides, and export actions, and support automated unattended SQL database backups and verified restore. | Must | Policy Analysis, QA Audit | O1, O7 |
| **FR-12** | The system shall integrate with external Tier 1 LGU microservices (Master Citizen Registry `GET /api/v1/citizens.php`, Central Treasury `POST /api/v1/treasury_bills.php` & `POST /api/treasury-webhook.php`, and BPLO `GET /api/v1/clearance_status.php`). | Should | Enterprise Architecture | O1, O2 |

---

### 4.1.4 Non-Functional Requirements

Non-functional requirements are organized according to **ISO/IEC 25010:2011** quality characteristics (retained for alignment with the study's eight-characteristic evaluation instrument; the 2023 revision later renamed Usability to Interaction Capability, Portability to Flexibility, and added Safety), with explicit measurable targets and verification locations.

**Table 4.4: Non-Functional Requirements Specification (ISO/IEC 25010)**

| ID | ISO/IEC 25010 Characteristic | Measurable Requirement | Verification Section |
| :--- | :--- | :--- | :--- |
| **NFR-01** | Performance Efficiency | 95th-percentile (p95) API and page response time shall be $\le 500\t ms$ under 100 concurrent virtual users (VUs), with an HTTP 5xx error rate $< 1\%$. | Section 4.9.3 |
| **NFR-02** | Security | Passwords shall use bcrypt (cost factor 12); all traffic shall use HTTPS/TLS 1.2+ (TLS 1.3 in production); 20 sensitive PII/PHI database columns shall be encrypted with PostgreSQL `pgcrypto` AES-256; SAST/DAST and AI prompt-injection tests shall yield 0 critical vulnerabilities. | Section 4.9.4 |
| **NFR-03** | Reliability | Automated unattended database backups shall cover all 38 canonical schema tables with 0% data loss on populated tables and verified parity across core operational tables, achieving a Recovery Time Objective (RTO) $< 15\text{ minutes}$ and Recovery Point Objective (RPO) $< 24\text{ hours}$. | Section 4.9.3 |
| **NFR-04** | Usability | The system shall achieve WCAG 2.1 Level AA accessibility across audited core criteria (contrast $> 4.5:1$, keyboard navigation, ARIA live regions) and an overall ISO/IEC 25010 Usability weighted mean $\ge 3.41$ ("Agree" / Very Satisfactory) during UAT. | Section 4.9.2 & 4.10.1 |
| **NFR-05** | Compatibility | The web platform shall operate without layout breakage or functional regression on modern Chromium (Chrome, Edge), Firefox, Safari, and mobile browsers, and expose standard JSON REST endpoints for external LGU services. | Section 4.9.1 & 4.9.2 |
| **NFR-06** | Privacy (Security / Compliance) | Explicit RA 10173 data privacy consent shall be captured prior to citizen data collection; PostgreSQL Row-Level Security (RLS) and server-side RBAC shall restrict access strictly by assigned role and department scope. | Section 4.6.3 & 4.9.4 |
| **NFR-07** | Maintainability | Codebase shall follow modular MVC + Service-Oriented Architecture, pass PHPStan Level 5 static analysis with 0 errors across core files, and maintain automated regression test suites covering core domain policies. | Section 4.9.2 & 4.9.4 |
| **NFR-08** | Portability | The application shall be containerized via Nixpacks (`nixpacks.toml`) for repeatable deployment on Dokploy/cloud hosts and local XAMPP environments using environment-variable configuration (`.env`). | Section 4.6.2 |

---

### 4.1.5 User Stories, Acceptance Criteria, and Use Cases

**Representative User Stories & Acceptance Criteria (Given-When-Then)**

- **US-01 (FR-02 — Health Center Assessment-First Consultation):**
  *As a Health Center Doctor, I want the system to require a completed nurse vital-signs assessment before opening a consultation so that clinical triage data is always present and emergency cases are prioritized.*
  - **AC-1:** **Given** a patient is in `triage_queue` with status `waiting` and no vital-signs assessment record, **when** a doctor attempts to submit a consultation via `POST /api/consultations.php`, **then** the system rejects the request with HTTP `422` and prompts for vital-signs intake first.
  - **AC-2:** **Given** a nurse records vital signs showing critical distress, **when** the assessment is saved, **then** the Decision Support engine flags priority `critical` and enables direct outbound hospital referral (Rule R4).

- **US-02 (FR-03 — Sanitation Permit Application & Treasury Verification):**
  *As a Sanitation Director, I want the system to block final Sanitary Permit issuance until both a compliant inspection verdict and a verified Central Treasury Official Receipt (OR) are recorded so that the office complies with RA 7160 Sec. 170 and PD 856.*
  - **AC-1:** **Given** a business permit application has status `pending` and `paid = false`, **when** the Sanitation Director attempts to release the digital permit, **then** the system blocks release and requires an Order of Payment (`OP-*`) settled via Central Treasury (`POST /api/treasury-webhook.php` or verified OR number).
  - **AC-2:** **Given** the application has a verified OR and a `compliant` inspection verdict, **when** the Sanitation Director approves the permit, **then** the system generates a QR-coded PDF certificate (`QR-SAN-YYYY-XXXX`), updates `clearance_valid = true` for BPLO, and logs the action in `activity_logs`.

**Use Case Specification: UC-03 — Process and Issue Sanitary Permit**

| Attribute | Description |
| :--- | :--- |
| **Use Case ID & Name** | UC-03: Process and Issue Sanitary Permit |
| **Primary Actors** | Permit Clerk (Staff), Sanitary Inspector (Other Staff), Sanitation Director (Admin) |
| **Secondary Actors** | Business Owner (External), Central Treasury Office (CTO), BPLO |
| **Preconditions** | Staff users are authenticated with valid Sanitation department RBAC roles; Business Owner submits application details. |
| **Main Flow** | 1. Permit Clerk encodes the permit application (or receives it via Citizen Mobile App) and generates an Order of Payment (`OP-YYYY-XXXXX`).<br>2. System dispatches the billing assessment to CTO (`POST /api/v1/treasury_bills.php`).<br>3. Business Owner pays at CTO; CTO fires `POST /api/treasury-webhook.php` with `official_receipt_no`, updating `paid = true`.<br>4. Sanitation Director assigns a Sanitary Inspector (`InspectionPolicy::canSchedule()`).<br>5. Inspector conducts field inspection and submits the digital PD 856 checklist with verdict `compliant`.<br>6. Sanitation Director approves the permit.<br>7. System auto-generates the QR-coded PDF certificate (`PermitDocument::autoGenerateForPermit()`), exposes `clearance_valid = true` to BPLO (`GET /api/v1/clearance_status.php`), sends a notification, and writes an audit log entry. |
| **Alternate Flows** | **A1 (Incomplete Documents — Rule R15):** At Step 1, if required attachments are missing, the Permit Clerk may stage the application as `[PENDING]`, but inspector assignment is blocked until documents are completed.<br>**A2 (Partially Compliant Inspection — Rule R16):** At Step 5, if verdict is `partially_compliant`, the system issues a Sanitary Order within 48 hours and starts a 15-calendar-day compliance timer for re-inspection (max 2 orders before revocation track).<br>**A3 (Non-Compliant):** At Step 5, if verdict is `non_compliant`, the permit is marked `rejected` with inspection remarks and the Business Owner is notified. |
| **Postconditions** | Digital Sanitary Permit is stored in `public.permits` and `public.permit_documents` with status `approved`; audit record exists in `public.activity_logs`. |
| **Linked FRs** | FR-01, FR-03, FR-08, FR-10, FR-11, FR-12 |

**Figure 4.2: System Use Case Diagram**

```mermaid
flowchart LR
    %% Actors
    Citizen(["Citizen / Business Owner"])
    Staff(["Frontline Staff / Clerks"])
    Specialist(["Clinical & Field Specialists"])
    Admin(["Dept. Directors / Coordinators"])
    SysAdmin(["System Administrator"])
    ExtLGU(["CTO / BPLO / Citizen Registry"])
    Gemini(["Gemini AI API"])

    subgraph HSMIS ["Caloocan Health & Sanitation MIS"]
        UC1(("Register & Verify Citizen"))
        UC2(("Book Appointment & Triage"))
        UC3(("Conduct Consultation & EMR"))
        UC4(("Track Immunization & Nutrition"))
        UC5(("Process Sanitary Permit & Inspection"))
        UC6(("Schedule Septic Desludging"))
        UC7(("Log & Detect Disease Outbreaks"))
        UC8(("Generate AI Insights & Reports"))
        UC9(("Manage RBAC, Policies & Backups"))
    end

    Citizen --> UC2
    Citizen --> UC4
    Citizen --> UC5
    Citizen --> UC6

    Staff --> UC1
    Staff --> UC2
    Staff --> UC4
    Staff --> UC5
    Staff --> UC6

    Specialist --> UC2
    Specialist --> UC3
    Specialist --> UC4
    Specialist --> UC5
    Specialist --> UC6
    Specialist --> UC7

    Admin --> UC5
    Admin --> UC7
    Admin --> UC8

    SysAdmin --> UC9
    SysAdmin --> UC8

    UC1 -.-> ExtLGU
    UC5 -.-> ExtLGU
    UC8 -.-> Gemini
```

---

## 4.2 High-Level System Design

### 4.2.1 System Context Diagram

Figure 4.3 illustrates the system boundary of the **Caloocan Health and Sanitation Management Information System (HSMIS)** and its interactions with human actors, the companion Citizen Mobile App, external LGU microservices, and third-party services.

**Figure 4.3: System Context Diagram**

```mermaid
flowchart LR
    Citizen["Citizens & Business Owners\n(Mobile App / Public QR Portal)"]
    Staff["Health & Sanitation Personnel\n(Staff, Specialists, Directors, SysAdmin)"]
    Registry["Master Citizen Registry\n(Tier 1 LGU Service)"]
    CTO["Central Treasury Office (CTO)\n(Tier 1 LGU Service)"]
    BPLO["Business Permits & Licensing\n(BPLO - Tier 1 LGU Service)"]
    Gemini["Google Gemini AI API\n(+ Local OLS Fallback)"]
    SMTP["Email / Notification Gateways\n(PHPMailer SMTP / Realtime)"]

    HSMIS(("Caloocan Health &\nSanitation MIS\n(GSMS Module)"))

    Citizen -- "Appointments, permit/desludging requests,\nRA 10173 consent, QR verification" --> HSMIS
    HSMIS -- "Digital immunization cards, prescriptions,\npermit status, advisories" --> Citizen

    Staff -- "Clinical records, inspections, surveillance,\napprovals, policy & RBAC config" --> HSMIS
    HSMIS -- "Role dashboards, triage queues, GIS maps,\nAI insights, PDF/XLSX/CSV reports" --> Staff

    HSMIS -- "GET /api/v1/citizens.php?citizen_id" --> Registry
    Registry -- "Verified citizen demographics" --> HSMIS

    HSMIS -- "POST /api/v1/treasury_bills.php\n(Order of Payment)" --> CTO
    CTO -- "POST /api/treasury-webhook.php\n(payment.succeeded + OR No.)" --> HSMIS

    BPLO -- "GET /api/v1/clearance_status.php?business_id" --> HSMIS
    HSMIS -- "clearance_valid, expiry_date" --> BPLO

    HSMIS -- "Sanitized aggregated KPIs &\nsurveillance trends" --> Gemini
    Gemini -- "Advisory executive summaries &\nDSS recommendations" --> HSMIS

    HSMIS -- "OTP codes, scheduled reports,\nstatus alerts" --> SMTP
    SMTP -- "Delivery status" --> HSMIS
```

**External Entity Data Flows:**
- **Citizens & Business Owners:** Submit appointment reservations, sanitation permit applications, septic desludging requests, and RA 10173 consent via the companion mobile app (or verify QR certificates publicly). Receive digital immunization records, prescriptions, status updates, and public health advisories.
- **Health & Sanitation Personnel:** Encode and process patient consultations, immunizations, sanitary inspections, wastewater schedules, disease surveillance cases, and approvals. Receive real-time KPI dashboards, GIS outbreak heatmaps, AI decision-support summaries, and automated PDF/Excel/CSV reports.
- **Master Citizen Registry:** Receives `citizen_id` lookup queries and returns verified demographic profiles to prevent duplicate or erroneous encoding.
- **Central Treasury Office (CTO):** Receives payable billing assessments (Orders of Payment) for sanitation permits and wastewater services, and fires asynchronous `payment.succeeded` webhooks containing the Official Receipt number to enforce separation of duties.
- **BPLO:** Queries sanitary clearance validity (`clearance_status`) by `business_id` to gate Mayor's Business Permit issuance.
- **Google Gemini AI API:** Receives sanitized, anonymized aggregate datasets wrapped in `<untrusted_data>` XML boundaries and returns advisory trend analyses and narrative report summaries.
- **Email / Notification Services:** Receive 6-digit OTP authentication codes, scheduled report attachments, and status alerts via PHPMailer/SMTP and Supabase Realtime.

---

### 4.2.2 Overview of the Integrated System

The system follows a **Layered Dual-Pipeline Enterprise Architecture** (Figure 4.4): a **Clinical Health Pipeline** connecting Health Center Services, Immunization & Nutrition, and Disease Surveillance via shared `patient_id` foreign keys and automated clinical bridges; and an **Environmental & Municipal Utility Pipeline** encompassing Sanitation Permits & Inspections and Wastewater & Septic Management. Both pipelines share a unified Platform Core (RBAC/2FA, Audit Trail, Barangay Registry, Automated Reporting, and Gemini AI DSS).

**Figure 4.4: Layered Integrated System Architecture**

```mermaid
flowchart TB
    subgraph Presentation ["Presentation Layer"]
        WebUI["Web Administrative MIS\n(Tailwind CSS, Vanilla JS, ApexCharts, MapLibre/Leaflet GIS)"]
        MobileUI["Citizen Companion Mobile App\n(Supabase Realtime & Edge Functions)"]
        PublicQR["Public Permit QR Verification\n(verify_permit.php)"]
    end

    subgraph Application ["Application & Service Layer (PHP 8.2+ Custom MVC + SOA)"]
        subgraph Clinical ["Clinical Health Pipeline"]
            M1["Health Center Services\n(Triage, Consultations, EMR, Rx)"]
            M2["Immunization & Nutrition\n(EPI, Vaccine Inventory, WHO Growth)"]
            M3["Disease Surveillance\n(PIDSR moving-baseline mean + 2 SD (PIDSR), GIS Clustering)"]
            M1 <--> M2
            M1 <--> M3
            M2 --> M3
        end
        subgraph Environmental ["Environmental & Utility Pipeline"]
            M4["Sanitation Permits & Inspections\n(PD 856, CTO/BPLO, QR Permits)"]
            M5["Wastewater & Septic Management\n(RA 9275, Siphoning FSM, Billing)"]
        end
        CoreSvc["Cross-Cutting Services\n(Auth/OTP/RBAC, Gemini AI DSS, Export/Scheduler, Notifications, Audit)"]
    end

    subgraph Data ["Data & Infrastructure Layer"]
        PG[("Supabase PostgreSQL + PostgREST\n(38+ Tables, RLS, pgcrypto AES-256)")]
        Vault["Supabase Vault & S3 Object Storage\n(Encryption Keys, PDFs, Backups)"]
    end

    Presentation --> Application
    Application --> Data
```

**Module-to-Functional Requirement Mapping:**
- **Account, RBAC & Audit Core:** Authentication, 6-digit OTP, 4-tier user-type RBAC, `activity_logs`, automated backups (**FR-01, FR-11**).
- **Health Center Services (`modules/healthservices/`):** Patient registry, duty-roster appointments, vital-signs triage, consultations, EMR, prescriptions, referrals (**FR-02**).
- **Sanitation Permits & Inspections (`modules/sanitation/`):** Applications, CTO Order of Payment & webhooks, PD 856 inspections, QR PDF permits, BPLO clearance API (**FR-03, FR-12**).
- **Immunization & Nutrition (`modules/immunization/`):** Child registry, NIP safety screening, EPI tracking, vaccine stock deduction, WHO growth/BMI assessments (**FR-04**).
- **Wastewater & Septic Management (`modules/services/`):** Septic tank registry, 3–5 year siphoning FSM, provider dispatch, maintenance checklists, invoicing (**FR-05**).
- **Health Surveillance (`modules/surveillence/`):** Case logging, clinical ICD-10 bridge, 12-week moving-baseline mean + 2 SD (PIDSR) outbreak detection, 14-day spatial clustering, 3D WebGL GIS (**FR-06**).
- **AI Analytics, DSS & Automated Reporting:** Gemini API (`gemini-3.6-flash`) with local OLS fallback, Dompdf/PhpSpreadsheet/CSV exports, `bin/scheduler.php` cron (**FR-07, FR-08**).
- **Citizen Mobile Application & Notifications:** Implemented React Native (0.88.1) / Expo (~58.1.1) / TypeScript companion app (`CitizenApp-HealthSanitation`, 7 Health & Sanitation screens in `app/health/`), `citizen-health` Supabase Edge Function, RA 10173 consent ledger, and multi-channel alerts (**FR-09, FR-10**).

**End-to-End Operational Scenario (Clinical-to-Surveillance & AI Pipeline):**
A resident books a health center appointment via the Citizen Mobile App → Frontline Clerk checks the patient into `triage_queue` → Nurse records vital signs (`39.2°C` fever, rash) and flags priority `high` → Doctor conducts the consultation and records a suspected Dengue diagnosis → `ClinicalSurveillanceService` automatically bridges the case into `surveillance_cases` → `AlertService` evaluates the 12-week moving baseline ($\mu + 2\sigma$) for that Caloocan zone, detects a 14-day cluster of $\ge 3$ cases, and triggers a Critical Outbreak Alert (`ALT-*`) on the GIS map → `AiAnalyticsService` sends sanitized aggregate counts to the Gemini API to draft an advisory executive briefing and recommended response plan for the Surveillance Coordinator.

---

## 4.3 Business Process Architecture (BPMN 2.0)

### 4.3.1 As-Is Process Model

Prior to the proposed system, Health and Sanitation Office workflows in South Caloocan relied on disconnected paper logbooks, carbon-copy inspection slips, manual Excel compilation, and in-person visits across multiple desks. Figure 4.5 models the legacy **As-Is** Sanitary Permit and Disease Reporting workflow with annotated bottlenecks.

**Figure 4.5: As-Is Business Process Model (Manual Paper-Based Workflow)**

```mermaid
flowchart TD
    subgraph Resident ["Lane: Citizen / Business Owner"]
        A1["Visits office in person &\nfills out paper form"]
        A5["Queues at Treasury &\nreturns with paper OR"]
        A8["Returns to office to claim\nprinted certificate"]
    end

    subgraph Clerk ["Lane: Frontline Clerk"]
        A2["Manually checks ID &\nlogs in paper logbook"]
        A3{"Record found\nin cabinet?"}
        A4["Searches physical folders\n(Pain Point: Lost/slow files)"]
        A7["Manually re-types details\nto print permit / Excel report"]
    end

    subgraph Inspector ["Lane: Inspector / Director"]
        A6["Conducts paper checklist\ninspection & manual sign-off"]
    end

    A1 -->|"Pain Point: Travel & queue"| A2
    A2 -->|"Pain Point: Duplicate encoding"| A3
    A3 -->|No| A4 --> A5
    A3 -->|Yes| A5
    A5 -->|"Pain Point: No digital payment sync"| A6
    A6 -->|"Pain Point: Queue & carbon-copy delays"| A7
    A7 -->|"Pain Point: Typos & 7-14d report lag"| A8

    style A4 fill:#fee2e2,stroke:#dc2626
    style A7 fill:#fee2e2,stroke:#dc2626
```

**Identified As-Is Pain Points:**
1. **Manual Encoding & Siloed Logbooks:** Clerks re-encode identical citizen and business details across separate notebooks for consultations, immunizations, permits, and wastewater requests.
2. **Delayed Outbreak Detection:** Weekly paper clinic logs are aggregated manually in spreadsheets, creating a 7–14 day lag before disease clusters are recognized.
3. **Physical File Retrieval & Carbon-Copy Slips:** Sanitary inspectors use paper checklists and manual ledgers, making expired-permit tracking and re-inspection follow-ups error-prone.
4. **In-Person Travel & Lack of Status Visibility:** Citizens must visit the office repeatedly to submit applications, verify payment receipts, and follow up on clearances.
5. **Slow Executive Reporting:** Compiling monthly statistics and narrative summaries across five divisions takes days of manual spreadsheet consolidation.

---

### 4.3.2 To-Be Process Model

Figures 4.6 through 4.10 model the digitalized **To-Be** BPMN 2.0 workflows for each of the five operational modules, followed by **Figure 4.11**, which presents the integrated multi-pool collaboration diagram linking all five modules with external Tier 1 LGU microservices and the Gemini AI engine (as specified in `docs/BPMN_2_0_DIAGRAM_GUIDE.md`).

**Figure 4.6: To-Be BPMN — Module 1: Health Center Services**

```mermaid
flowchart LR
    subgraph EXT["External Pools"]
        PAT["Patient / Citizen (Walk-in or Mobile App)"]
        MCR["Master Citizen Registry API"]
    end

    subgraph HC["GSMS — Module 1: Health Center Services"]
        subgraph L1["Lane 1: Frontdesk / Clerk"]
            S1(("Start: Walk-in / Appt"))
            T1["Search Patient Record"]
            G1{"XOR: Patient Exists?"}
            T2["Register New Patient"]
            G2{"XOR: Visit Type?"}
            T3["Book Scheduled Appointment"]
            T4["Check-in Approved Appt"]
            T5["1-Click Walk-in Check-in"]
        end

        subgraph L4["Lane 4: Automated System"]
            SYS1["DoctorScheduleService: Check AM/PM 8-Slot Quota"]
            SYS2["Merge R1 into triage_queue (status: waiting)"]
            SYS3["Compute DSS Triage Priority & Save assessment"]
            SYS4["Enforce Assessment-First Guard (HTTP 422) & Save consultation"]
            SYS5["Sync ClinicalSurveillanceService & Auto-Aggregate EMR (R2)"]
        end

        subgraph L2["Lane 2: Nurse / Triage"]
            T6["Call Next Patient & Record Vitals"]
            G3{"XOR: Emergency Referral? (R4)"}
        end

        subgraph L3["Lane 3: Doctor / Clinician"]
            T7["Conduct Consultation & Enter ICD-10 Diagnosis"]
            G4{"OR: Post-Consult Orders"}
            T8["Issue Prescription (R5 90-Day Refill) -> prescriptions"]
            T9["Create Hospital Referral -> referrals"]
            T10["Queue Immunization Referral -> immunization_referrals"]
            E1(("End: Visit Complete"))
        end
    end

    PAT -.->|"Walk-in / Mobile Booking"| S1
    T2 -.->|"GET /api/v1/citizens.php"| MCR
    S1 --> T1 --> G1
    G1 -->|"No"| T2 --> G2
    G1 -->|"Yes"| G2
    G2 -->|"Scheduled"| T3 --> SYS1 --> T4 --> SYS2
    G2 -->|"Walk-in"| T5 --> SYS2
    SYS2 --> T6 --> SYS3 --> G3
    G3 -->|"Yes (Critical R4)"| T9 --> E1
    G3 -->|"No (Standard)"| T7 --> SYS4 --> SYS5 --> G4
    G4 -->|"Rx Needed"| T8 --> E1
    G4 -->|"Referral"| T9 --> E1
    G4 -->|"Imm Referral"| T10 --> E1
    G4 -->|"Consult Only"| E1
```

**Figure 4.7: To-Be BPMN — Module 2: Immunization & Nutrition**

```mermaid
flowchart LR
    subgraph EXT["External Pool"]
        GUA["Patient / Parent / Guardian"]
    end

    subgraph IM["GSMS — Module 2: Immunization & Nutrition"]
        subgraph L1["Lane 1: Midwife / Nurse"]
            S1(("Start: Walk-in / Triage / Doctor Ref"))
            T1["Search or Register Child (IMM-YYYY-XXX)"]
            P1{"AND: Parallel R8 Tracks"}
            T2["Pre-Vaccination Screening (DOH NIP 3-Item: Temp, Allergy, Consent)"]
            G1{"XOR: temp >= 38.0C or Contraindication?"}
            T3["Administer Vaccine & Record Dose (Valid Batch)"]
            E_DEF(("Escalation End: Defer & Refer to Doctor"))
        end

        subgraph L3["Lane 3: Automated System"]
            SYS1["Auto-Sync Under-5 Patients (1x/hr)"]
            SYS2["Recalc 14-Dose EPI % & Auto-Deduct vaccine_inventory (-1)"]
            SYS3["Compute WHO Z-Score / Adult BMI & Sync growth_measurements"]
            SYS4["POST api/triage-queue.php (Critical Malnutrition Escalation)"]
        end

        subgraph L2["Lane 2: Nutritionist / BNS"]
            T4["Record Weight, Height & Supplements"]
            G2{"XOR: Critical Malnutrition?"}
            T5["Log Emergency Nutrition Intervention"]
            T6["Update Growth Chart & Next Visit"]
            E_OK(("End: Program Visit Logged"))
        end
    end

    GUA -.->|"Brings Child / Consent"| S1
    SYS1 --> T1
    S1 --> T1 --> P1
    P1 -->|"Track A: Immunization"| T2 --> G1
    G1 -->|"Yes (temp >= 38.0C)"| E_DEF
    G1 -->|"No (Cleared)"| T3 --> SYS2 --> E_OK
    P1 -->|"Track B: Nutrition"| T4 --> SYS3 --> G2
    G2 -->|"Yes (Critical)"| T5 --> SYS4 --> E_OK
    G2 -->|"No (Normal/Moderate)"| T6 --> E_OK
```

**Figure 4.8: To-Be BPMN — Module 3: Disease Surveillance & AI/DSS**

```mermaid
flowchart LR
    subgraph EXT["External Pool"]
        GEM["Gemini AI API (gemini-3.6-flash)"]
    end

    subgraph SURV["GSMS — Module 3: Disease Surveillance & AI/DSS"]
        subgraph L1["Lane 1: Surveillance Officer"]
            S1(("Start: Manual Report / CSV Import"))
            T1["Submit Case Report (CS-YYYY-NNN)"]
            T2["Investigate & Verify 2-Item DOH PIDSR Checklist"]
            G1{"XOR: Case Confirmed?"}
            T3["Review GIS Map, DSS Action Cards & Resolve Case"]
            E1(("End: Case / Alert Closed"))
        end

        subgraph L2["Lane 2: Automated Detection & GIS Engine"]
            S2(("Message Start: ClinicalSurveillanceService / Overdue VPD"))
            SYS1["14-Day Deduplication & pgcrypto PII Encryption"]
            SYS2["Run 12-Wk moving-baseline mean + 2 SD (PIDSR) (11 Diseases / 16 Zones)"]
            G2{"XOR: Threshold Breached?"}
            SYS3["Upsert Critical Alert (ALT-*) or Watch (WCH-*)"]
            SYS4["Detect 14-Day Spatial Cluster (>= 3 Cases) & Render MapLibre GIS"]
        end

        subgraph L3["Lane 3: Gemini AI & DSS Engine"]
            SYS5["Supabase Realtime -> GET api/analytics.php"]
            SYS6["Call Gemini AI (2s Timeout) -> OLS Linear Regression Fallback"]
            SYS7["Log Advisory Forecast to ai_analytics_logs"]
        end
    end

    S1 --> T1 --> SYS1
    S2 --> SYS1
    SYS1 --> T2 --> G1
    G1 -->|"No (Dismissed)"| E1
    G1 -->|"Yes (Confirmed)"| SYS2 --> G2
    G2 -->|"Normal"| SYS4
    G2 -->|"Watch (>= u+1s) / Outbreak (>= u+2s & >= 3)"| SYS3 --> SYS4
    SYS4 --> T3 --> E1
    SYS3 --> SYS5 --> SYS6 --> SYS7 --> T3
    SYS6 -.->|"Sanitized Aggregate Payload (2s Timeout)"| GEM
```

**Figure 4.9: To-Be BPMN — Module 4: Sanitation Permits & Inspections**

```mermaid
flowchart LR
    subgraph EXT["External Pools"]
        APP["Business Owner / Mobile App"]
        CTO["LGU Central Treasury (CTO)"]
        BPLO["BPLO Portal"]
    end

    subgraph SAN["GSMS — Module 4: Sanitation Permits & Inspections"]
        subgraph L1["Lane 1: Permit Clerk"]
            S1(("Start: New App / 30-Day Renewal"))
            T1["File Permit Application (Incomplete Docs Allowed R15)"]
            T2["Issue Order of Payment (OP-YYYY-XXXXX)"]
            T3["Record Treasury O.R. / Complete Pending Docs"]
        end

        subgraph L4["Lane 4: Automated System"]
            SYS1["Generate SP-yymmdd-XXXX & POST /api/v1/treasury_bills.php"]
            SYS2["Receive CTO Webhook (POST /api/treasury-webhook.php) & Set paid=true"]
            SYS3["Issue Sanitary Order (48h) & Start 15-Day Timer (R16)"]
            SYS4["Auto-Generate QR PDF Permit & Update clearance_status"]
        end

        subgraph L3["Lane 3: Sanitation Director"]
            G1{"XOR: Docs Complete & Paid?"}
            T4["Assign Sanitary Inspector (INS-*)"]
            T5["Approve Permit Digitally (R20 Override if Waived)"]
            E_ISS(("End: Permit Issued"))
            E_REJ(("Error End: Permit Rejected"))
        end

        subgraph L2["Lane 2: Sanitary Inspector"]
            T6["Conduct Digital PD 856 Inspection Checklist"]
            G2{"XOR: Inspection Verdict?"}
        end
    end

    APP -.->|"Submits App / Docs"| S1
    S1 --> T1 --> SYS1 --> T2
    T2 -.->|"Order of Payment"| CTO
    CTO -.->|"payment.succeeded Webhook / O.R."| SYS2
    SYS2 --> T3 --> G1
    G1 -->|"No (Pending)"| T3
    G1 -->|"Yes"| T4 --> T6 --> G2
    G2 -->|"Compliant"| T5 --> SYS4 --> E_ISS
    G2 -->|"Partially Compliant"| SYS3 -.->|"Re-Inspection Loop (Max 2)"| T4
    G2 -->|"Non-Compliant"| E_REJ
    BPLO -.->|"GET /api/v1/clearance_status.php"| SYS4
    SYS4 -.->|"clearance_valid: true / false"| BPLO
```

**Figure 4.10: To-Be BPMN — Module 5: Wastewater & Septic Management**

```mermaid
flowchart LR
    subgraph EXT["External Pools"]
        OWN["Property Owner / Client"]
        TRS["LGU Central Treasury (CTO)"]
        CON["Maynilad 1626 / Manila Water 1627"]
    end

    subgraph WW["GSMS — Module 5: Wastewater & Septic Management"]
        subgraph L1["Lane 1: Dispatcher / Wastewater Staff"]
            S1(("Start: Register Tank / Request"))
            T1["Register Septic Tank ST-* (Details Only R18 / RA 9275)"]
            T2["File Service Request (SR-*)"]
            T3["Dispatch Accredited Provider / Technician"]
            T4["Issue Order of Payment & Record Treasury O.R."]
        end

        subgraph L3["Lane 3: Automated System"]
            SYS1["Evaluate SepticSiphoningPolicy FSM (36m / 60m Cycle)"]
            G1{"XOR: Siphoning Tier?"}
            P1{"AND: Parallel Cascade"}
            SYS2["Create maintenance_records (SRV-*)"]
            SYS3["Create wastewater_invoices (INV-*, +6% Tax)"]
            P2{"AND: Join Completion & Payment"}
            SYS4["Reset septic_tanks (last_maintenance=today, status=good)"]
            E1(("End: Tank Reset to OK & Settled"))
        end

        subgraph L2["Lane 2: Accredited Provider"]
            T5["Conduct Physical Septic Desludging"]
            T6["Complete PD 856 Ch. XVII 3-Item Checklist"]
        end
    end

    OWN -.->|"Registers Tank / Requests Desludging"| S1
    S1 --> T1 --> SYS1 --> G1
    G1 -->|"OK (>90d)"| E1
    G1 -->|"DUE_SOON (<=90d)"| CON
    G1 -->|"OVERDUE / SIPHON_NOW"| T2 --> P1
    P1 --> SYS2 --> T3 --> T5 --> T6 --> P2
    P1 --> SYS3 --> T4
    T4 -.->|"Order of Payment"| TRS
    TRS -.->|"Official Receipt (OR-*)"| T4
    T4 --> P2
    P2 --> SYS4 --> E1
```

**Figure 4.11: Integrated Whole-System BPMN Collaboration Diagram**

```mermaid
flowchart TB
    CIT["External Pool 1: Citizen Mobile App / Business Owner (Public QR Portal)"]

    subgraph GSMS["Internal Pool: GSMS — Caloocan Health & Sanitation MIS"]
        M1["Module 1: Health Center Services\n(Walk-in/Appt R1 -> Triage -> Consult -> EMR)"]
        M2["Module 2: Immunization & Nutrition\n(Parallel R8 EPI Vaccines + WHO Growth/BMI)"]
        M3["Module 3: Disease Surveillance\n(PIDSR 12-Wk moving-baseline mean + 2 SD (PIDSR) + MapLibre GIS)"]
        M4["Module 4: Sanitation Permits & Inspections\n(PD 856 Intake R15 -> CTO OR -> QR Permit)"]
        M5["Module 5: Wastewater & Septic Management\n(RA 9275 ST-* R18 -> Siphoning FSM -> SR-* Cascade)"]
        CORE["Cross-Cutting Core: AI Analytics / DSS, 4-Tier User-Type RBAC & Audit Logs"]
    end

    MCR["External Pool 2: Master Citizen Registry\n(GET /api/v1/citizens.php)"]
    CTO["External Pool 3: Central Treasury (CTO)\n(POST /api/v1/treasury_bills.php & Webhook)"]
    BPLO["External Pool 4: BPLO Portal\n(GET /api/v1/clearance_status.php)"]
    GEM["External Pool 5: Gemini AI API\n(+ Local OLS Fallback)"]

    CIT -.->|"Appointments, Permits, Septic Req"| M1
    CIT -.->|"Child Visits / Consent"| M2
    CIT -.->|"Permit Apps / QR Verify"| M4
    CIT -.->|"Desludging Requests"| M5

    M1 -->|"patient_id & immunization_referrals"| M2
    M2 -->|"Critical Malnutrition (POST api/triage-queue.php)"| M1
    M1 -->|"Reportable Diagnoses (ClinicalSurveillanceService)"| M3
    M3 -.->|"Active Outbreak Warning (clinical_bridge.php)"| M1
    M2 -->|"Overdue VPD Risk Alerts"| M3
    M4 <-->|"Shared Inspectors & 188-Barangay GIS"| M5

    M1 & M2 & M3 & M4 & M5 -->|"Supabase Realtime Stream"| CORE
    CORE -.->|"Advisory DSS Action Routing"| M1 & M3 & M4

    M1 -.->|"GET citizen_id"| MCR
    M2 -.->|"GET citizen_id"| MCR
    M4 -.->|"POST Order of Payment"| CTO
    M5 -.->|"POST Order of Payment"| CTO
    CTO -.->|"payment.succeeded Webhook / O.R."| M4
    CTO -.->|"Official Receipt (OR-*)"| M5
    BPLO -.->|"GET clearance_status"| M4
    M4 -.->|"clearance_valid JSON"| BPLO
    CORE -.->|"Sanitized Aggregates (2s Timeout)"| GEM
```

---

### 4.3.3 Analysis of Improvements

Table 4.5 compares the legacy manual processes against the digitalized To-Be workflows based on the system's documented architectural benchmarks (`docs/system/FINAL_PRODUCTION_SYSTEM_DOCUMENTATION.md`). Field-measured pilot timestamps are designated as pending live LGU pilot execution.

**Table 4.5: As-Is vs. To-Be Business Process Comparison**

| Process Metric | As-Is (Manual) | To-Be (Digitalized HSMIS) | Improvement / Change |
| :--- | :--- | :--- | :--- |
| **Disease Outbreak Detection Lag** | 7–14 days (weekly paper logs compiled in Excel) | Near real-time (12-week moving-baseline mean + 2 SD (PIDSR) engine + 15s command heartbeat) | Faster near-real-time detection (architectural estimate; pending live pilot measurement) |
| **Clinical-to-Surveillance Encoding Points** | 2–3 manual re-entries (clinic logbook → tally sheet → surveillance Excel) | 0 manual re-entries (`ClinicalSurveillanceService` automatic ICD-10/keyword bridge) | −100% duplicate encoding |
| **Child Growth & BMI Computation** | Manual lookup on paper WHO age-weight charts | Automated WHO z-score/percentile & adult BMI calculation (`NutritionController`) | Eliminates manual math errors |
| **Sanitary Permit Verification & BPLO Check** | Physical paper clearance carried by applicant between offices | Instant QR verification (`modules/sanitation/verify_permit.php`) & `GET /api/v1/clearance_status.php` | Automated digital gatekeeping |
| **Monthly Executive Report Preparation** | Manual spreadsheet consolidation (hours to days) | On-demand PDF/XLSX/CSV export & Gemini AI narrative summary (`bin/scheduler.php`) | Pending pilot timing |
| **Average Permit / Clinic Processing Time** | Multi-desk manual paper processing | Digitalized single-queue intake & automated routing | Pending pilot timing |

**Trade-offs and Operational Mitigations:**
1. **Digital Divide for Citizens:** Residents without smartphones or reliable internet cannot self-serve via the mobile app. *Mitigation:* Frontline Clerks retain full walk-in assisted intake across all five modules (Rule R1 merges walk-ins and mobile bookings into the same queue).
2. **AI Reliability & Hallucination Risk:** Generative AI outputs must never be treated as official clinical or policy determinations. *Mitigation:* Gemini AI is strictly advisory, enforces a 2-second timeout with local OLS Linear Regression fallback, and requires human review before official reporting.
3. **Transition Overhead:** Migrating staff from paper logbooks to strict assessment-first and OR-gated workflows introduces an initial learning curve, addressed by the phased rollout and ADKAR training plan in Section 4.8.

---

## 4.4 Application Architecture

### 4.4.1 Component Diagram

The web backend is structured internally as a **modular monolith (Layered Custom PHP 8.2+ MVC + Service-Oriented Architecture)** communicating with Supabase PostgreSQL via PostgREST, while integrating via **Tier 1 HTTP REST APIs and Webhooks** with external LGU microservices and the companion **React Native (Expo) Citizen Mobile Application** (`CitizenApp-HealthSanitation`). This architectural style cleanly separates presentation, HTTP routing (`Core/Router.php`, `Core/BaseController.php`), business logic (`app/services/`), domain policies (`app/Policies/`), and data persistence (`app/Models/`), making it straightforward for a five-member capstone team to test and maintain without heavy framework lock-in.

**Figure 4.12: Application Component Diagram**

```mermaid
flowchart LR
    WebClient["Web Client UI\n(Tailwind CSS, Vanilla JS,\nApexCharts, MapLibre GIS)"]
    MobileClient["Citizen Mobile App\n(Supabase Client / Edge Fn)"]

    subgraph Backend ["PHP 8.2+ Application Server (Core/Router + AuthorizationMiddleware)"]
        AuthSvc["SessionAuthService /\nPermissionService /\nRateLimiterService"]
        HealthCtrl["Health Center Controllers\n(Patient, Triage, Consultation,\nPrescription, Referral)"]
        ImmCtrl["Immunization & Nutrition\n(Child, Growth, Nutrition,\nInventory Controllers)"]
        SanCtrl["Sanitation & Wastewater\n(Permit, Inspection, Payment,\nSepticTank, ServiceRequest)"]
        SurvSvc["SurveillanceService &\nClinicalSurveillanceService &\nAlertService"]
        AiSvc["AiAnalyticsService /\nGeminiAiService"]
        RepSvc["ExportService /\nSchedulerService /\nBackupController"]
        NotifSvc["NotificationService /\nMailService"]
    end

    DB[("Supabase PostgreSQL\n(PostgREST + Vault + S3)")]
    ExtAPI["External APIs\n(Citizen Registry, CTO,\nBPLO, Gemini AI, SMTP)"]

    WebClient --> Backend
    MobileClient --> DB
    MobileClient --> HealthCtrl

    AuthSvc --> DB
    AuthSvc --> NotifSvc
    HealthCtrl --> DB
    HealthCtrl --> SurvSvc
    ImmCtrl --> DB
    SanCtrl --> DB
    SanCtrl --> ExtAPI
    SurvSvc --> DB
    SurvSvc --> AiSvc
    AiSvc --> ExtAPI
    RepSvc --> DB
    RepSvc --> NotifSvc
    NotifSvc --> ExtAPI
```

**Table 4.6: Core Application Components and Interfaces**

| Component | Provided Interface | Required Interface | Satisfied FRs |
| :--- | :--- | :--- | :--- |
| **Web Client UI** (`modules/`, `pages/`, `management/`) | Browser HTML/JS/CSS interface | REST endpoints (`/api/*`) | FR-01 to FR-11 |
| **Auth & RBAC Layer** (`SessionAuthService`, `PermissionService`, `AuthorizationMiddleware`) | `login.php`, `logout.php`, `/api/employees.php`, `/api/roles.php` | Supabase DB, `MailService` (OTP) | FR-01, FR-11 |
| **Health Center Module** (`PatientController`, `AppointmentController`, `TriageController`, `ConsultationController`, `DoctorScheduleService`) | `/api/patients.php`, `/api/appointments.php`, `/api/triage-queue.php`, `/api/consultations.php`, `/api/prescriptions.php` | Supabase DB, `ClinicalSurveillanceService`, `NotificationService` | FR-02, FR-12 |
| **Immunization & Nutrition** (`ChildController`, `GrowthController`, `NutritionController`, `InventoryController`) | `/api/immunization.php`, `/api/nutrition.php`, `/api/growth.php`, `/api/inventory.php` | Supabase DB, `TriageQueueController` | FR-04 |
| **Sanitation & Wastewater** (`PermitController`, `InspectionController`, `PaymentController`, `SepticTankController`, `ServiceRequestController`, `WastewaterInvoiceController`) | `/api/permits.php`, `/api/inspections.php`, `/api/v1/clearance_status.php`, `/api/treasury-webhook.php`, `/api/septic_tanks.php` | Supabase DB, CTO API (`/api/v1/treasury_bills.php`), `ExportService` (Dompdf QR) | FR-03, FR-05, FR-12 |
| **Surveillance Engine** (`SurveillanceService`, `ClinicalSurveillanceService`, `AlertService`) | `/modules/surveillence/api/cases.php`, `alerts.php`, `clinical_bridge.php` | Supabase DB, `NotificationService` | FR-06 |
| **AI & DSS Engine** (`AiAnalyticsService`, `GeminiAiService`) | `/api/analytics.php`, `/api/reports/ai-summary.php` | Gemini API (`gemini-3.6-flash`), Local OLS Engine | FR-07 |
| **Reporting, Backup & Scheduler** (`ExportService`, `SchedulerService`, `BackupController`) | `/api/export.php`, `/api/reports/schedule.php`, `bin/scheduler.php`, `/api/settings/backup.php` | Supabase DB, Dompdf, PhpSpreadsheet, `MailService` | FR-08, FR-11 |

---

### 4.4.2 Detailed UML for Key Services

The **Sanitation Permit & Treasury Service**, **Wastewater & Septic Pipeline**, and **Clinical-to-Surveillance & Immunization Pipeline** carry the core business rules for **O1, O2, O3, and O4** (statutory separation of duties, automated cross-module data sharing, and AI decision support). Figure 4.13 shows the domain class structure across all five operational modules aligned with the physical database tables in Section 4.5.

**Figure 4.13: Domain Class Diagram (Key Entities Across All Five Modules)**

```mermaid
classDiagram
    class Patient {
        +int id
        +string patient_id
        +string first_name
        +string last_name
        +date birth_date
        +string barangay
        +jsonb medical_history
    }
    class Consultation {
        +int id
        +int patient_id
        +int doctor_id
        +string diagnosis
        +string status
        +timestamptz created_at
    }
    class Child {
        +int id
        +string child_id
        +string first_name
        +string last_name
        +date birth_date
        +string barangay
        +string nutrition_status
        +int vaccine_compliance
    }
    class Immunization {
        +int id
        +int child_id
        +string vaccine
        +int dose
        +date date_administered
        +date next_due_date
        +string batch_number
    }
    class SurveillanceCase {
        +int id
        +string case_code
        +string disease
        +string barangay
        +string severity
        +date onset_date
    }
    class Permit {
        +int id
        +string permit_id
        +string business_name
        +numeric fee
        +bool paid
        +string status
        +date expiry_date
    }
    class Inspection {
        +int id
        +int permit_id
        +int inspector_id
        +string overall_status
        +date inspection_date
    }
    class Payment {
        +int id
        +int permit_id
        +string official_receipt_no
        +numeric amount
        +string status
    }
    class SepticTank {
        +int id
        +string tank_id
        +string owner_name
        +string barangay
        +string type
        +string capacity
        +date last_maintenance
        +string status
    }
    class ServiceRequest {
        +int id
        +string request_id
        +string tank_id
        +string service_type
        +string status
        +string priority
        +date preferred_date
    }
    class Employee {
        +int id
        +string role
        +string department
        +string status
    }

    Patient "1" --> "0..*" Consultation : undergoes
    Patient "0..1" --> "0..1" Child : synced under-5
    Child "1" --> "0..*" Immunization : receives
    Consultation "1" --> "0..1" SurveillanceCase : triggers bridge
    Employee "1" --> "0..*" Consultation : conducts
    Permit "1" --> "0..*" Inspection : evaluated by
    Permit "1" --> "0..1" Payment : settled by
    Employee "1" --> "0..*" Inspection : performs
    SepticTank "1" --> "0..*" ServiceRequest : generates
```

**Figure 4.14: Sequence Diagram — Sanitary Permit Approval with CTO Webhook & BPLO Clearance**

```mermaid
sequenceDiagram
    actor Clerk as Permit Clerk
    participant UI as Web Client
    participant PC as PermitController
    participant CTO as Central Treasury (CTO)
    participant DB as Supabase PostgreSQL
    participant BPLO as BPLO Service

    Clerk->>UI: Submit Permit Application
    UI->>PC: POST /api/permits.php
    PC->>DB: INSERT permit (status='pending', paid=false)
    PC->>CTO: POST /api/v1/treasury_bills.php (Order of Payment)
    CTO-->>PC: 201 Created (bill_ref)
    PC-->>UI: 201 Created (OP-YYYY-XXXXX)

    Note over CTO: Business Owner pays fee at CTO
    CTO->>PC: POST /api/treasury-webhook.php (payment.succeeded, OR No.)
    PC->>DB: UPDATE permits SET paid=true and INSERT payments

    Note over DB: Inspector submits compliant PD 856 checklist & Director approves
    PC->>DB: UPDATE permits SET status='approved' and INSERT permit_documents (QR)
    BPLO->>PC: GET /api/v1/clearance_status.php?business_id=BIZ-001
    PC->>DB: SELECT status, expiry_date FROM permits
    PC-->>BPLO: 200 OK {clearance_valid: true, expiry_date}
```

**Figure 4.15: State Diagram — Sanitary Permit Lifecycle**

```mermaid
stateDiagram-v2
    [*] --> Pending : Application Submitted (OP Generated)
    Pending --> Paid : CTO Webhook / OR Verified
    Paid --> UnderInspection : Inspector Assigned
    UnderInspection --> Compliant : PD 856 Passed
    UnderInspection --> ComplianceOrder : Partially Compliant (15-Day Timer, Max 2)
    ComplianceOrder --> UnderInspection : Re-Inspection Scheduled
    UnderInspection --> Rejected : Non-Compliant / Max Orders Exceeded
    Compliant --> Approved : Director Signs & QR PDF Generated
    Approved --> ExpiringSoon : <= 30 Days to Expiry
    ExpiringSoon --> Renewed : Renewal Processed
    Approved --> Revoked : Major Violation / Override
    Rejected --> [*]
    Revoked --> [*]
```

---

## 4.5 Data Architecture and Design

### 4.5.1 Logical Data Model

The centralized PostgreSQL database hosted on Supabase consolidates **38+ canonical tables** across the Clinical Pipeline, Environmental Pipeline, Surveillance/AI Analytics, and Platform Governance domains (Figure 4.16).

**Figure 4.16: Logical Entity-Relationship Diagram (Core Tables)**

```mermaid
erDiagram
    PATIENTS ||--o{ APPOINTMENTS : schedules
    PATIENTS ||--o{ TRIAGE_QUEUE : enters
    PATIENTS ||--o{ CONSULTATIONS : receives
    PATIENTS ||--o{ IMMUNIZATION_REFERRALS : referred_for
    PATIENTS ||--o{ PATIENT_CONSENTS : grants
    CHILDREN ||--o{ IMMUNIZATIONS : receives
    CHILDREN ||--o{ NUTRITION_ASSESSMENTS : evaluated_in
    VACCINE_INVENTORY ||--o{ IMMUNIZATIONS : supplies
    CONSULTATIONS ||--o{ PRESCRIPTIONS : produces
    CONSULTATIONS ||--o{ REFERRALS : generates
    SURVEILLANCE_CASES }o--|| BARANGAYS : located_in
    SURVEILLANCE_ALERTS }o--|| BARANGAYS : targets
    PERMITS ||--o{ INSPECTIONS : undergoes
    PERMITS ||--o{ PERMIT_DOCUMENTS : issues
    PERMITS ||--o| PAYMENTS : settled_by
    SEPTIC_TANKS ||--o{ SERVICE_REQUESTS : generates
    SERVICE_REQUESTS ||--o| MAINTENANCE_RECORDS : fulfilled_by
    SERVICE_REQUESTS ||--o| WASTEWATER_INVOICES : billed_by
    EMPLOYEES ||--o{ ACTIVITY_LOGS : generates
    ROLES ||--o{ ROLE_PERMISSIONS : defines
```

**Core Business Rules:**
1. Every consultation requires an existing patient record and a completed vital-signs assessment (assessment-first guard, HTTP 422).
2. A sanitary permit may have multiple inspections (including up to two 15-day re-inspection cycles under Rule R16) but requires a verified Treasury Official Receipt before final permit release (Rule R14).
3. A wastewater service request (`SR-*`) atomically links to one septic tank (`ST-*`), one maintenance record (`SRV-*`), and one invoice (`INV-*`).
4. Every privileged mutation, policy override, and report export is logged to `public.activity_logs` tied to the authenticated `employee_id`.
5. Row-Level Security (RLS) is enabled across all `public` tables, and 20 sensitive PII/PHI columns across 8 tables are encrypted at rest using PostgreSQL `pgcrypto` AES-256 via Supabase Vault.

---

### 4.5.2 Physical Data Model (PostgreSQL / Supabase)

The physical schema uses `snake_case`, plural table names, `SERIAL` / `INTEGER` primary keys alongside human-readable business codes (e.g., `ST-yymmdd-XXXX`, `CS-YYYY-NNN`, `INV-*`), `TIMESTAMPTZ` timestamps, and `CHECK` constraints. Schema evolution is versioned across **32 SQL migration scripts** in `database/migrations/`.

**Representative DDL Excerpt 1 — Cross-Module Clinical-to-Immunization Bridge (`2026_10_10_integrate_healthservices_immunization.sql`):**

```sql
CREATE TABLE IF NOT EXISTS public.immunization_referrals (
    id                  SERIAL PRIMARY KEY,
    patient_id          INTEGER NULL REFERENCES public.patients(id) ON DELETE CASCADE,
    child_id            INTEGER NULL REFERENCES public.children(id) ON DELETE CASCADE,
    patient_name        VARCHAR(255) NOT NULL,
    patient_type        VARCHAR(20) NOT NULL DEFAULT 'child',
    referred_by         VARCHAR(150) NOT NULL,
    consultation_id     INTEGER NULL REFERENCES public.consultations(id) ON DELETE SET NULL,
    vaccine_requested   VARCHAR(150) NOT NULL,
    urgency             VARCHAR(20) NOT NULL DEFAULT 'routine',
    notes               TEXT NULL,
    status              VARCHAR(30) NOT NULL DEFAULT 'pending',
    created_at          TIMESTAMPTZ DEFAULT NOW(),
    updated_at          TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_immunization_referrals_status  ON public.immunization_referrals(status);
CREATE INDEX IF NOT EXISTS idx_immunization_referrals_patient ON public.immunization_referrals(patient_id);
```

**Representative DDL Excerpt 2 — Wastewater Invoicing (`SupabaseSchema.sql`) & Composite Performance Indexes (`2026_10_03_performance_composite_indexes.sql`):**

```sql
CREATE TABLE public.wastewater_invoices (
    id                  INTEGER NOT NULL DEFAULT nextval('wastewater_invoices_id_seq'::regclass),
    invoice_id          VARCHAR NOT NULL UNIQUE,
    client_name         VARCHAR NOT NULL,
    tank_id             VARCHAR REFERENCES public.septic_tanks(tank_id),
    service_request_id  VARCHAR REFERENCES public.service_requests(request_id),
    provider_id         VARCHAR REFERENCES public.service_providers(provider_id),
    service_type        VARCHAR NOT NULL,
    amount              NUMERIC NOT NULL DEFAULT 0.00,
    tax                 NUMERIC DEFAULT 0.00,
    total_amount        NUMERIC NOT NULL DEFAULT 0.00,
    status              TEXT NOT NULL DEFAULT 'pending'
                        CHECK (status IN ('pending','paid','overdue','cancelled','refunded')),
    payment_reference   VARCHAR,
    invoice_date        DATE NOT NULL DEFAULT CURRENT_DATE,
    paid_at             TIMESTAMPTZ,
    items               JSONB,
    created_at          TIMESTAMPTZ DEFAULT NOW(),
    CONSTRAINT wastewater_invoices_pkey PRIMARY KEY (id)
);

-- Representative Composite B-Tree Indexes supporting NFR-01 (<500ms p95)
CREATE INDEX idx_triage_queue_status_created        ON public.triage_queue (status, created_at ASC);
CREATE INDEX idx_permits_status_created             ON public.permits (status, created_at);
CREATE INDEX idx_surveillance_cases_status_disease  ON public.surveillance_cases (status, disease);
CREATE INDEX idx_service_requests_status_created    ON public.service_requests (status, created_at DESC);
```

**Indexing Rationale:** Operational queues (`triage_queue`, `permits`, `service_requests`, `appointments`) and epidemiological dashboards (`surveillance_cases`, `surveillance_alerts`) filter predominantly by `status` and sort chronologically by `created_at`. Adding composite B-Tree indexes (`2026_08_10_create_report_indexes.sql`, `2026_10_03_performance_composite_indexes.sql`) and `citizen_user_id` indexes (`2026_12_08_citizen_health_integration.sql`) prevents full table scans and directly supports **NFR-01**. The full DDL is provided in **Appendix A.1**.

---

### 4.5.3 Data Dictionary

Table 4.7 presents a representative excerpt of the physical data dictionary covering `public.permits` and `public.surveillance_cases` (full 38-table dictionary in `docs/data-dictionary.md` and **Appendix A.1**).

**Table 4.7: Data Dictionary Excerpt (`public.permits` and `public.surveillance_cases`)**

| Table | Field | Data Type | Constraints | Description | Sample Value |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `permits` | `id` | `INTEGER` | `PK, AUTO_INCREMENT` | Internal primary identifier | `42` |
| `permits` | `permit_id` | `VARCHAR` | `UNIQUE, NOT NULL` | Human-readable sanitary permit code | `SAN-2026-0042` |
| `permits` | `business_name` | `VARCHAR` | `NOT NULL` | Registered establishment name | `Caloocan Fresh Mart` |
| `permits` | `fee` | `NUMERIC` | `NOT NULL, DEFAULT 0` | Assessed municipal permit fee (PHP) | `500.00` |
| `permits` | `paid` | `BOOLEAN` | `NOT NULL, DEFAULT false` | Treasury OR settlement flag | `true` |
| `permits` | `status` | `VARCHAR` | `NOT NULL` | Permit workflow state (`pending`, `approved`, `rejected`) | `approved` |
| `permits` | `expiry_date` | `DATE` | `NULL` | Annual permit expiration date | `2027-10-15` |
| `surveillance_cases` | `case_code` | `VARCHAR` | `UNIQUE, NOT NULL` | PIDSR epidemiological case code | `CS-2026-108` |
| `surveillance_cases` | `disease` | `VARCHAR` | `NOT NULL` | Monitored notifiable disease category | `Dengue` |
| `surveillance_cases` | `barangay` | `VARCHAR` | `NOT NULL` | Caloocan barangay (188-barangay registry) | `Barangay 176-A` |
| `surveillance_cases` | `severity` | `VARCHAR` | `NOT NULL` | Clinical severity (`mild`, `moderate`, `severe`) | `moderate` |
| `surveillance_cases` | `onset_date` | `DATE` | `NOT NULL` | Symptom onset date for 12-week PIDSR moving-baseline window | `2026-09-12` |

---

### 4.5.4 Data Flow Diagrams

**Figure 4.17: Level 0 Data Flow Diagram (DFD)**

```mermaid
flowchart LR
    Citizen["Citizens /\nBusiness Owners"]
    Staff["Health & Sanitation\nPersonnel"]
    ExtLGU["CTO / BPLO /\nCitizen Registry"]
    Gemini["Gemini AI API"]

    P1(("1.0\nManage Auth\n& RBAC"))
    P2(("2.0\nDeliver Health\n& Immunization"))
    P3(("3.0\nProcess Permits\n& Wastewater"))
    P4(("4.0\nMonitor Disease\nSurveillance"))
    P5(("5.0\nGenerate AI DSS\n& Reports"))

    D1[("D1 Employees &\nAudit Logs")]
    D2[("D2 Patients, EMR\n& Immunizations")]
    D3[("D3 Permits, Inspections\n& Wastewater")]
    D4[("D4 Surveillance Cases\n& Alerts")]

    Staff --> P1 --> D1
    Citizen --> P2
    Staff --> P2
    P2 <--> D2
    P2 -->|"Clinical Bridge"| P4

    Citizen --> P3
    Staff --> P3
    P3 <--> D3
    P3 <--> ExtLGU

    Staff --> P4
    P4 <--> D4

    D2 --> P5
    D3 --> P5
    D4 --> P5
    P5 <--> Gemini
    P5 -->|"Dashboards & Exports"| Staff
```

**Level 1 Decomposition — Process 4.0 (Monitor Disease Surveillance):**
- **4.1 Ingest & Deduplicate Case:** Accepts manual/CSV reports from Surveillance Officers and automated clinical diagnoses from Process 2.0 (`ClinicalSurveillanceService`), applies 14-day deduplication and `pgcrypto` PII encryption, and writes to **D4 Surveillance Cases**.
- **4.2 Compute Outbreak Baseline & Clusters:** Reads **D4 Surveillance Cases** over a rolling 12-week window, computes $\max(3, \text{round}(\mu + 2\sigma))$ across 11 diseases and 16 Caloocan zones, checks 14-day spatial clusters ($\ge 3$ cases), and writes `ALT-*` / `WCH-*` records to **D4 Surveillance Alerts**.
- **4.3 Render GIS Map & Dispatch Alerts:** Reads **D4** to render 3D WebGL choropleths/heatmaps, sends reverse outbreak advisories to Health Center clinicians, and feeds sanitized aggregates to Process 5.0 (AI DSS).

**Balancing Check:** All external inputs entering Process 4.0 at Level 0 (Surveillance Officer case logs and the Process 2.0 Clinical Bridge) and all outputs leaving Process 4.0 (outbreak alerts/GIS maps to Personnel and aggregate surveillance data to Process 5.0) match the boundary flows of Sub-processes 4.1 through 4.3 at Level 1.

---

## 4.6 Technology Architecture & Infrastructure

### 4.6.1 Technology Stack Justification

Consistent with Chapter 3.1.4 and 3.3.1, the system was implemented using **HTML5 / Tailwind CSS / Vanilla JavaScript**, **PHP 8.2+ (Custom MVC)**, **Supabase PostgreSQL (PostgREST)**, **Google Gemini API (`gemini-3.6-flash`)**, **Dokploy (Nixpacks)**, and **Git/GitHub**. Table 4.8 justifies these choices using a weighted decision matrix (*Team Skills 30%, Cost 25%, Scalability 20%, Ecosystem/Community 15%, Licensing/Open-Source 10%*).

**Table 4.8: Weighted Technology Stack Selection Matrix (Scale: 1–5)**

| Layer | Evaluated Options | Skills (30%) | Cost (25%) | Scalability (20%) | Community (15%) | Licensing (10%) | Weighted Score | Selected & Rationale |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :--- |
| **Backend** | **PHP 8.2+ (Custom MVC)** | 5 | 5 | 4 | 5 | 5 | **4.80** | **Selected:** High team proficiency, fast XAMPP local setup, lightweight Nixpacks container footprint, Composer libraries (Dompdf, PhpSpreadsheet, PHPMailer). |
| | Node.js + Express | 3 | 5 | 5 | 5 | 5 | 4.40 | Alternative: Async strengths, but lower team familiarity for server-side templating. |
| | Python + Django | 3 | 5 | 4 | 5 | 5 | 4.20 | Alternative: Strong ORM, but heavier deployment overhead for the team. |
| **Database** | **Supabase (PostgreSQL)** | 4 | 5 | 5 | 5 | 5 | **4.70** | **Selected:** Full ACID relational integrity, native RLS, `pgcrypto` Vault encryption, PostgREST API, and Realtime WebSockets for the Citizen Mobile App. |
| | MySQL (Self-hosted) | 5 | 4 | 3 | 5 | 5 | 4.35 | Alternative: Familiar, but lacks built-in RLS, Realtime, and managed Vault encryption. |
| | MongoDB | 2 | 4 | 5 | 4 | 4 | 3.60 | Alternative: Unsuited for strict relational clinical and financial audit integrity. |
| **Web Frontend** | **Tailwind CSS + Vanilla JS** | 5 | 5 | 4 | 5 | 5 | **4.80** | **Selected:** Zero-runtime framework overhead, rapid responsive UI with ApexCharts & Leaflet/MapLibre GIS, seamless PHP templating. |
| | React / Vue SPA | 3 | 5 | 5 | 5 | 5 | 4.40 | Alternative: Adds build/state complexity unnecessary for server-rendered LGU MIS. |
| **Mobile App** | **React Native + Expo (TypeScript)** | 4 | 5 | 5 | 5 | 5 | **4.70** | **Selected:** Cross-platform Android/iOS companion app (`CitizenApp-HealthSanitation`) with Expo Router, `expo-location`, `react-native-maps`, QR rendering, and Supabase Edge Function integration. |
| **AI Engine** | **Google Gemini API** | 4 | 5 | 5 | 4 | 4 | **4.45** | **Selected:** Fast `gemini-3.6-flash` inference (GA), JSON-structured output, paired with `gemini-3.5-flash-lite` and deterministic local OLS fallback. |
| | OpenAI GPT-4o | 4 | 3 | 5 | 5 | 3 | 4.00 | Alternative: Higher per-token cost for LGU budget constraints. |

---

### 4.6.2 Deployment Architecture

Consistent with Chapter 3.3.2, the team adopted a structured, manually verified **Git → GitHub → Automated/Manual Testing → Dokploy (Nixpacks)** deployment workflow rather than a complex third-party CI/CD pipeline, ensuring every release passes PHP syntax linting and the 25-suite automated PHP test runner before container build.

**Figure 4.18: System Deployment Architecture**

```mermaid
flowchart LR
    subgraph Dev ["Development Environment"]
        VSCode["Developer Workstation\n(VS Code + Local XAMPP / PHP 8.2)"]
        Tests["Local Verification\n(tests/run_all.php & PHPStan)"]
    end

    GitHub["GitHub Repository\n(Version Control & Review)"]

    subgraph Prod ["Production Environment (Dokploy / Hostinger VPS)"]
        Proxy["Reverse Proxy / HTTPS\n(TLS 1.3, Port 443)"]
        App["Nixpacks PHP Container\n(php83 + Composer + Node 22,\nPort 8080)"]
        Cron["CLI Scheduler\n(bin/scheduler.php)"]
    end

    subgraph Cloud ["Managed Cloud Services (Supabase & AI)"]
        SupaDB[("Supabase PostgreSQL\n(PostgREST HTTPS / TCP 5432,\nRLS + Vault pgcrypto)")]
        SupaS3["Supabase S3 Storage\n(Attachments & Backups)"]
        GeminiAPI["Google Gemini API\n(HTTPS TLS 1.3)"]
    end

    VSCode --> Tests --> GitHub -->|"Git Push Deploy"| Proxy
    Proxy --> App
    Cron --> App
    App -->|"HTTPS / Persistent cURL"| SupaDB
    App -->|"HTTPS S3"| SupaS3
    App -->|"HTTPS REST"| GeminiAPI
```

---

### 4.6.3 Network and Security Design

Security controls are aligned with the **OWASP Top 10** and **RA 10173 (Data Privacy Act of 2012)** (Table 4.9).

**Table 4.9: OWASP Top 10 & RA 10173 Security Control Mapping**

| Threat Category | Implemented Control in Caloocan HSMIS | Linked Requirement |
| :--- | :--- | :--- |
| **Broken Access Control** | Server-side `AuthorizationMiddleware`, 4-tier user-type RBAC (`System Admin`, `Admin`, `Other Staff`, `Staff` via `PermissionService`), department-level isolation, and PostgreSQL Row-Level Security (RLS) across all `public` tables. | FR-01, NFR-06 |
| **Cryptographic Failures** | HTTPS/TLS 1.3 in transit; bcrypt (cost factor 12) password hashing; HMAC-SHA256 trusted-device tokens; PostgreSQL `pgcrypto` RFC 4880 **AES-256 column-level encryption** on 20 PII/PHI columns across 8 tables keyed via Supabase Vault. | NFR-02, NFR-06 |
| **Injection (SQLi, CSV, AI Prompt)** | Parameterized PostgREST queries (0 raw SQL concatenations); `finfo_file()` MIME byte inspection & 10 MB upload cap; CSV formula-prefix neutralization (`=`, `+`, `-`, `@`); AI prompt sanitization & `<untrusted_data>` XML boundary encapsulation. | NFR-02 |
| **Authentication Failures** | 6-digit email OTP (3-minute TTL, 5-attempt invalidation) for privileged roles; 5-attempt login lockout; `HttpOnly` and `SameSite=Lax` session cookies. | FR-01, NFR-02 |
| **Security Logging & Monitoring** | Immutable `public.activity_logs` recording actor, role, device, action, and timestamp for logins, CRUD mutations, overrides, and exports. | FR-11, NFR-02 |

**Figure 4.19: Network Security Topology**

```mermaid
flowchart LR
    Internet["Public Internet\n(Citizens & LGU Staff)"] --> FW["Firewall & TLS 1.3\nTermination (Dokploy Proxy)"]
    FW --> AppSrv["Application Container\n(AuthorizationMiddleware +\nRateLimiterService)"]
    AppSrv -->|"Service Key / Vault\n(HTTPS)"| SupaNet["Supabase Managed Network\n(PostgreSQL + RLS + pgcrypto)"]
    AppSrv -->|"Sanitized HTTPS"| AI["Gemini AI API"]
```

---

### 4.6.4 Cloud Infrastructure

The production stack is hosted on a **Dokploy-managed VPS (Hostinger)** paired with **Supabase Cloud** (Singapore region `ap-southeast-1` for low round-trip latency from Metro Manila/Caloocan) and the **Google Gemini API**. Table 4.10 provides an estimated monthly operational cost in Philippine Pesos (PHP, converted at ₱56.00 per USD 1.00) for LGU budgeting.

**Table 4.10: Estimated Monthly Cloud Infrastructure Cost**

| Component | Specification | Estimated Monthly Cost (PHP) |
| :--- | :--- | :---: |
| **Application VPS (Dokploy / Hostinger)** | 2 vCPU, 4–8 GB RAM, SSD, Nixpacks PHP container | ₱840 – ₱1,344 |
| **Managed Database & Auth (Supabase Pro)** | Managed PostgreSQL, PostgREST, Realtime, Vault, S3 Storage (8 GB DB / 100 GB storage) | ₱1,400 |
| **Gemini AI API (`gemini-3.6-flash`)** | Pay-as-you-go / cached (30-min TTL, max 60 calls/30 min) | ₱0 – ₱280 |
| **Domain, TLS & Off-site Backup Storage** | Automated Let's Encrypt TLS (free) + scheduled SQL dumps | ₱112 |
| **Estimated Total** | | **₱2,352 – ₱3,136 / month** |

**Scaling & Disaster Recovery:** Horizontal scaling of the stateless PHP container is supported via Dokploy replicas, while PostgreSQL connection efficiency is maximized via persistent cURL handles (`CURLOPT_TCP_KEEPALIVE`), `curl_multi` parallel queries, and multi-tier caching. Disaster recovery relies on automated unattended chunked SQL dumps (`bin/scheduler.php --job=database_backup`) with an observed **RTO of 90.02 seconds** and **RPO < 24 hours** (verified in Section 4.9.3).

---

## 4.7 Development Journey

Development followed the **Adapted Agile Scrum Framework** (Chapter 3.1) with a five-member team and the Research Adviser serving as Product Owner. The Product Backlog grew from **54 initial Product Backlog Items (PBI-01 to PBI-54)** across 12 Epics to **63 total PBIs** (incorporating post-defense QA, UAT, and documentation items). Sprint execution timelines were compiled from repository commit logs, with progress measured by Product Backlog Items (PBIs) delivered per sprint.

### 4.7.1 Sprint Summaries

**Table 4.11: Sprint Execution Summary (July – December 2026)**

| Sprint & Dates | Focus Area | Linked PBIs / FRs | Key Deliverables | Retrospective Notes |
| :--- | :--- | :--- | :--- | :--- |
| **Pre-Sprints A–C** (Jul 11 – Jul 31, 2026) | Foundation, Health Center Core, Permits & RBAC | PBI-01–03, 06, 09–10, 12–13, 16, 19, 21, 34–38, 47 (FR-01 to FR-03, FR-06) | Repo setup, Supabase schema, Tailwind UI prototype, Login/RBAC, Patient/Consultation/EMR core, initial Sanitation Permits & Surveillance | Rapid initial prototype allowed early Adviser review; unified `Router`/`Request` core standardized API handling. |
| **Sprint 1** (Aug 1 – Aug 13, 2026) | AI Analytics, Triage & OTP | PBI-01, 11, 39–41 (FR-01, FR-02, FR-07) | Gemini AI analytics integration, assessment-based triage workflow, PHPMailer 6-digit OTP & session management | Clean URL `.htaccess` rewrite rules and OTP session edge cases required extra debugging. |
| **Sprint 2** (Aug 14 – Aug 29, 2026) | Wastewater, QR Permits & Surveillance | PBI-15, 17–18, 22, 29–33, 46 (FR-03, FR-05, FR-06) | Wastewater & septic module, QR-verified permits & `modules/sanitation/verify_permit.php`, auto-scheduled inspections, enriched referrals, geolocation | Removed developer login bypass early to harden authentication. |
| **Sprint 3** (Aug 30 – Sep 9, 2026) | Security, QA, Load & Backups | PBI-05, 08, 42–43, 49–50 (FR-08, FR-11, NFR-01–04) | RLS on all tables, `pgcrypto` AES-256 encryption, `QA-RESULTS.md` audit, 100-VU load test, scheduled reports, chunked backups/restore, WCAG 2.1 AA | Formal QA audit logged 16 defects; 8 defects across Critical, High, and Medium severities (export, backup, and AI injection) were immediately fixed. |
| **Sprint 4** (Sep 10 – Sep 28, 2026) | Privacy, Caching & AI Resilience | PBI-05, 44–45, 48, 51 (FR-07, FR-09, NFR-01, NFR-06) | Privacy table RLS, PWA offline caching, DB query caching, deterministic OLS AI fallback, Supabase Realtime updates, triage race-condition fix | Adding deterministic local OLS fallback eliminated external AI downtime risk. |
| **Sprint 5** (Sep 29 – Oct 10, 2026) | Workflow Alignment & Pre-Oral Defense | PBI-01, 04, 18, 23–28, 52–54 (FR-02 to FR-05, FR-12) | Cross-module workflow alignment, mandatory admin OTP, immunization bulk export & vaccine-to-inventory binding, service providers, municipal fee structure | Pre-Oral Defense (Oct 10, 2026) achieved a grade of PASSED with panel revision recommendations (`PANEL_REVISIONS.md`). |
| **Sprint 6 — Post-Defense Revisions** (Oct 16 – Dec 9, 2026) | Panel Revisions & QA Closure | PBI-55–59 + Panel Revisions #1–#10 (FR-02 to FR-06, NFR-07) | Primary care assessment rewrite, `DoctorScheduleService`, CTO payment decoupling, 188-barangay Caloocan GIS, PIDSR moving-baseline mean + 2 SD (PIDSR), `HealthPolicy` wiring, 25 automated PHP test suites (566 assertions) + 4 mobile TypeScript test suites, removal of mock fallbacks | Automated TDD regression suites caught Tier 3/4 crashes, GIS off-by-one bugs, and auth redirect loops before final defense. |
| **Sprints 7–8** *(In Progress / Planned)* | Respondent UAT & Final Manuscript | PBI-60–63 (O7) | CHO policy interview validation, N=40 ISO/IEC 25010 UAT sessions, Chapters 4 & 5 finalization | Scheduled prior to final defense sign-off. |

**Figure 4.20: Cumulative PBI Delivery Progress Across Sprints**

```mermaid
xychart-beta
    title "Cumulative Product Backlog Items Delivered (Out of 63 PBIs)"
    x-axis ["Pre-Sprints", "Sprint 1", "Sprint 2", "Sprint 3", "Sprint 4", "Sprint 5", "Post-Defense"]
    y-axis "Cumulative PBIs Completed" 0 --> 65
    bar [18, 23, 33, 39, 44, 54, 59]
    line [18, 23, 33, 39, 44, 54, 59]
```

---

### 4.7.2 Key Technical Challenges and Solutions

1. **Challenge 1 — Direct In-System Cash Collection Violated LGU Separation of Duties (`PANEL_REVISIONS.md` #5):**
   - *Problem:* Early prototypes included GCash/Maya/card payment UI inside the Health & Sanitation module.
   - *Cause:* Initial design modeled private e-commerce rather than RA 7160 Sec. 170, which restricts cash/tax collection strictly to the City Treasurer's Office (CTO).
   - *Solution:* Removed direct payment gateway forms and replaced them with **Order of Payment** (`OP-YYYY-XXXXX`) generation (`POST /api/v1/treasury_bills.php`) and asynchronous CTO webhook verification (`POST /api/treasury-webhook.php`) plus manual OR gating (`HealthPolicy::requireOfficialReceiptBeforeRelease()`).
   - *Result:* Enforced 100% separation of duties; verified via automated policy tests (`tests/sanitation_and_wastewater_module_test.php`, 47 assertions passing).
   - *Lesson:* Validate statutory LGU governance rules before designing financial workflows.

2. **Challenge 2 — Arbitrary Outbreak Thresholds & Substring Classification False Positives:**
   - *Problem:* Static outbreak thresholds flagged false alarms in high-population barangays, and naive substring matching caused clinical notes containing `"dosage"` to match `"AGE"` (Acute Gastroenteritis).
   - *Cause:* Lack of statistical baselines and non-bounded keyword matching.
   - *Solution:* Implemented the **DOH PIDSR 12-week moving baseline** ($\max(3, \text{round}(\mu + 2\sigma))$) in `AlertService.php`, 14-day same-barangay spatial clustering ($\ge 3$ cases), and strict `\b...\b` regex word-boundary matching excluding non-communicable diseases.
   - *Result:* Eliminated substring false positives and aligned alerts with epidemiological standards (`tests/surveillance_module_test.php` & `surveillance_mapping_clustering_test.php`, 56 assertions passing).
   - *Lesson:* Public health analytics require domain-standard statistical thresholds and strict token boundaries.

3. **Challenge 3 — AI Prompt Injection & External API Unavailability (`BUG-009`):**
   - *Problem:* User-supplied remarks or disease notes could manipulate Gemini prompts, and external API timeouts stalled dashboard rendering.
   - *Cause:* Raw string interpolation into prompts and synchronous external HTTP calls without fallback.
   - *Solution:* Built `GeminiAiService::sanitizeString()` with `<untrusted_data>` XML boundary isolation, enforced a 2-second timeout, added 30-minute response caching, and implemented a deterministic local OLS Linear Regression mathematical fallback.
   - *Result:* Achieved **5/5 PASS** on adversarial prompt-injection vectors (`AI_SECURITY_REPORT.md`) and 0 dashboard hangs during API failures.
   - *Lesson:* Treat all database text as untrusted input to LLMs and always design offline deterministic fallbacks.

4. **Challenge 4 — Backup Truncation at 5,000 Rows & Restore Integrity (`BUG-015`, `BUG-016`):**
   - *Problem:* PostgREST default pagination capped early SQL backup exports at 5,000 rows, risking silent data loss on larger tables.
   - *Cause:* Single-request `SELECT` queries without range pagination.
   - *Solution:* Refactored `BackupController::generateSqlDatabaseDump()` to stream all 38 canonical tables in 2,000-row paginated chunks via `bin/scheduler.php` and implemented upsert-safe restore (`resolution=merge-duplicates`).
   - *Result:* Verified **100% record parity (0.00% data loss)** across 8 audited core tables with an observed **RTO of 90.02 seconds** (`RECOVERY_REPORT.md`).
   - *Lesson:* Backup scripts must be validated with full end-to-end restore drills, not just file creation checks.

5. **Challenge 5 — December 2026 Auth Redirect Loops, Tier 3/4 Crashes & Static Fallbacks:**
   - *Problem:* Late-stage integration audits revealed redirect loops on unauthenticated API calls in `AuthorizationMiddleware.php`, a GIS time-slider off-by-one bug, `api/referrals.php/undefined` JS calls, and residual mock fallback arrays.
   - *Cause:* Mixed HTML/JSON auth redirects and edge cases in role-filtered dashboards.
   - *Solution:* Standardized JSON `401` responses for API routes, fixed GIS date indexing and referral ID guards, purged static/mock fallbacks, and expanded `tests/run_all.php` from 9 suites (378 assertions) to **18 suites (505 assertions)**.
   - *Result:* All **25/25 automated PHP suites (566 assertions)** pass with **0 PHP syntax errors** and **0 HTTP 5xx errors** across 112 smoke-tested routes.
   - *Lesson:* Automated regression suites are essential when refactoring multi-role systems late in the lifecycle.

---

## 4.8 Implementation Strategy

### 4.8.1 Deployment Plan

- **Rollout Approach:** **Pilot-then-Phased Rollout.** Phase 1 pilots the system for 2–4 weeks in one selected South Caloocan Health Center and the Sanitation Permit intake desk while keeping paper logbooks as a parallel fallback. Phase 2 expands to Immunization/Nutrition, Wastewater, and Disease Surveillance divisions, followed by city-wide rollout across Caloocan health units.
- **Go-Live Criteria:** (1) 0 open Critical or High security/functional defects (closing open items in 4.9.4); (2) Completed CHO policy validation sign-off (`config/doctor_schedules.json` real roster loaded); (3) N=40 UAT sign-off meeting ISO/IEC 25010 thresholds; (4) Verified backup/restore drill on production Supabase instance.
- **Rollback Plan:** Redeploy the previous stable Git tag via Dokploy, restore the latest pre-release SQL snapshot if schema changes occurred, and temporarily revert affected desks to paper intake sheets until resolved.
- **Post-Go-Live Support:** Two weeks of on-site hypercare support by the development team alongside the LGU IT administrator, plus a structured issue-reporting log.

### 4.8.2 Migration Plan

- **Legacy Sources:** Physical health center logbooks, paper immunization cards, carbon-copy sanitary permit ledgers, and standalone Excel spreadsheets.
- **Migration Steps:**
  1. **Reference Data Seeding:** Load canonical lookup tables first (188 Caloocan barangays across 16 zones/3 districts, 4 user-type RBAC tiers, municipal fee schedules, and verified CHO doctor duty rosters).
  2. **Extract & Standardize:** Encode active legacy records into the system's standardized `.csv`/`.xlsx` templates (standardizing date formats, barangay names, and UTF-8 characters such as `ñ`/`Ñ`).
  3. **Clean & Deduplicate:** Run duplicate-citizen and 14-day surveillance deduplication checks before import.
  4. **Bulk Import & Encrypt:** Import validated records via the system's SheetJS/PHP bulk ingestion pipeline, automatically applying `pgcrypto` AES-256 encryption to PII/PHI columns.
  5. **Reconcile:** Compare total row counts against source logbooks and audit a random sample of 50 migrated records per module with division supervisors.

### 4.8.3 User Training and Change Management

**Table 4.12: Role-Based Training Plan**

| Target Group | Training Scope | Format & Duration | Effectiveness Measure |
| :--- | :--- | :--- | :--- |
| **Frontline Staff (Clerks)** | Patient/child registration, triage check-in, permit intake (R15), Order of Payment, septic registry | Hands-on lab workshop (3 hours) | Post-training practical encoding test (zero critical errors) |
| **Clinical & Field Specialists (Other Staff)** | Vital-signs triage, consultations/EMR, NIP safety checks, digital PD 856 inspection checklists, PIDSR case logging | Role-specific hands-on workshop (3 hours) | End-to-end scenario completion checklist |
| **Directors & Coordinators (Admin)** | Approval queues, OR verification, GIS outbreak monitoring, Gemini AI insights, automated report scheduling | Guided executive walkthrough (1.5 hours) | Independent dashboard review & report export task |
| **System Administrator** | RBAC user management, `HealthPolicy` settings, `activity_logs` audit, backup/restore drills | Technical handover & runbook session (2 hours) | Successful test backup & restore execution |
| **Citizens / Residents** | Mobile app booking, permit tracking, public QR verification | Visual quick-start guide, posters at health centers, assisted help desk | Support inquiry volume & UAT Usability score |

**Change Management (ADKAR Framework):**
- **Awareness:** Brief division heads and staff on the operational bottlenecks of fragmented logbooks and how HSMIS centralizes records.
- **Desire:** Demonstrate time savings—eliminating duplicate encoding, automating WHO growth/BMI math, and generating monthly reports in seconds.
- **Knowledge:** Deliver the role-based workshops above with printed quick-reference cards.
- **Ability:** Run supervised parallel operations during the Phase 1 pilot with on-site coaching.
- **Reinforcement:** Collect weekly pilot feedback, recognize early adopters, and address staff concerns (e.g., clarifying that Gemini AI assists with summaries and never replaces clinicians or eliminates staff roles).

---

## 4.9 Testing and Quality Assurance Report

### 4.9.1 Test Plan

Quality assurance combined automated unit/policy/integration testing, HTTP smoke testing, load/performance benchmarking, static/dynamic security scanning, accessibility auditing, disaster recovery drills, and planned ISO/IEC 25010 User Acceptance Testing.

- **Test Levels & Tools:**
  - *Unit & Policy Integration:* Custom PHP Unified Test Runner (`tests/run_all.php`, 25 suites, 566 assertions) plus 4 TypeScript unit/integration test suites in `CitizenApp-HealthSanitation/tests/`.
  - *System & Smoke Testing:* PHP syntax linter (`php -l`) and 112-route HTTP smoke test across `modules/`, `pages/`, `management/`, and `api/`.
  - *Performance & Load Testing:* PHP `curl_multi` benchmark runner (`run-load-test.php`) and `k6` (`k6-load-test.js`) up to 100 VUs.
  - *Security Testing:* PHPStan v2.x Level 5 SAST, 229-rule custom static security audit, DAST probe suite, `npm audit`, and 5-vector adversarial AI prompt-injection tests.
  - *Accessibility & Recovery:* WCAG 2.1 Level AA screen-reader/keyboard audit (NVDA, JAWS, VoiceOver, TalkBack) and full SQL backup/restore parity drill.
  - *UAT:* Planned ISO/IEC 25010 5-point Likert evaluation with 40 respondents (30 residents, 10 staff).
- **Test Design Techniques:** Equivalence partitioning and boundary value analysis (e.g., file uploads tested at valid sizes vs. $>10\text{ MB}$ HTTP 413 boundary; doctor AM/PM 8-slot capacity boundary; 14-day spatial cluster boundary $\ge 3$ cases; 15-day compliance deadline boundary).

**Table 4.13: Requirements-to-Test Traceability Matrix (Excerpt)**

| Req ID | Verification Test Suite / Artifact | Test Level / Type | Status |
| :--- | :--- | :--- | :--- |
| **FR-01** | `tests/rbac_and_process_test.php` (42 assertions) | Unit / Integration | Pass |
| **FR-02** | `appointment_booking_validation_test.php` (14), `doctor_schedule_service_test.php` (54), `core_health_policy_and_departments_test.php` (37), `prescription_supply_policy_test.php` (19), `referral_id_handling_test.php` (15) | Unit / Policy / Integration | Pass |
| **FR-03, FR-05** | `sanitation_and_wastewater_module_test.php` (47), `permit_inspection_timing_policy_test.php` (16), `inspection_compliance_deadline_test.php` (11), `inspection_sanitary_order_policy_test.php` (17), `policies_test.php` (121) | Unit / Policy / Integration | Pass |
| **FR-04** | `immunization_module_test.php` (13) | Unit / Integration | Pass |
| **FR-06** | `surveillance_module_test.php` (30), `surveillance_mapping_clustering_test.php` (26) | Unit / Integration | Pass |
| **FR-07, NFR-02** | `docs/security/AI_SECURITY_REPORT.md` (INJ-001 to INJ-005) | Security / AI Safety | Pass (5/5) |
| **NFR-01** | `run-load-test.php` (`CURLINFO_TOTAL_TIME`, 10–100 VUs, 2,000 requests) | Performance / Load | **Not Met on Staging** (PHP-FPM retest pending) |
| **NFR-03** | `docs/qa/RECOVERY_REPORT.md` (Unattended backup & restore drill) | Reliability / DR | Pass |
| **NFR-04** | `docs/qa/ACCESSIBILITY_REPORT.md` (WCAG 2.1 AA) & `QUESTIONNAIRE_ISO25010_SAMPLE.md` | Accessibility / UAT | WCAG Pass; UAT Pending |

**Sample Test Case (`TC-POL-04` — File Upload Boundary Validation):**
- **Requirement:** FR-03 / NFR-02 | **Precondition:** Authenticated Permit Clerk on permit attachment upload.
- **Steps:** Upload a spoofed `.php` file renamed to `.pdf` and a valid PDF exceeding 10 MB.
- **Expected:** `FileUploadValidator` inspects magic bytes via `finfo_file()`, rejects the spoofed file, and returns HTTP `413` for files $> 10\text{ MB}$ without storing them.
- **Actual / Status:** Rejected as expected / **Pass** (`INVALID_FILE_DETECTION_REPORT.md`).

---

### 4.9.2 Summary of Test Results

Table 4.14 summarizes executed automated and manual verification results across test levels, followed by the consolidated defect summary from `QA-RESULTS.md` (Sep 4–9, 2026 audit) and post-defense verification (`TEST 12-03-2026.md` & Dec 9, 2026 live test run).

**Table 4.14: Test Execution Summary by Level**

| Test Level / Suite | Executed | Passed | Failed / Partial | Pass Rate | Evidence Source |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **Automated PHP Unit & Policy Suites** (`tests/run_all.php`) | 25 suites (566 assertions) | 25 suites (566 assertions) | 0 | **100.0%** | Live run (Dec 13, 2026) |
| **Mobile App Unit & Edge Function Suites** (`CitizenApp/tests/`) | 4 TypeScript suites | 4 suites | 0 | **100.0%** | Mobile app repo |
| **PHP Syntax Lint** (all source files) | Full codebase | 0 errors | 0 | **100.0%** | `TEST 12-03-2026.md` |
| **HTTP System Smoke Test** (`modules/`, `pages/`, `api/`) | 112 routes | 112 (0 HTTP 5xx) | 0 | **100.0%** | `TEST 12-03-2026.md` |
| **WCAG 2.1 Level AA Accessibility Audit** | 8 audited criteria across 5 assistive-tech configs (4 screen readers) | 8/8 criteria; 5/5 configs | 0 | **100.0%** (audited criteria) | `ACCESSIBILITY_REPORT.md` |
| **Baseline Comprehensive QA Audit** (Sep 4, 2026 snapshot) | 56 checkpoints | 36 Pass | 14 Partial, 6 Fail | 64.3%* | `QA-RESULTS.md` |

Following the September 4, 2026 baseline audit, 8 defects were remediated by September 9, 2026, 5 additional defects (`BUG-001`, `BUG-002`, `BUG-003`, `BUG-007`, `BUG-008`) were fixed by December 9, 2026, and `BUG-005` was closed on December 13, 2026 after confirming `gemini-3.6-flash` is GA and promoting it to primary model (Table 4.15).

**Table 4.15: Consolidated QA Defect Log by Severity (`QA-RESULTS.md`, BUG-001 to BUG-016 — Verified Dec 13, 2026)**

| Severity | Found | Fixed & Verified | Open | Remaining Open Defect Summary |
| :--- | :---: | :---: | :---: | :--- |
| **Critical** | 2 | 2 (`BUG-001, BUG-014`) | **0** | None (`display_errors=1` removed from `login.php`; scheduled report runner wired). |
| **High** | 8 | 7 (`BUG-002, 003, 007, 009, 011, 015, 016`) | **1** | `BUG-010`: `HTTP_X_FORWARDED_FOR` header trusted without explicit proxy whitelist in `RateLimiterService.php`. |
| **Medium** | 5 | 4 (`BUG-006, 008, 012, 013`) | **1** | `BUG-004`: `GeminiAiService::limitWords()` truncation helper remains a stub. |
| **Low** | 1 | 1 (`BUG-005`) | **0** | None (`gemini-3.6-flash` verified GA; promoted to primary model in `GeminiAiService.php`). |
| **Total** | **16** | **14** | **2** | 14 of 16 defects fixed/closed and regression-verified; 2 remaining items (`BUG-010`, `BUG-004`) tracked for pre-go-live closure. |

---

### 4.9.3 Performance & Reliability Test Report

Load testing was re-executed on December 13, 2026 using true per-request timing (`curl_getinfo(CURLINFO_TOTAL_TIME)`) in a local staging environment (`http://127.0.0.1:8080`, single-threaded PHP built-in server, 100 requests per endpoint per tier) across four concurrency tiers (**10, 25, 50, and 100 VUs**) and five core endpoints (**2,000 total requests**) against an SLA target of **p95 $\le 500\t ms$** and **error rate $< 1\%$**.

**Table 4.16: Per-Request Load Test Results at 10 VUs (Baseline) and 100 VUs (Stress Ceiling on Single-Threaded Dev Server)**

| Endpoint (Tier) | Throughput (RPS) | Avg Latency (ms) | p50 (ms) | p95 (ms) | p99 (ms) | Error Rate | Staging Verdict |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Gateway (`/index.php`) — 10 VUs** | 1,683.5 | 2.97 | 2.82 | **5.58** | 5.76 | 0.0% | **Met** |
| **Reports Schedule API — 10 VUs** | 495.1 | 11.03 | 10.72 | **20.40** | 23.02 | 0.0% | **Met** |
| **Appointments API — 10 VUs** | 74.5 | 73.47 | 76.12 | **132.74** | 136.04 | 0.0% | **Met** |
| **Patients Paginated API — 10 VUs** | 76.8 | 71.12 | 69.39 | **132.87** | 162.86 | 0.0% | **Met** |
| **Scheduler Telemetry API — 10 VUs** | 2.0 | 2,877.85 | 2,875.15 | **5,236.79** | 7,084.89 | 0.0% | **Not Met** |
| **Patients Paginated API — 25 VUs** | 83.1 | 152.84 | 151.95 | **289.71** | 300.33 | 0.0% | **Met** |
| **Appointments API — 25 VUs** | 11.3 | 2,050.82 | 235.67 | **7,773.20** | 7,824.00 | 0.0% | **Not Met** |
| **Gateway (`/index.php`, static landing) — 100 VUs** | 2,555.1 | 18.01 | 17.75 | **21.72** | 22.39 | 0.0% | Static Only |
| **Reports Schedule API — 100 VUs** | 531.2 | 92.70 | 91.17 | **173.42** | 176.77 | 0.0% | **Met** |
| **Remote Supabase APIs — 50–100 VUs*** | 5.0–10.5 | 4,464–9,999 | 8,333–9,999 | **8,881–10,000** | 8,929–10,000 | 79–100%* | **Not Met** |

**Figure 4.21: Per-Request p95 Latency — Passing Local/Cached Staging Routes Only (10 to 100 VUs)**

```mermaid
xychart-beta
    title "Staging p95 Latency (ms) — Passing Routes Only"
    x-axis ["10 VUs", "25 VUs", "50 VUs", "100 VUs"]
    y-axis "p95 Latency (ms)" 0 --> 250
    line [5.58, 9.26, 26.48, 21.72]
    line [20.40, 63.22, 107.43, 173.42]
```
*(Passing local/cached staging routes only — Lower line: Gateway `/index.php`; Upper line: Reports Schedule API. Remote Supabase-backed routes that exceeded the 500 ms SLA at 25–100 VUs are reported in Table 4.16.)*

**NFR-01 Verdict & Bottleneck Analysis:** **NFR-01 (p95 ≤ 500 ms and < 1% errors at 100 VUs) is NOT MET on the single-threaded local staging server (`php -S`); a production multi-worker PHP-FPM retest with `k6` is pending.** At 10–25 VUs, core CRUD endpoints (Patients p95 = `132.87 ms` at 10 VUs and `289.71 ms` at 25 VUs; Appointments p95 = `132.74 ms` at 10 VUs) stayed under 500 ms with `0.0%` errors, while the multi-table `Scheduler Telemetry API` missed the SLA even at 10 VUs (`5,236.79 ms` p95). At 50–100 VUs, static/local routes (`Gateway /index.php` = `21.72 ms`, which does not exercise database scaling) remained fast, whereas remote Supabase-backed APIs experienced `79–100%` timeouts due to single-threaded `php -S` queueing. Production deployment on Dokploy requires multi-worker **PHP-FPM / Apache MPM** plus query optimization on `Scheduler Telemetry API`.

**Backup & Recovery Verification (NFR-03, `RECOVERY_REPORT.md`):**
- Unattended cron backup (`2026-09-09`) exported 30 populated tables (618 records, 289 KB dump) via 2,000-row chunked streaming.
- Full upsert restore drill achieved an observed **RTO of 90.02 seconds** (SLA $< 15\text{ minutes}$ — **Met**), **RPO $< 24\text{ hours}$**, and **100% record parity (0.00% data loss)** across all 8 audited core tables (`patients`, `permits`, `inspections`, `consultations`, `employees`, `surveillance_cases`, `barangays`, `system_settings`).

---

### 4.9.4 Security Audit Findings

Security testing was conducted exclusively against local/staging environments using **PHPStan v2.x (Level 5)**, a **229-rule static security scanner**, a **DAST probe suite** (SQLi, XSS, Path Traversal), **`npm audit`**, and **adversarial AI prompt-injection tests** (`SECURITY_REPORT.md`, `SAST_DAST_SECURITY_SCAN_REPORT.md`, `AI_SECURITY_REPORT.md`).

**Table 4.17: Security Audit Findings and Remediation Status**

| Finding ID | Tool / Source | Severity | Component | Finding & Remediation | Status |
| :--- | :--- | :---: | :--- | :--- | :---: |
| **SEC-01** | PHPStan Level 5 | Medium | `Employee.php`, `AiAnalyticsService.php`, `ClinicalSurveillanceService.php`, `PermitRecords.php` | 4 static analysis defects (uninitialized `$idList`, parameter mismatch, duplicate method, duplicate `Permit` class). Fixed and re-verified: **109/109 files, 0 errors**. | **Fixed** |
| **SEC-02** | AI Security Suite | High | `GeminiAiService.php` | Adversarial prompt-injection vectors (`INJ-001` to `INJ-005`). Mitigated via `sanitizeString()` and `<untrusted_data>` XML boundaries (**5/5 PASS**). | **Fixed** |
| **SEC-03** | Static Rule Audit & DAST | Critical | Application & APIs | 229 static rules (0 raw SQL concat, 0 command/eval injection) & DAST SQLi/XSS/Path Traversal probes: **0 critical findings**. | **Verified Clean** |
| **SEC-04** | DAST Header Scan | Medium | PHP Built-in Server / Reverse Proxy | Missing `X-Frame-Options`, `Content-Security-Policy`, and `Strict-Transport-Security` headers when run on standalone PHP built-in server (`.htaccess` applies `X-Content-Type-Options: nosniff` on Apache). Requires Dokploy reverse-proxy header configuration. | **Open (Mitigated by Proxy Config)** |
| **SEC-05** | `npm audit` | High / Mod | Dev/Build Toolchain (281 packages) | **0 Critical**, **5 High** (e.g., `brace-expansion`, `tar`), **3 Moderate** (`@xmldom/xmldom`, `undici`) in frontend build-time dependencies (not executed on PHP runtime server). Scheduled for `npm audit fix`. | **Open (Build-Time Only)** |
| **SEC-06** | QA Audit (`BUG-010`) | High | `RateLimiterService.php` | `HTTP_X_FORWARDED_FOR` header trusted without explicit reverse-proxy IP whitelist (prior `BUG-001/002/003/007/008` verified fixed in live code). Tracked for pre-go-live hardening. | **Open (Pre-Go-Live)** |

Documenting remaining open items (`SEC-04`, `SEC-05`, `SEC-06`) alongside verified fixes establishes transparent risk management and defines explicit pre-deployment gates.

---

## 4.10 Results and Evaluation

### 4.10.1 UAT Protocol and Results

- **Protocol (`QUESTIONNAIRE_ISO25010_SAMPLE.md`):** Planned evaluation with **N = 40 respondents** in Caloocan City selected via convenience sampling—**30 residents** and **10 Health and Sanitation Office personnel**—aligned with the stakeholder groups in Section 4.1.1.
- **Instrument:** A 22-item, 5-point Likert questionnaire (`5 = Strongly Agree` to `1 = Strongly Disagree`) anchored on **ISO/IEC 25010** covering **Functional Suitability (7 items: A1–A7)**, **Usability (9 items: B1–B9)**, and **Performance Efficiency (6 items: C1–C6)**, preceded by an RA 10173 Data Privacy Consent form and followed by 3 open-ended qualitative feedback questions. The remaining five ISO/IEC 25010 characteristics (Reliability, Security, Compatibility, Maintainability, Portability) are evaluated through the technical QA, load, recovery, accessibility, and security reports in Section 4.9.
- **Statistical Treatment:** Weighted Mean ($\text{WM} = \sum (f \times w) / N$) interpreted against a 5-tier scale: `4.21–5.00` (Strongly Agree / Excellent), `3.41–4.20` (Agree / Very Satisfactory), `2.61–3.40` (Neutral / Satisfactory), `1.81–2.60` (Disagree / Fair), `1.00–1.80` (Strongly Disagree / Poor).

**Table 4.18: ISO/IEC 25010 User Acceptance Testing Summary (Pending Scheduled UAT Sessions)**

| ISO/IEC 25010 Characteristic | Items | Residents Mean (n=30) | Staff Mean (n=10) | Overall Weighted Mean | Verbal Interpretation |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **Functional Suitability** | A1–A7 | — | — | — | Pending |
| **Usability** | B1–B9 | — | — | — | Pending |
| **Performance Efficiency** | C1–C6 | — | — | — | Pending |
| **Grand Overall Mean** | **22 items** | **—** | **—** | **—** | **Pending** |

**Qualitative Feedback & Resolution Log:** Qualitative responses from Part III of the ISO/IEC 25010 instrument and signed UAT acceptance forms will be compiled and appended in Appendix C.2 upon completion of the scheduled respondent sessions.

---

### 4.10.2 Validation Against Objectives

Table 4.19 evaluates each of the seven Specific Objectives (**O1–O7**) from Chapter 1.4.2 against verified technical evidence from the repository.

**Table 4.19: Validation Against Specific Objectives (O1–O7)**

| Objective | Success Measure | Verified Evidence | Status |
| :--- | :--- | :--- | :---: |
| **O1:** Centralize all health & sanitation records in one database | Single relational schema with RBAC, RLS, and encryption across all modules | Supabase PostgreSQL with 38+ tables, 32 migrations, 4-tier user-type RBAC, RLS, `pgcrypto` AES-256 on 20 PII/PHI columns, 100% backup/restore parity (4.5, 4.9.3). | **Met** |
| **O2:** Digitalize and streamline all five operational modules | End-to-end digital workflows for Health Center, Sanitation Permits, Immunization/Nutrition, Wastewater, and Surveillance | All 5 modules implemented and verified by **18/25 automated PHP test suites (566 assertions) + 4 mobile TypeScript test suites** and 112-route HTTP smoke test (4.9.2). Three deferred national-agency extensions (DOH FHSIS M1 export, Treasury rate-revision governance, and PhilHealth Konsulta PIN) remain outside the current build. | **Met** |
| **O3:** Integrate Gemini-powered AI analytics & decision support | Advisory trend analysis, DSS summaries, prompt safety, and fallback resilience | `GeminiAiService` (`gemini-3.6-flash`) + deterministic local OLS fallback implemented; **5/5 PASS** on adversarial prompt-injection tests (`AI_SECURITY_REPORT.md`). | **Met** |
| **O4:** Automate report generation | On-demand & scheduled multi-format exports (PDF, XLSX, CSV) | `ExportService` (Dompdf, PhpSpreadsheet, UTF-8 BOM CSV with formula sanitization) and `bin/scheduler.php` cron runner verified (`BUG-011`, `BUG-013`, `BUG-014` fixed). | **Met** |
| **O5:** Provide a companion citizen mobile application | Citizen access to appointments, permits, immunizations, prescriptions, and desludging | React Native (0.88.1) / Expo (~58.1.1) companion mobile app (`CitizenApp-HealthSanitation`, 7 Health & Sanitation screens, `citizen-health` Edge Function, 4 TypeScript test suites) and RA 10173 consent API implemented; live 30-resident mobile UAT pending Sprint 7. | **Partially Met** |
| **O6:** Build a multi-channel notification system | Automated alerts across in-app, email, SMS, and push channels | In-app notifications (`NotificationService`) and SMTP email (`MailService` / PHPMailer) verified; live SMS and mobile push delivery depend on production LGU gateway credentials. | **Partially Met** |
| **O7:** Evaluate the system against ISO/IEC 25010 | Technical verification + N=40 respondent evaluation | Technical verification completed across Performance (**NFR-01 not met at 100 VUs on single-threaded staging**; Patients p95 = 289.71 ms at 25 VUs and Appointments p95 = 132.74 ms at 10 VUs; production PHP-FPM retest pending), Reliability (RTO 90.02s, 0% data loss), Compatibility, Maintainability (PHPStan Level 5 clean, 25/25 PHP + 4 mobile test suites), Portability (Nixpacks), and 8 audited WCAG 2.1 AA criteria; 2 open code items (`BUG-004`, `BUG-010`), reverse-proxy headers (`SEC-04`), and required N=40 UAT survey remain pending before final sign-off. | **Partially Met** |

---

### 4.10.3 Project Retrospective

- **What Went Well:**
  - Adopting a custom PHP 8.2+ MVC + Supabase PostgREST architecture enabled rapid delivery of all five operational modules within 5 core sprints.
  - Adding an automated 25-suite PHP regression test runner (`tests/run_all.php`, 566 assertions) and 4 TypeScript mobile app test suites and PHPStan Level 5 static analysis caught critical domain and runtime bugs before final defense.
  - True per-request load benchmarking (`CURLINFO_TOTAL_TIME`) confirmed sub-300 ms p95 latency up to 25 VUs on staging and pinpointed the single-threaded PHP dev-server queue limit at 50–100 VUs for production PHP-FPM sizing.
- **What Did Not Go Well:**
  - Early assumptions about hospital-style ER triage and direct in-system payment gateways conflicted with Philippine LGU regulations (RA 7160 Sec. 170), causing major post-pre-oral refactoring.
  - Formal CHO policy validation interviews and N=40 respondent UAT sessions were delayed until after technical panel revisions, leaving field validation as a late-stage dependency.
  - Story points and per-member sprint velocity were not tracked formally in the backlog, requiring retrospective Git-based sprint reconstruction.
- **Lessons Learned:**
  - Validate statutory government rules (DOH, PD 856, RA 7160, RA 10173) with LGU focal persons *before* coding financial or clinical workflows.
  - Design third-party AI integrations with strict prompt sanitization and deterministic local fallbacks from Day 1.
  - Pair every major feature with automated policy tests so late-stage panel revisions do not introduce silent regressions.
- **What We Would Do Differently:**
  - Conduct the CHO Policy Validation Interview (12-item sheet) during Pre-Sprint A instead of after Pre-Oral Defense.
  - Enforce automated security headers and trusted proxy allowlists via a shared environment bootstrap from Sprint 1.
- **Limitations:**
  - Real-world CHO policy answers (`config/doctor_schedules.json`) and N=40 respondent UAT scores are pending field completion.
  - Live integrations with external national agencies (DOH FHSIS M1, PhilHealth Konsulta, Civil Registry) and physical IoT sensors are outside the current implementation scope.
  - Live SMS/push notification dispatch and production CTO/BPLO endpoints were validated using simulated/staging contracts rather than live municipal production servers.
- **Future Work:**
  - Complete required live N=40 UAT and CHO policy sign-off, close remaining open items (`BUG-004`, `BUG-010`, and `SEC-04/05`), run a multi-worker PHP-FPM production load benchmark, and publish signed Android/iOS builds of the React Native Citizen Mobile App.
  - Add DOH FHSIS M1 standard report templates, PhilHealth Konsulta PIN integration, Haversine 500 m spatial clustering, and IoT environmental/septic sensor ingestion.
