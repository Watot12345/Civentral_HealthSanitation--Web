# 🛠️ AI Agent Execution Spec: Panel Revisions for 5 Sub-Modules (v2)

> **Project:** Web-Based Health & Sanitation MIS for LGU (Caloocan City) — PHP MVC on XAMPP + Supabase (PostgreSQL)
> **Repo root:** `/opt/lampp/htdocs/capstone`
> **Baseline commit this spec was verified against:** `5b799b0` (2026-10-25)
> **Previous version:** `HEALTH_CENTER_PROCESS_REVISION_PLAN.v1.backup.md` (do NOT execute the v1 file; it contains errors listed in Section B.2)
> **Local policy defaults (R3, R5, R7, R14, R16):** **Research-based**, configurable — `app/helpers/HealthPolicy.php`, **Management → Settings → Health Policies**, `docs/RESEARCH_BASIS_LOCAL_POLICIES.md`. Manuscript wording: *defaults pending validation with Caloocan CHO* (`docs/CHO_POLICY_VALIDATION_INTERVIEW_SHEET.md`). **Do not block implementation on CHO interview** — read policies via `HealthPolicy`, never hardcode days/lists in module PHP.
> **Process revision catalog:** `recommended_process_revisions.md` (R1–R23). **P1 agent tasks:** Section **G** below.

---

## 📖 HOW TO READ THIS FILE (AI AGENT — READ FULLY BEFORE TOUCHING ANY CODE)

This document has 6 sections. You must read **all of A, B and C** before starting any task.

| Section | Purpose |
| :--- | :--- |
| **A. Operating Protocol** | Hard rules. Breaking any rule = task failure. |
| **B. Verified Facts & Known Discrepancies** | What is *actually* in the codebase vs. what the panel/v1 plan assumed. |
| **C. Decision Register** | Items you are **NOT allowed to decide yourself**. Tasks depending on them are BLOCKED until the user answers. |
| **D. Execution Order** | The order tasks must be done in, one at a time. |
| **E. Tasks (Parts 0–5)** | Each task has: Goal → Files → Verify First → Change Spec → Must NOT → Acceptance Criteria. |
| **F. Final Verification & Report Template** | What to run and how to report when finished. |

---

## A. 🤖 OPERATING PROTOCOL (MANDATORY)

### A.1 Anti-Hallucination Rules
1. **Line numbers in this file are HINTS, not truth.** They were correct at commit `5b799b0` but shift after every edit. Before every edit, locate the code with `grep -n "<anchor string>"` using the **anchor strings** given in each task. If the anchor string is not found → **STOP that task and report** "Anchor not found: `<anchor>` in `<file>`". Do not guess an alternative location.
2. **Never reference a function, variable, element ID, table, column, API endpoint, or file you have not personally opened and seen in this session.** If a task mentions one (e.g. `$consultationModel->all()`, `PENDING_ASSESSMENTS_MAP`), first `grep` for it. If it does not exist, you must either (a) create it explicitly as part of the change and say so in your report, or (b) stop and ask — never silently assume it exists.
3. **Never invent data.** Doctor names, duty schedules, fee amounts, legal citations, ordinance numbers, thresholds, barangay-to-district mappings, and phone numbers must come from (in priority order): the user → an existing file in the repo → Section C decisions. If none provide it, mark it with a visible `TODO(PLACEHOLDER)` comment **and** list it in your report.
4. **Never claim something works without running it.** "Done" requires: `php -l` passes + the acceptance-criteria `grep` checks for that task pass. If you could not test in a browser, say "Not browser-tested" explicitly.
5. **Read before you write.** Open at least ±40 lines around each anchor before editing so you understand surrounding PHP/JS/HTML structure (open/close tags, `<?php endif; ?>`, template literals).

### A.2 Anti-Assumption Rules
1. If a task's instruction **conflicts with what the code actually does** (see Section B.2 for known ones), do NOT pick a side. Stop, report the conflict, and ask.
2. If the instruction is **ambiguous** (two reasonable interpretations), stop and ask with both interpretations listed.
3. **Duplicate rendering paths:** Many pages render the same table **twice** — once in PHP (server render) and once in JavaScript (AJAX re-render / template literal). Whenever you change a button/badge/column in PHP, `grep` the same file for the JS version and change it too. Known example: `appointments.php` has the "Doctor Not Available" button in PHP (~L849) **and** JS (~L1795).
4. **Do not assume the DB schema.** Check `database/migrations/SupabaseSchema.sql` and related migration files before reading/writing any column. If a column you need does not exist → stop and ask (see C.0).

### A.3 Anti-Bias / Scope Rules
1. Do **only** what the task says. No "while I'm here" refactors, renames, reformatting, style changes, or dependency upgrades.
2. Do not replace existing patterns with ones you prefer. Reuse: Tailwind tokens (`brand-dark`, `brand-medium`, `brand-light`, `brand-border`), `ModalSystem`, `CrudAjax` (CSRF), `EncryptionHelper`, existing Models in `app/Models/`, existing `site_url()` helper.
3. Do not add frameworks, npm/composer packages, CDNs, or new DB tables.
4. Do not delete files. "Remove" in this spec means **remove the UI element / code block**, not `rm` the file, unless the task explicitly says "delete file".
5. Do not drop/alter DB columns or delete existing records (e.g. old payment rows). Hide them in the UI only.
6. Preserve all existing comments and docstrings unrelated to your change.
7. Neutral wording: do not add marketing language, emojis in code, or opinions to UI labels beyond the exact text given in the task.

### A.4 Editing Rules
1. One task at a time. Finish → verify → report → next.
2. Before starting, run `git status` and note any uncommitted changes. Do not overwrite or revert files you did not touch.
3. After each **Part**, suggest (do not run unless allowed) a commit message like `fix(healthservices): Task 1.2 schedule-based doctor availability`.
4. When deleting a modal/function, also `grep` for every caller (`onclick=`, `addEventListener`, `openModal('id')`, `ModalSystem.open('id')`) and remove/replace them so no JS `ReferenceError` remains.
5. When removing a form field, check the corresponding JS submit handler and PHP/API handler for that field name; remove references so no `undefined index` / null errors occur. Do not make the backend reject old data.

### A.5 Stop-and-Ask Conditions (any one = pause and ask the user)
- Anchor string not found.
- A task depends on an **OPEN** item in Section C.
- Required DB column/table doesn't exist.
- Change would affect a file not listed in the task.
- `php -l` fails and the fix is not obvious.
- The change would remove functionality the panel did not ask to remove.

### A.6 Tooling
- PHP lint: `/opt/lampp/bin/php -l <file>`
- Existing test: `/opt/lampp/bin/php tests/policies_test.php` (run after Part 5 changes that touch `SepticTankPolicy.php`; it must still pass).
- Search: `grep -rn "<text>" <path>` (exclude `vendor/`).

---

## B. 🔍 VERIFIED CODEBASE FACTS & KNOWN DISCREPANCIES

### B.1 Facts Verified at Commit `5b799b0`
| # | Fact | Evidence |
| :--- | :--- | :--- |
| F1 | All module files listed in this spec exist **except** `management/employees.php`. The employee/user table is in `management/user_management.php` (+ `management/user_management_api.php`). | `ls management/` |
| F2 | Both `modules/services/services_management.php` **and** `modules/services/service_requests.php` exist. The **sidebar links to `services_management.php`**. | `includes/sidebar.php` ~L322 |
| F3 | `AlertService` path is lowercase: `app/services/AlertService.php`. | file check |
| F4 | `config/paths.php` **already** calls `date_default_timezone_set($appTimezone)` (~L306) using `Settings::get('general.timezone','Asia/Manila')` — but only inside `if (file_exists(.../Settings.php))` + `try`. `config/database.php` does not set a timezone. | `sed -n 295,312p config/paths.php` |
| F5 | `ActivityLog.php` ~L176 inserts `'created_at' => date('Y-m-d H:i:s')` (no offset). | grep |
| F6 | **No `user_type` column or variable exists anywhere** in PHP or SQL. Roles are stored in `role` / `role_description`. | `grep -rn user_type` → 0 results |
| F7 | Doctor schedule **overrides** live in `config/doctor_schedules.json` (`"_placeholder": true`). Session times & slot capacity come from **`HealthPolicy::sessions()`** (Settings). Per-doctor duty days still need CHO validation. | `config/doctor_schedules.json`, `app/helpers/HealthPolicy.php` |
| F19 | **Local health/sanitation policy settings** implemented: `HealthPolicy.php`, Settings tab **Health Policies**, seed keys in `SettingsService::$defaultSeedValues`. | `management/settings.php`, `docs/RESEARCH_BASIS_LOCAL_POLICIES.md` |
| F8 | `Barangay.php` stores Bagong Silang 176-A…176-F under **numeric keys 176, 189, 190, 191, 192, 193**, and labels North Caloocan as "District 3 – Zone 16 – Barangays 165–193". | `app/Models/Barangay.php` L171–192, L306 |
| F9 | `Barangay.php` comments assign **Zones 12–15 (Brgy 132–164) to District 1**, and Zones 2–6, 9–11 to District 2. | L129–164 |
| F10 | `inspections.php` computes `scorePct = (compliant + partial*0.5)/total*100` with bands **<60 = fail, <85 = partial**, and any `nonCompliant > 0` forces fail. No 75% threshold exists. | ~L1388–1410 |
| F11 | `nutrition_assessment.php` already contains **WHO growth reference percentile tables** (~L300–455) and flags e.g. "below 3rd WHO percentile". | grep |
| F12 | `pages/custom_report.php` `$exportFormats` currently = `pdf` + `word`. Report type key for all modules is `unified`. Facility labels at ~L52–56 use `'Central Health Center'` / `'South Sanitation Depot'`. | ~L52–65 |
| F13 | `appointments.php`: "Start Consultation" button condition is `($a['status'] === 'approved' \|\| $a['status'] === 'confirmed')` (~L854); `$alreadyFromAssessment` is defined ~L730; JS equivalent ~L1756–1795; `requestDoctorNotAvailable()` defined ~L2316; modal `#markDoctorNotAvailableModal` ~L1144. | grep |
| F14 | `consultations.php`: `$pendingAssessments` built ~L296–348; `#assessmentVitalsCard` exists ~L630; JS uses it ~L1265. `PENDING_ASSESSMENTS_MAP` does **not** exist yet. | grep |
| F15 | `wastewater_billing.php`: 6% tax appears in HTML (~L403, ~L748, ~L1219, ~L1328) **and JS math** (`autoFee * 0.06` ~L1790, ~L1822; `/ 1.06` ~L1219). `#filterMethod` listener at ~L2248. `openModal('paymentModal')` ~L1440. | grep |
| F16 | `outbreak_command.php` "District 1" strings at ~L201 and ~L253. | grep |
| F17 | `AlertService.php` `$trackedDiseases` at ~L20 includes `Hypertension`, `Diabetes Mellitus` (~L28–29); manual threshold `Settings::get('modules.surveillance.outbreak_threshold', 10)` ~L105. | grep |
| F18 | `TODO.md` currently has **uncommitted user modifications**. | `git status` |

### B.2 Discrepancies Between the v1 Plan and the Code (DO NOT "fix" these on your own — see Section C)
| # | v1 Plan Said | Reality | Handling |
| :--- | :--- | :--- | :--- |
| X1 | District 2 = Zones 2–6 **and 9–15**; District 1 = Zones 1, 7, 8 + part of Zone 16 | `Barangay.php` puts Zones 12–15 in District 1 and all of Zone 16 in District 3 | **Decision D1** |
| X2 | Set `user_type = 'System Admin'` etc. | No `user_type` exists (F6) | **Decision D2** |
| X3 | Doctor `DOCTOR_SCHEDULES` with sample names/days | No schedule data exists; v1 names were invented examples | **Decision D3** |
| X4 | Inspection pass = `>= 75%` | Code uses 60/85 bands + any non-compliant = fail (F10) | **Decision D4** |
| X5 | Nutrition status from **BMI** | Module already uses WHO percentile tables; BMI alone is not the WHO method for under-5 children | **Decision D5** |
| X6 | Wastewater fee amounts (₱300, ₱1,200, …) | Amounts are not sourced from any ordinance in the repo | **Decision D6** |
| X7 | "Timezone is only set in header.php" | `config/paths.php` already sets it conditionally (F4) | Task 0.5 adjusted |
| X8 | `management/employees.php` | File doesn't exist; use `management/user_management.php` (F1) | Task 0.2 adjusted |
| X9 | Barangay dropdown target `service_requests.php` | Sidebar uses `services_management.php`; both exist (F2) | **Decision D7** |
| X10 | Edit `TODO.md` manuscript | File has uncommitted user edits (F18) | **Decision D8** |

---

## C. 🚦 DECISION REGISTER (Agent must NOT decide these)

Status values: **OPEN** (task blocked — ask the user) / **DECIDED** (user filled in the answer — follow it exactly).
The user edits the "Answer" column. If an item is OPEN when you reach a dependent task, skip that task, continue with non-blocked tasks, and list it under "Blocked" in your report.

| ID | Question | Recommended Default (only use if user writes "use default") | Status | Answer |
| :--- | :--- | :--- | :--- | :--- |
| **C.0** | General: may the agent add new DB columns/tables if a task needs one? | No. Use config files / existing columns only. | DECIDED | No new tables/columns. |
| **D1** | Which barangay→district mapping is authoritative? | Use `app/Models/Barangay.php` as-is (F8, F9). UI optgroups must be **generated from `Barangay.php` data**, never hardcoded. | OPEN | |
| **D2** | How to implement the 4 user types (`System Admin`, `Admin`, `Other Staff`, `Staff`)? | **Display-only derived tier**: add one PHP helper `get_user_tier(string $role): string` mapping existing `role`/`role_description` values → tier. No DB column. | OPEN | |
| **D2b** | Exact role→tier mapping table | See Task 0.2 table (agent must list every distinct role found in `dev_login.php` + `database/migrations/*seed*` and the user confirms). | OPEN | |
| **D3** | Source of doctor duty schedules? | `config/doctor_schedules.json` keyed by **employee_id** (seed: `HMP-0001`, `HMP-0003`); `"_placeholder": true` until CHO confirms. **Session windows & default slot count:** `HealthPolicy::sessions()` (research basis: CSC MC 21 s. 1991). Slot usage from existing appointments. | **DECIDED** | Use research-based config + HealthPolicy; validate with CHO interview sheet. |
| **D3b** | Session slot capacity per doctor | **8 slots/session** (4 h ÷ 30 min consult duration); editable in Settings → Health Policies | **DECIDED** | `modules.health_center.slots_per_session` = 8 (research default). |
| **D10** | Local policies R3, R5, R14, R16 — hardcode or settings? | All via **`HealthPolicy`** + Settings UI; document in `docs/RESEARCH_BASIS_LOCAL_POLICIES.md` | **DECIDED** | Research-based defaults; Admin may override; manuscript states assumption pending CHO validation. |
| **D4** | Inspection passing rule for permit issuance | Keep existing scoring formula; "Passed" = `nonCompliant == 0 AND scorePct >= 85` (existing top band). Do not introduce 75%. | OPEN | |
| **D5** | Nutrition status auto-classification method | Reuse existing WHO percentile logic in `nutrition_assessment.php`; only auto-fill the status/risk dropdowns from it. Do not add a BMI-based classifier. | OPEN | |
| **D6** | Wastewater fee amounts | Use the v1 categories with amounts flagged `"_placeholder": true` and a UI note "Subject to Caloocan City Revenue Code — verify amounts". | OPEN | |
| **D7** | Which wastewater request page gets the barangay selector + service-type changes? | `services_management.php` (the one in sidebar). Leave `service_requests.php` untouched. | OPEN | |
| **D8** | May the agent edit `TODO.md` (manuscript)? | No — skip Task 0.6 step 2; user edits manuscript manually. | OPEN | |
| **D9** | Do outbreak alerts also need the 14-day ≥3 linked-cases cluster rule, or only μ+2σ? | Implement μ+kσ exactly as already computed in `syncThresholdBreaches()`; only add the `max(3, …)` floor and Measles ≥1 rule if they are not already present. Report what existed. | OPEN | |

---

## D. 🧭 EXECUTION ORDER

Do tasks in this order. Each line = one checkpoint (lint + acceptance + report).

1. **Phase 1 – Safe, non-blocked text/UI fixes:** 0.1(a) custom_report labels, 0.1(b) septic "In QC" text, 0.6(1) Citizen fallback, 3.2(4) outbreak District text, 1.1 sidebar order, 2.1 sidebar order, 5.3 providers labels.
2. **Phase 2 – Payment gateway removal:** 0.3 (sanitation), 5.4 (wastewater, except fee amounts → D6).
3. **Phase 3 – Timestamps:** 0.5.
4. **Phase 4 – Reports:** 0.4.
5. **Phase 5 – Process guards (Health Center):** 1.2(1) remove Not-Available, 1.2(3) assessment-first, 1.3, 1.4, 1.5.
6. **Phase 6 – Other module guards:** 2.3, 3.1, 3.2(1–3), 4.1, 5.1, 5.2.
7. **Phase 7 – P1 process revisions (Section G):** after relevant Part tasks, implement G.1–G.12 in order (use `HealthPolicy` where noted).
8. **Phase 8 – Blocked-by-decision tasks** (only once decided): 0.1(c) barangay dropdowns [D1], 0.2 [D2], 2.2 [D5], 4.2 [D4], 5.4 fees [D6], 0.6(2) [D8].

---

## E. 📋 TASKS

> **Template used in every task:**
> **Goal** (panel quote) · **Files** · **Verify First** (commands to run & expected output) · **Change Spec** · **Must NOT** · **Acceptance Criteria** (all must pass) · **Depends on**

### 🗺️ Reference: Target Business Process per Module

| Module | Sidebar order (target) | Required process flow |
| :--- | :--- | :--- |
| **1. Health Center Services** `modules/healthservices/` | patients → appointments → triage → consultations → prescriptions → referrals → medical_records | Register **or** book slot → **same triage queue** → Doctor consult **or** nurse/midwife completion (`HealthPolicy`) → Rx / referral → **auto** visit history |
| **2. Immunization & Nutrition** `modules/immunization/` | child_records → nutrition_assessment → vaccination_tracking → vaccine_inventory | Shared child registry; **parallel** nutrition program & immunization (no nutrition gate on every dose); inventory updates on dose |
| **3. Health Surveillance** `modules/surveillence/` *(folder name is misspelled — do NOT rename it)* | case_reports → mapping → outbreak_command | Case intake linked to patient → Verification → Mapping → Evidence-based alert |
| **4. Sanitation Permits** `modules/sanitation/` | permit_applications → inspections → permit_records → documents (payments link hidden) | Application + 100% requirements → Inspector assigned + inspection → Pass unlocks permit |
| **5. Wastewater Services** `modules/services/` | septic_tanks → services_management → providers → wastewater_billing ("Fee Schedule & Order of Payment") | Register tank + PD 856 check → Service request → Order of Payment (Treasury) → Dispatch & cycle reset |

---

## 🌍 PART 0 — Global Cross-Cutting Revisions

### Task 0.1 — Whole Caloocan City Geographic Scope
**Goal:** *"It should cover whole Caloocan scope not South and selected district only."*

#### 0.1(a) Facility labels in custom report — *not blocked*
- **File:** `pages/custom_report.php`
- **Verify First:** `grep -n "Central Health Center\|South Sanitation Depot" pages/custom_report.php` → expect 5 lines (~L52–56).
- **Change Spec:** Replace only the right-hand values of that array:
  | Key (unchanged) | New value |
  | :--- | :--- |
  | `'Health Center Services'` | `'Caloocan City Health Department (North & South Health Centers)'` |
  | `'Sanitation Permits'` | `'Caloocan City Environmental Sanitation Division'` |
  | `'Immunization & Nutrition'` | `'Caloocan City NIP & Nutrition Division'` |
  | `'Wastewater Services'` | `'Caloocan City Wastewater & Septage Management Office'` |
  | `'Health Surveillance'` | `'Caloocan City Epidemiology & Surveillance Unit (CESU)'` |
  *(District/barangay counts intentionally omitted from labels until D1 is decided.)*
- **Must NOT:** change array keys or the variable name; touch other arrays.
- **Acceptance:** `grep -rn "South Sanitation Depot\|Central Health Center" pages/ includes/reports/` → 0 results; `php -l` passes. Also `grep` `assets/js/pages/custom_report.js` for the same strings and report (do not edit JS unless the string is a display label).

#### 0.1(b) Septic "In QC" policy text — *not blocked*
- **File:** `modules/services/septic_tanks.php`
- **Verify First:** `grep -n "In QC" modules/services/septic_tanks.php` → expect 1 line (~L613).
- **Change Spec:** Replace only the inner text of that `<span>` (keep `<strong>Policy Standard:</strong>` wrapper) with:
  `Desludge every 3 years for 5+ occupants or commercial establishments; every 5 years for 1–4 residential occupants (PD 856 / RA 9275). Applies city-wide across North & South Caloocan.`
- **Must NOT:** change siphoning calculator logic or `SepticTankPolicy.php`.
- **Acceptance:** `grep -rn "In QC\|Maynilad\|Manila Water" modules/` → 0 results.

#### 0.1(c) Barangay dropdowns city-wide — **BLOCKED by D1, D7**
- **Files:** `modules/healthservices/patients.php`, `modules/immunization/child_records.php`, `modules/surveillence/case_reports.php`, `modules/sanitation/permit_applications.php`, `modules/services/septic_tanks.php`, and the page chosen in D7.
- **Verify First (per file):** `grep -n "barangay" <file> | head -30` — record for each file whether the `<select>` is (i) hardcoded options, (ii) generated from `Barangay` model, or (iii) a free-text input. Report this table before editing.
- **Change Spec (after D1):**
  1. Add **one** shared PHP partial `includes/partials/barangay_select.php` (or reuse an existing one if `grep -rln "optgroup" includes/` finds it) that loops over `Barangay` model data and groups `<optgroup>` by the district/zone defined **in `Barangay.php`**.
  2. Option `value` must match whatever the page currently saves (check the POST handler / API: number vs. name string). Do not change stored value format.
  3. Display label for keys 189–193 must show `176-B … 176-F` names from the model, not "Barangay 189".
  4. Add a District filter (`All Caloocan`, then one entry per district from the model) only where the page already has a zone/barangay filter.
- **Must NOT:** hardcode 188/193 option lines; change the DB value format; touch pages not listed.
- **Acceptance:** each listed page renders an option for every barangay in the model (count options in the rendered HTML vs. model count; report both numbers); `php -l` passes; existing records still display their barangay correctly in view/edit modals.

---

### Task 0.2 — Standardize 4 User Types — **BLOCKED by D2, D2b**
**Goal:** *"User type: system admin, admin, other staff, staff"*
- **Files:** `dev_login.php`, `includes/header.php`, `management/user_management.php` (NOT `employees.php` — it doesn't exist), plus one helper location (recommend `config/paths.php` next to other global helpers; confirm no existing function with same name via `grep -rn "function get_user_tier"`).
- **Verify First:**
  1. `grep -n "'role'\s*=>\|'role_description'\s*=>" dev_login.php` → list every role.
  2. `grep -rhoi "role_description[^,]*" database/migrations/*seed*.sql | sort -u` → list seeded roles.
  3. Present the combined list to the user as a draft mapping table (below) for D2b approval.
- **Draft mapping (user must confirm):**
  | Tier | Roles |
  | :--- | :--- |
  | System Admin | System Administrator |
  | Admin | Health Center Director, Sanitation Director, Immunization/Wastewater/Surveillance heads |
  | Other Staff | Doctor / Medical Practitioner, Dentist, Nutritionist, Nurse, Midwife, Sanitary Inspector |
  | Staff | Clerk / encoder / front-desk roles |
- **Change Spec (after decision):**
  1. `dev_login.php`: remove the whole `'Cashier' => [ ... ],` entry (anchor `'Cashier' => [`). Group the remaining entries visually under the 4 tiers (comments / UI headings only). Do not change existing `id`, `employee_id`, `email`, or `role` values — other code depends on them.
  2. `includes/header.php` and `management/user_management.php`: show a tier badge `get_user_tier($role)` next to the existing role/job title text.
- **Must NOT:** add a `user_type` DB column; change permission checks (`PermissionService`) — this is display-only unless the user says otherwise; remove any role other than Cashier.
- **Acceptance:** `grep -n "Cashier" dev_login.php` → 0; every role in dev_login maps to exactly one of the 4 tiers (no default "Unknown" hit when logging in as each dev role); `php -l` passes on all 3 files.

---

### Task 0.3 — Remove In-System Payment Gateways (Sanitation) — *not blocked*
**Goal:** *"Payment gateways should be in other module… your module only processes an application."*
- **File:** `modules/sanitation/permit_applications.php`, `includes/sidebar.php`
- **Verify First:**
  `grep -n "permit_payment\|processPaymentModal\|receiptModal\|openProcessPaymentModal\|openReceiptModal" modules/sanitation/permit_applications.php`
  Record every hit (HTML + JS definitions + callers).
- **Change Spec:**
  1. Remove the `Payment Method` field block containing `<select id="permit_payment"` (remove the wrapping label/div too).
  2. Remove the entire `<div id="processPaymentModal" …>…</div>` and `<div id="receiptModal" …>…</div>` blocks (match opening/closing tags carefully).
  3. Remove JS functions `openProcessPaymentModal`, `openReceiptModal`, and any submit handler that only serves those modals.
  4. Remove every button/caller of those functions (PHP-rendered **and** JS-rendered rows/view modal).
  5. Remove any JS reference to `permit_payment` in the new-permit submit handler (e.g. `payment_method: document.getElementById('permit_payment').value`). If the API requires `payment_method`, send nothing and confirm the API tolerates missing value (`grep -rn "payment_method" api/ app/`); if it doesn't, stop and report.
  6. Ensure the next action after "requirements verified" is the existing **Assign Inspector** button (`openAssignInspectorModal`) — verify it exists; do not create a new one.
  7. `includes/sidebar.php`: remove the `<a>` block whose href contains `modules/sanitation/payments.php` (keep the file `payments.php` on disk).
- **Must NOT:** delete `payments.php`; drop payment columns; alter existing payment status data; touch inspection logic.
- **Acceptance:**
  - `grep -n "permit_payment\|processPaymentModal\|receiptModal\|openProcessPaymentModal\|openReceiptModal\|GCash" modules/sanitation/permit_applications.php` → 0
  - `grep -n "sanitation/payments.php" includes/sidebar.php` → 0
  - `php -l` passes on both files; `grep -n "openAssignInspectorModal" modules/sanitation/permit_applications.php` → ≥1.

---

### Task 0.4 — Report Generator: PDF, CSV, Filters, All Reports — *not blocked*
**Goal:** *"Report: PDF, CSV, filter, all report."*
- **Files:** `pages/custom_report.php`, `includes/reports/generate_form.php`, `assets/js/pages/custom_report.js`, `api/reports/export.php`
- **Verify First:**
  1. `sed -n 60,80p pages/custom_report.php` → confirm `$exportFormats` = pdf + word, report key `unified`.
  2. `grep -n "word\|excel\|docx\|xlsx\|csv" includes/reports/generate_form.php assets/js/pages/custom_report.js api/reports/export.php` → map where each format is handled.
  3. Read `api/reports/export.php` fully (115 lines) — record which formats it supports today and how it gets data.
  4. **Report findings before editing**: does a CSV path already exist? Does PDF generation happen client-side (JS) or server-side?
- **Change Spec:**
  1. `$exportFormats` → exactly `['pdf' => 'PDF Document (.pdf)', 'csv' => 'CSV Spreadsheet (.csv)']`.
  2. Rename label of `unified` to `'All Reports (All Modules)'` (keep key `unified`).
  3. `generate_form.php`: format cards → exactly 2 (PDF, CSV). Remove Word/Excel cards.
  4. Add filters to the form: **Transaction Type** `<select id="reportTransactionType">` (options change by module — list below), **Location** (`All Caloocan City` + districts from `Barangay::getRegions()` — do NOT hardcode), **Status** (`All`, `Completed/Approved`, `Pending`, `Referred/Critical`), and keep any existing date-range filter.
     | Module key | Transaction types |
     | :--- | :--- |
     | `unified` | All Module Transactions |
     | `health_center` | All, Patient Visit History, Appointments, Patient Assessments (Triage), Consultations, Prescriptions, Referrals |
     | `immunization` | All, Child Registry, Vaccination Records, Nutrition Assessments, Vaccine Inventory |
     | `surveillance` | All, Disease Case Reports, Outbreak Alerts |
     | `sanitation` | All, Permit Applications, Inspections, Issued Permits |
     | `wastewater` | All, Septic Tank Registry, Service Requests, Maintenance Records |
  5. CSV export: server-side preferred in `api/reports/export.php` with headers `Content-Type: text/csv; charset=utf-8` and `Content-Disposition: attachment; filename="<module>_<YYYYMMDD_His>.csv"`, UTF-8 BOM, `fputcsv`. Must apply the same filters as the on-screen preview. If export currently happens only in JS, implement CSV in JS via `Blob` with `text/csv;charset=utf-8;` instead — follow whichever pattern already exists.
  6. PDF: keep the existing PDF mechanism; only add header "Republic of the Philippines / City of Caloocan / City Health Department" and footer signature blocks "Prepared by: ____ (logged-in user name)" / "Noted by: ____". Do not add a new PDF library.
  7. Each filter must be passed to the backend and actually applied to the query. If a filter cannot be mapped to an existing column (e.g. status naming differs per table), report the mapping you used per module.
- **Must NOT:** add Composer/npm libraries; remove the existing AI analytics/report features in `custom_report.js` (3,745 lines — edit only format/filter code paths); break role-based report restrictions (`$isAdmin`, `$isDirector`).
- **Acceptance:** `grep -n "'word'\|docx\|Excel" pages/custom_report.php includes/reports/generate_form.php` → 0; generating a CSV for each module key produces a file with a header row and rows matching filter; `php -l` passes; report lists any module/filter combo not yet supported.

---

### Task 0.5 — Accurate Timestamps (Asia/Manila, UTC+08:00) — *not blocked*
**Goal:** *"The timestamp is not accurate."*
- **Files:** `config/paths.php`, `config/database.php`, `app/Models/ActivityLog.php`, `management/system_logs.php`, then the module files listed below.
- **Verify First:**
  1. `grep -rn "date_default_timezone_set" --include=*.php . | grep -v vendor` → list all.
  2. Determine whether `api/*.php` endpoints include `config/paths.php` (`grep -L "paths.php" api/*.php` lists those that don't). Report the list.
  3. Check how timestamps are stored: in `database/migrations/SupabaseSchema.sql`, are `created_at` columns `timestamp` or `timestamptz`? Report for `activity_logs`, `triage_queue`, `consultations`, `appointments`. **The correct fix depends on this — do not skip.**
  4. `grep -n "created_at" management/system_logs.php` to find display sites.
- **Change Spec:**
  1. `config/paths.php`: add an **unconditional** `date_default_timezone_set('Asia/Manila');` near the top (after `<?php` and any `declare`), keeping the existing Settings-based call (~L306) so admins can still override. `config/database.php`: add the same line after the opening comment only if `database.php` can be loaded without `paths.php` (check with `grep -rln "config/database.php" --include=*.php . | xargs grep -L "paths.php"`).
  2. Add helper in `config/paths.php` (only if `grep -rn "function format_ph_datetime"` → 0):
     ```php
     if (!function_exists('format_ph_datetime')) {
         function format_ph_datetime($ts, string $format = 'M d, Y h:i A'): string {
             if ($ts === null || $ts === '') return '—';
             try {
                 $str = trim((string)$ts);
                 $hasOffset = (bool)preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $str);
                 // Naive strings: interpret per step-3 finding (UTC if DB default now() on `timestamp`, else Manila)
                 $naiveTz = defined('DB_NAIVE_TIMESTAMPS_TZ') ? DB_NAIVE_TIMESTAMPS_TZ : 'Asia/Manila';
                 $dt = new DateTime($str, new DateTimeZone($hasOffset ? 'UTC' : $naiveTz));
                 $dt->setTimezone(new DateTimeZone('Asia/Manila'));
                 return $dt->format($format);
             } catch (Throwable $e) {
                 return htmlspecialchars((string)$ts);
             }
         }
     }
     ```
     Set `DB_NAIVE_TIMESTAMPS_TZ` based on Verify step 3 and **state your reasoning in the report**. (Note: `new DateTime('…+08:00', tz)` ignores the tz argument when the string has an offset — that is intended.)
  3. `ActivityLog.php` (~L176): `'created_at' => (new DateTime('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d\TH:i:sP')`. Also fix the fallback at ~L282 the same way.
  4. Replace display calls `date('<fmt>', strtotime($x['created_at'|'updated_at'|…]))` with `format_ph_datetime($x[...], '<same fmt>')` in: `management/system_logs.php`, `modules/healthservices/{triage,consultations,medical_records}.php`, `modules/surveillence/case_reports.php`, `modules/sanitation/permit_applications.php`, `modules/services/wastewater_billing.php`. Keep each call's original format string. Do not touch `date()` calls used for **computing** (e.g. comparisons, `date('Y-m-d')` for "today").
  5. JS: in those same files, for `new Date(x).toLocaleString(...)` / `toLocaleDateString(...)` / `toLocaleTimeString(...)` add `timeZone: 'Asia/Manila'` to the options object (create one if absent). Do not change format otherwise.
  6. Do **not** modify `Database::insert()` globally (high blast radius). If you believe it's necessary, propose it in the report instead.
- **Must NOT:** change DB column types; mass-rewrite existing records; alter scheduler/cron logic.
- **Acceptance:** `php -l` passes on all edited files; `/opt/lampp/bin/php -r 'require "config/paths.php"; echo date_default_timezone_get(), PHP_EOL, format_ph_datetime("2026-10-25T04:00:00Z"), PHP_EOL;'` prints `Asia/Manila` and `Oct 25, 2026 12:00 PM`; report the count of replaced display calls per file.

---

### Task 0.6 — Strict Internal LGU Web Scope (No "Citizen" Role)
#### 0.6(1) — *not blocked*
- **File:** `management/system_logs.php`
- **Verify First:** `grep -n "Citizen" management/system_logs.php` → ~L349–350.
- **Change Spec:** `$log['role'] ?? 'Citizen'` → `$log['role'] ?? 'Staff'`; in the badge-color line replace the `'Citizen'` comparison so the sky badge is no longer tied to "Citizen" (keep the default slate badge for all).
- **Acceptance:** `grep -rn "'Citizen'" management/` → 0.

#### 0.6(2) Manuscript `TODO.md` — **BLOCKED by D8**
- Only if D8 = yes: move Citizen Mobile App items to "Out of Scope / Future Expansion" — **move, don't delete**; show a diff to the user before saving.

### Task 0.7 — Research-Based Local Policy Settings — *DONE (foundation)*
**Goal:** Implement configurable local policies (R3, R5, R7, R14, R16) without guessing immutable Caloocan rules.

- **Files (already present — verify, do not duplicate):** `app/helpers/HealthPolicy.php`, `app/services/SettingsService.php` (seed keys), `management/settings.php` (tab **Health Policies**), `docs/RESEARCH_BASIS_LOCAL_POLICIES.md`, `docs/CHO_POLICY_VALIDATION_INTERVIEW_SHEET.md`, `config/doctor_schedules.json`.
- **Verify First:** `grep -n "Health Policies" management/settings.php`; `php -l app/helpers/HealthPolicy.php`.
- **Change Spec:** If any file is missing, recreate from Task 0.7 file list above. Module tasks **must** call `HealthPolicy` for R3/R5/R7/R14/R16 — never duplicate magic numbers.
- **Acceptance:** Settings tab saves only `#policiesContent` keys when using **Save Health Policies**; `python3 -m json.tool config/doctor_schedules.json` succeeds.

---

## 🏥 PART 1 — Health Center Services (`modules/healthservices/`)

### Task 1.1 — Sidebar Order — *not blocked*
- **File:** `includes/sidebar.php`
- **Verify First:** `grep -n "healthservices/" includes/sidebar.php` → current order: patients(115), consultations(122), medical_records(129), appointments(136), triage(143), prescriptions(150), referrals(157).
- **Change Spec:** Move whole `<a>…</a>` blocks (including any surrounding role-check `<?php if … ?>` wrappers belonging to each link) into order: patients → appointments → triage → consultations → prescriptions → referrals → medical_records. Change only the medical_records link's visible label to `Patient Visit History`.
- **Must NOT:** change hrefs, classes, active-state logic, or role conditions.
- **Acceptance:** `grep -n "healthservices/" includes/sidebar.php` shows the new order; `php -l` passes; active-state highlight still works per page.

### Task 1.2 — Schedule-Based Doctor Availability & Assessment-First
**Goal:** *"Doctor availability… should be based on the schedule of the doctor… not a clickable button that marks as 'Not Available'."*

#### 1.2(1) Remove "Doctor Not Available" — *not blocked*
- **File:** `modules/healthservices/appointments.php`
- **Verify First:** `grep -n "requestDoctorNotAvailable\|submitFormalNotAvailableRequest\|markDoctorNotAvailableModal\|Doctor Not Available\|On Hold\|Reassigned to Other Doctor\|fa-user-slash" modules/healthservices/appointments.php` → record all hits (PHP ~L770–853, modal ~L1144–1188, JS row ~L1795, function ~L2316).
  Also: `grep -rn "requestDoctorNotAvailable\|markDoctorNotAvailable\|doctor_not_available" api/ app/ modules/` → record any backend handlers.
- **Change Spec:** Remove the buttons (PHP + JS-rendered), the modal, and the JS functions. For status badges `Doctor Not Available` / `On Hold` / `Reassigned…`: **keep a neutral fallback rendering** for existing records with those statuses (e.g. show the raw status in a slate badge) — do not crash or hide those rows.
- **Must NOT:** delete backend API handlers (report them instead); change appointment status values in DB.
- **Acceptance:** `grep -n "requestDoctorNotAvailable\|markDoctorNotAvailableModal\|submitFormalNotAvailableRequest\|fa-user-slash" modules/healthservices/appointments.php` → 0; `php -l` passes; browser console has no ReferenceError on page load (state if not tested).

#### 1.2(2) Schedule & slot-based doctor selection — *not blocked* (D3, D3b **DECIDED**)
- **Files:** `modules/healthservices/appointments.php` (`#addAppointmentModal`, `#add_doctor_dropdown`, `#add_appointment_date`), `modules/healthservices/triage.php` (doctor assignment dropdown), new `config/doctor_schedules.json` (if D3 default).
- **Verify First:**
  1. `grep -n "add_doctor_dropdown\|add_appointment_date\|addAppointmentModal\|service_type\|appointment_time" modules/healthservices/appointments.php`
  2. Find how doctors are loaded (model + query) and which appointment column holds date/time/doctor ID. Report column names.
  3. In `triage.php`: `grep -n "doctor" modules/healthservices/triage.php | grep -i "select\|option\|assign"`.
- **Change Spec:**
  1. **Sessions & capacity:** read from `HealthPolicy::sessions()` (not duplicated in JSON). **Per-doctor duty days:** `HealthPolicy::doctorSchedule($employeeId)` backed by `config/doctor_schedules.json` (`providers` keyed by `employee_id`).
  2. Modal field order: Service Type → Date → Session (AM/PM) → Doctor.
  3. Doctor options computed from: on-duty that weekday + serves the service + `booked < capacity` (booked = count of existing non-cancelled appointments for doctor/date/session). Off-duty or full → `disabled` option with reason text (e.g. `— Not scheduled on Tue`, `— Session full (8/8)`).
  4. Server-side re-check on save (the API that creates appointments) — reject if doctor off-duty or full, with a clear error message. Find the endpoint first; do not trust client-only validation.
  5. `triage.php`: same availability logic for **today** in the doctor assignment dropdown.
  6. Put the availability logic in **one** place (a small PHP helper/class, e.g. `app/services/DoctorScheduleService.php`) used by both pages and the API; it **requires** `HealthPolicy.php`.
- **Must NOT:** hardcode doctor names; add a DB table (C.0); remove existing doctor dropdown data source.
- **Acceptance:** with the placeholder file, an off-duty doctor appears disabled; an API request booking an off-duty doctor is rejected; `php -l` passes on all files.

#### 1.2(3) Scheduled patients must pass Nurse Assessment first — *not blocked*
- **File:** `modules/healthservices/appointments.php`
- **Verify First:** `grep -n "startConsultationFromAppointment\|alreadyFromAssessment\|checkInScheduledPatient\|triage-queue" modules/healthservices/appointments.php`; open `api/triage-queue.php` (69 lines) and record which POST fields it reads and whether it checks CSRF.
- **Change Spec:**
  1. PHP condition for Start Consultation button → `<?php if (($a['status'] === 'approved' || $a['status'] === 'confirmed') && $alreadyFromAssessment): ?>`.
  2. Apply the **same** condition in the JS-rendered row (uses `alreadyFromAssessment` const ~L1756).
  3. In `checkInScheduledPatient()`: send the CSRF token using the same mechanism other fetch calls in this file use (`grep -n "X-CSRF-Token\|csrf" appointments.php` and copy that pattern), and include `reason_for_visit` **only if** `api/triage-queue.php` reads it.
- **Must NOT:** change `api/triage-queue.php` unless it rejects the request; change status values.
- **Acceptance:** both PHP and JS conditions include `alreadyFromAssessment`; `php -l` passes.

### Task 1.3 — "Assessed Patients Waiting for Doctor" Queue — *not blocked*
- **File:** `modules/healthservices/consultations.php`
- **Verify First:** `sed -n 290,350p` to see the exact keys of each `$pendingAssessments[]` row; `grep -n "addConsultationModal\|add_patient_id\|add_triage_id\|assessmentVitalsCard\|Search & Filters" consultations.php`.
- **Change Spec:**
  1. Insert a table **above** the `<!-- Search & Filters -->` comment titled `Patients Ready for Consultation (Assessed by Nurse)`, columns: Triage ID · Patient (name + ID) · Age/Sex · Vitals (BP, Temp, HR, Wt/Ht) · Chief Complaint · Priority · Action. Use **only keys that exist** in `$pendingAssessments`; show `—` for missing. Escape all output with `htmlspecialchars`. Empty state: "No assessed patients waiting."
  2. Expose `window.PENDING_ASSESSMENTS_MAP = <?= json_encode($mapKeyedByPatientId, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;`.
  3. Row "Start Consultation" → opens `addConsultationModal`, sets `#add_patient_id`, `#add_triage_id`, fills/unhides `#assessmentVitalsCard` (reuse existing JS at ~L1265 — extend, don't duplicate).
  4. `#add_patient_id`: patients without an assessment get `disabled` + suffix ` — Requires Nurse Assessment First`.
  5. Server-side: in the consultation create handler, reject if no assessment exists for that patient (find handler first; if adding this check needs a query you can't verify, stop and ask).
- **Must NOT:** change how `$pendingAssessments` is built; change consultation DB fields.
- **Acceptance:** table renders; non-assessed patient option is disabled; `php -l` passes.

### Task 1.4 — Consultation Before Prescription; Assessment/Consultation Before Referral — *not blocked*
- **Files:** `modules/healthservices/prescriptions.php`, `modules/healthservices/referrals.php`
- **Verify First:** `ls app/Models/ | grep -i "consult\|triage\|assess"` → exact model class names; `grep -n "rx_patient\|rx_doctor\|newPrescriptionModal" prescriptions.php`; `grep -n "ref_type\|ref_patient\|ref_diagnosis\|ref_from_doctor\|ref_hospital_wrapper\|populateFormSelects" referrals.php`.
- **Change Spec:**
  1. Prescriptions: load consultations with the **verified** model; build `patient_id → {doctor_id, diagnosis, date}` (latest per patient); expose as JSON; `#rx_patient` only enables consulted patients; on select auto-set `#rx_doctor` and show diagnosis (read-only text).
  2. Referrals: eligible = assessed OR consulted; same restriction on `#ref_patient`; auto-fill `#ref_diagnosis` / `#ref_from_doctor` if empty. Make `hospital` the default selected `#ref_type` option (label `Outbound Hospital / Facility Referral`) and ensure `#ref_hospital_wrapper` is visible on modal open. Keep existing hospital list values — do not invent hospitals.
  3. Server-side guard in each create handler (same rule) — or report if not feasible.
- **Must NOT:** remove existing referral types; change medicine inventory logic.
- **Acceptance:** non-eligible patients disabled in both dropdowns; `php -l` passes.

### Task 1.5 — Visit History Table instead of Timeline — *not blocked*
**Goal:** *"It should have a patient visit history not a timeline."*
- **Files:** `modules/healthservices/medical_records.php`, `modules/healthservices/patients.php`
- **Verify First:** `sed -n 740,760p` and `sed -n 895,930p medical_records.php` → record the shape of `data.timeline` items (exact property names). Find the API that returns it and note fields. In `patients.php`: `grep -n "timeline\|history" patients.php | head -30`.
- **Change Spec:**
  1. Tab label `Timeline` → `Patient Visit History`.
  2. Replace body of `renderTimelineView(timeline, container)` (keep the function name so callers still work) to render a `<table>` — 1 row per item — columns: Visit Date & Time · Visit Type · Chief Complaint / Reason · Vital Signs · Diagnosis / Findings · Action / Medicine / Referral · Attending Staff. Map only existing properties; `—` if missing. Dates via `toLocaleString('en-PH', {timeZone:'Asia/Manila', …})`. Escape strings (use existing escape helper if present: `grep -n "function escapeHtml\|function esc" medical_records.php`).
  3. `patients.php` view modal history tab: same table approach with columns Date · Visit Type · Complaint/Findings · Provider · Status.
- **Must NOT:** change the API response; remove other tabs.
- **Acceptance:** `grep -n "border-l-2" medical_records.php` shows no timeline-bubble markup inside `renderTimelineView`; `php -l` passes.

---

## 💉 PART 2 — Immunization & Nutrition (`modules/immunization/`)

### Task 2.1 — Sidebar Order — *not blocked*
- **Verify First:** `grep -n "immunization/" includes/sidebar.php` → current: child_records(184), vaccination_tracking(189), vaccine_inventory(194), nutrition_assessment(201).
- **Change Spec:** Reorder `<a>` blocks to child_records → nutrition_assessment → vaccination_tracking → vaccine_inventory. No label/href changes.
- **Acceptance:** grep shows the new order; `php -l` passes.

### Task 2.2 — Auto Nutritional Status — **BLOCKED by D5**
- **File:** `modules/immunization/nutrition_assessment.php`
- **Verify First:** `sed -n 295,470p` → document the existing WHO percentile function name, inputs (age in months? sex?), and outputs.
- **Change Spec (D5 default):** on weight/height/age input in the assessment modal, call the **existing** classification logic (expose to JS if it is PHP-only by JSON-encoding the reference table already in the file) and auto-select the Nutritional Status and Risk Level dropdowns; staff may still override, but show a warning badge if the override disagrees with the computed value.
- **Must NOT:** invent new cut-off values; replace WHO percentile tables with BMI formulas.
- **Acceptance:** entering a weight below P3 for age auto-selects the severe/critical status; `php -l` passes.

### Task 2.3 — Pre-Vaccination Checklist — *not blocked*
- **Files:** `modules/immunization/vaccination_tracking.php` (+ read-only check of `vaccine_inventory.php`)
- **Verify First:** find the record/administer modal and its submit handler (`grep -n "Modal\|submit\|batch\|lot\|expir" vaccination_tracking.php | head -40`). Find how batches are listed and whether expiry/quantity are available.
- **Change Spec:**
  1. Add 3 required checkboxes before the submit button: `Identity & age verified against DOH EPI schedule`, `Pre-vaccination screening passed (Temp < 38.0 °C, weight recorded, no contraindications)`, `Parent/guardian informed consent obtained`.
  2. JS submit guard: block with `ModalSystem.toast.warning(...)` (verify that method exists; else use the file's existing toast/alert pattern) if any unchecked.
  3. Batch dropdown: only batches with `quantity > 0` and `expiry_date >= today` (use real column names found in step 1); show expired ones as `disabled — Expired`.
  4. Server-side re-check of batch validity in the save handler if feasible; else report.
- **Must NOT:** change dose schedule logic; add DB columns to store checkbox values (C.0) — they are a UI gate only unless the user asks.
- **Acceptance:** submit blocked when any box unchecked; expired batch not selectable; `php -l` passes.

---

## 🦠 PART 3 — Health Surveillance (`modules/surveillence/`)

### Task 3.1 — Link Cases to Registered Patients + PIDSR Checklist — *not blocked* (barangay part → D1)
- **File:** `modules/surveillence/case_reports.php`
- **Verify First:** find the "Report New Case" modal fields (`grep -n "patient_name\|age\|gender\|barangay\|contact" case_reports.php | head -40`); confirm `app/Models/Patient.php` exists and its fetch method name; check `surveillance_cases` columns in `database/migrations/2026_07_30_create_surveillance_tables.sql` — is there a `patient_id` column?
- **Change Spec:**
  1. Add a searchable patient `<select>` (plain `<select>` + existing search pattern if one exists in the codebase; no new library) populated from the Patient model. On select, auto-fill name, age, gender, address, barangay, contact. Keep manual entry possible for non-registered cases.
  2. If `patient_id` column exists → save it. If not → **do not add it** (C.0); report that linkage is UI-autofill only.
  3. Add 2 required checkboxes: `Clinical case definition met (DOH PIDSR)`, `Onset date & barangay verified`, with a submit guard.
  4. Barangay selector → use the shared partial from 0.1(c) once D1 is decided.
- **Acceptance:** selecting a patient fills fields; submit blocked without checkboxes; `php -l` passes.

### Task 3.2 — Evidence-Based Outbreak Detection
**Goal:** *"How did the system know if it's gonna outbreak now? Is there a proof?"*
- **Files:** `app/services/AlertService.php`, `modules/surveillence/outbreak_command.php`, `modules/surveillence/mapping.php`
- **Verify First (mandatory, report before editing):**
  1. Read `AlertService.php` fully (364 lines). Document: what `syncThresholdBreaches()` computes (window length, mean, SD, multipliers, floors), what `getActiveAlerts()` returns (array keys), and where `$outbreakThreshold` is used.
  2. `grep -rn "trackedDiseases\|getActiveAlerts\|syncThresholdBreaches" --include=*.php .` → all callers.

#### 3.2(1) NCDs out of outbreak tracking — *not blocked*
- Remove `'Hypertension'` and `'Diabetes Mellitus'` from `$trackedDiseases`. Final list = existing communicable entries ∪ {`Dengue`, `Measles`, `Leptospirosis`, `Acute Gastroenteritis`, `Influenza`, `Tuberculosis`, `COVID-19`} — but **only add a disease name if it matches the disease naming already used in `surveillance_cases` / case_reports dropdown** (check exact spelling; report mismatches).
- **Acceptance:** `grep -n "Hypertension\|Diabetes" app/services/AlertService.php` → 0 within `$trackedDiseases`.

#### 3.2(2) Statistical threshold — partially **BLOCKED by D9**
- Remove the `Settings::get('modules.surveillance.outbreak_threshold', 10)` override from `getActiveAlerts()` so the computed baseline is used. Document the formula **as it exists** in code. Only add `max(3, round(μ+2σ))` floor / Measles ≥1 rule per D9.
- Reference formula (for UI text, must match code):
  - μ = mean of previous 12 weekly counts; σ = sample SD (n−1) of those counts
  - Watch = μ + 1σ; Outbreak = μ + 2σ
  - If code uses different values, the **UI text must describe the code**, not this reference.

#### 3.2(3) Proof fields + evidence line-list — *not blocked*
- In `getActiveAlerts()`, add to each alert: `mean_12wk`, `sd_12wk`, `threshold`, `current_cases`, `formula_used` (string built from actual numbers), `evidence_cases` (rows from `surveillance_cases` for that disease + area + current window: `case_code, patient_name, age, gender, barangay, onset_date, symptoms, status` — verify column names first; omit missing ones). Limit `evidence_cases` to 100 rows.
- `outbreak_command.php`:
  1. Methodology banner at top of Active Alerts tab describing the **implemented** formula.
  2. "Cases vs Threshold" cell: add a second line `12-wk baseline: μ = x.xx, σ = x.xx · Formula: μ + 2σ`.
  3. `viewAlertDetails(alert)` modal: add (a) Math Proof card (μ, σ, formula, threshold, current cases) and (b) Case Line-List table. Escape all values.
- **Must NOT:** change how cases are counted; fabricate sample cases; change `mapping.php` clustering math.
- **Acceptance:** each alert JSON includes the 6 new keys; modal shows them; `php -l` passes on both files.

#### 3.2(4) City-wide wording — *not blocked*
- `outbreak_command.php` ~L201: `All District 1 zones are within…` → `All Caloocan City zones are within…`; ~L253: `…across Caloocan District 1 Zones.` → `…across all Caloocan City zones (North & South).` Check `mapping.php` for the same phrase (`grep -n "District 1" modules/surveillence/mapping.php`) and apply identical wording.
- **Acceptance:** `grep -n "District 1 zones\|District 1 Zones" modules/surveillence/` → 0.

---

## 📋 PART 4 — Sanitation Permits (`modules/sanitation/`)

### Task 4.1 — Requirements Before Processing — *not blocked*
- **File:** `modules/sanitation/permit_applications.php`
- **Verify First:** `grep -n "permit_business_type\|filterType\|renderRequirementsChecklist\|req-doc-checkbox\|To Follow / Pending\|newPermitForm" permit_applications.php`; read `renderRequirementsChecklist` fully; check existing records' `business_type` values (if a seed/migration lists them) so removing options doesn't orphan data.
- **Change Spec:**
  1. In `#permit_business_type` and `#filterType`, remove `Construction Site`, `Bank / Financial Institution`, `Agricultural`, generic `Office/Commercial` **only if present** (match exact option text). Keep all other existing options; add missing PD 856 types from this list only if absent: Food Establishment / Restaurant, Bakery, Water Refilling Station, Market / Supermarket / Abattoir, Beauty Parlor / Salon / Barbershop, Spa / Massage Clinic, Hotel / Lodging, Medical / Dental Clinic / Laboratory, Pharmacy, Funeral Parlor, Recreational Facility, Industrial Establishment. Ensure `renderRequirementsChecklist` has a requirement set for every remaining type (reuse closest existing set; report which ones you mapped).
  2. Existing records with removed types must still display (fallback label) — do not hide them from the table/filter "All".
  3. Remove default `checked` from requirement checkboxes.
  4. Remove the `To Follow / Pending` option and the dependent branch (~L1115) **after** reading what that branch does; report its prior behavior.
  5. Add submit guard in `#newPermitForm` handler:
     ```javascript
     const uncheckedReqs = document.querySelectorAll('#permit_requirements_list .req-doc-checkbox:not(:checked)');
     if (uncheckedReqs.length > 0) {
         ModalSystem.toast.warning('All mandatory sanitation requirements must be verified before processing the application.');
         return;
     }
     ```
     (verify `#permit_requirements_list` is the real container ID and `ModalSystem.toast.warning` exists; adapt to real names.)
  6. Same guard before `openAssignInspectorModal` proceeds, if requirement status is available at that point.
- **Acceptance:** submitting with any unchecked requirement is blocked; `grep -n "To Follow / Pending" permit_applications.php` → 0; `php -l` passes.

### Task 4.2 — Passed Inspection Before Permit — **BLOCKED by D4**
- **Files:** `modules/sanitation/inspections.php`, `modules/sanitation/permit_records.php`, related API(s)
- **Verify First:** trace the current flow: where does an application become `Approved/Issued`? (`grep -rn "Approved\|Issued\|approve" modules/sanitation/ api/ | grep -i permit | head -30`). Document the state machine you find.
- **Change Spec (after D4):** issuance/approval is allowed only when the latest inspection for that application meets the D4 rule; enforce server-side; disable/hide approve buttons otherwise with a tooltip stating the reason. Auto-transition only if the user confirms in D4.
- **Acceptance:** cannot approve without passing inspection (API-level); `php -l` passes.

---

## 🚰 PART 5 — Wastewater & Septic Services (`modules/services/`)

**Context (for wording only; do not cite laws beyond these):** PD 856 (Code on Sanitation, Ch. XVII), RA 9275 (Clean Water Act). The LGU regulates septic tanks, enforces the desludging cycle, dispatches LGU/accredited trucks, and issues an **Order of Payment** for the City Treasurer's Office (CTO). It does not collect payments or sell installations.

### Task 5.1 — Septic Registry PD 856 Checklist — *not blocked* (barangay part → D1)
- **File:** `modules/services/septic_tanks.php`
- **Verify First:** `grep -n "registerTankModal\|saveTankRegistration\|tank_zone\|tank_barangay" septic_tanks.php`.
- **Change Spec:** add 4 required checkboxes before the submit button (`policy_chamber_check` — multi-chamber watertight design, no bottomless cesspool; `policy_setback_check` — safe distance from water source verified **(label: "per PD 856 IRR" — do not state a meter value unless the user provides it)**; `policy_manhole_check` — accessible desludging manhole; `policy_clearance_check` — sanitary/plumbing clearance verified). Guard in `saveTankRegistration(event)`.
- **Must NOT:** modify `SepticTankPolicy.php`; store checkbox values in DB.
- **Acceptance:** save blocked unless all 4 checked; `php -l` passes; `tests/policies_test.php` still passes.

### Task 5.2 — Service Requests & Closed-Loop Maintenance — **BLOCKED by D7** (target page)
- **File:** page per D7 (default `services_management.php`)
- **Verify First:** list current service-type options (exact strings) in both request and maintenance dropdowns; find the code path that marks maintenance `completed` and check whether it already updates the tank's `last_maintenance`/status (`grep -rn "last_maintenance" modules/services/ api/ app/`).
- **Change Spec:**
  1. Replace `New Tank Installation` and `CCTV Pipe Inspection` options (exact text) with LGU services: `Residential Desludging (LGU / Accredited Truck)`, `Commercial Septage Compliance Desludging`, `PD 856 Septic Tank Sanitary Inspection`, `Overflow / Sanitary Nuisance Complaint Investigation`, `Septage Transport & Disposal Manifest Verification`. Keep other existing options. Existing records with old types must still display.
  2. New Service Request: require selecting a registered tank (auto-fill owner, address, barangay, coordinates from existing tank data); add one required checkbox `Pre-service verification: tank registered, truck hose access confirmed, Order of Payment issued (if applicable)`.
  3. Closed loop: if completion does **not** already update the tank, add the update (`last_maintenance = today`, status `good` — verify the exact status vocabulary used by `SepticTankPolicy.php` first). If it already does, report "already implemented" and change nothing.
- **Acceptance:** old service types absent from new-request dropdowns; completing a maintenance updates the linked tank (state how verified); `php -l` passes; `tests/policies_test.php` passes.

### Task 5.3 — Providers Labels — *not blocked*
- **File:** `modules/services/providers.php`
- **Change Spec:** page subtitle → `LGU Sanitation Fleet & Accredited Desludging Providers (Caloocan City North & South)`. Labels only.
- **Acceptance:** `grep -n "LGU Sanitation Fleet" providers.php` → ≥1; `php -l` passes.

### Task 5.4 — `wastewater_billing.php` → Fee Schedule & Order of Payment (no gateways) — *not blocked* (fee amounts → D6)
- **Files:** `modules/services/wastewater_billing.php`, `config/fee_structure.json`, `includes/sidebar.php`
- **Verify First:** `grep -n "paymentModal\|filterMethod\|quote_auto_pay\|processPayment\|0\.06\|1\.06\|6%\|Tax\|Generate Quotation\|quotationModal\|Invoice ID\|defaultFees\|gcash\|maya\|landbank" wastewater_billing.php` → record all hits. Read `config/fee_structure.json` (50 lines). Find the API used to save quotes/payments and note fields (`tax`, `total_amount`, `status`).
- **Change Spec:**
  1. **Sidebar:** `<span>Billing</span>` (~L334) → `<span>Fee Schedule &amp; Order of Payment</span>`.
  2. **Header:** page title → `Fee Schedule & Order of Payment`; add info banner: "This module assesses regulatory wastewater/septage fees and issues an Order of Payment (OP). Payment collection and Official Receipt issuance are handled by the Caloocan City Treasurer's Office."
  3. **Remove gateways:** delete `#filterMethod` (and its `addEventListener` ~L2248 and any use in `filterInvoices`), `#quote_auto_pay` checkbox and its JS use (~L1826), the entire `#paymentModal` block and all `openModal('paymentModal')` / `processPayment()` callers and functions, and gateway images references (`gcash.png`, `maya.png`, `landbank.png`). Do not delete image files.
  4. **Remove 6% tax:** set tax to 0 in all JS math (`* 0.06`, `/ 1.06`) and remove "Tax" lines from quote UI, view/print templates (~L403, ~L748, ~L1219, ~L1328). For **existing** records that have a stored `tax`, display `total_amount` as stored (do not recompute history). Replace the ~L403 caption with `Fee amounts per LGU fee schedule (payable at the City Treasurer's Office)`.
  5. **Rename:** `Generate Quotation` → `Issue Order of Payment`; table headers → `OP No. | Applicant / Owner | Service | Assessed Fee | Validity Date | Treasury Status | Actions` (remove the `Payment` column cells in PHP **and** JS row templates — keep column count consistent).
  6. **Print OP:** replace the pay button with `Print Order of Payment` (`fa-print`) that opens the existing `#viewInvoiceModal` with title `Order of Payment` and a note "Present this slip to the City Treasurer's Office cashier."
  7. **Fees (D6):** only after D6 decided — replace `Installation (New Tank)`, `Pipe Inspection (CCTV)`, `Wastewater Treatment` in both `config/fee_structure.json` and `$defaultFees` (~L29–38) with the D6-approved list. Keep JSON keys/shape identical to the existing file format (verify shape first; the v1 sample may not match it).
- **Must NOT:** delete existing invoice records or change their status values; remove fee management modals (`#feeStructureModal`, `#addFeeModal`, `#editFeeModal`); delete image files.
- **Acceptance:**
  - `grep -n "paymentModal\|filterMethod\|quote_auto_pay\|processPayment\|0\.06\|1\.06\|GCash\|Maya\|Landbank" modules/services/wastewater_billing.php` → 0
  - `grep -n "<span>Billing</span>" includes/sidebar.php` → 0
  - `php -l` passes; `python3 -m json.tool config/fee_structure.json` succeeds (if edited).

---

## G. 📌 P1 RECOMMENDED PROCESS REVISIONS (from `recommended_process_revisions.md`)

Execute **after** the Part task listed in **Depends on** (or in parallel if it does not conflict). Every task: `php -l` on touched files + report PASS/FAIL.

| Task | R# | Goal (one line) | Primary files | Depends on |
| :--- | :---: | :--- | :--- | :--- |
| **G.1** | R1 | Walk-in + scheduled → same triage queue; check-in before consult | `appointments.php`, `api/triage-queue.php`, `triage.php` | 1.2(3) |
| **G.2** | R2 | Visit history read-only table assembled from visits (no manual "Step 5") | `medical_records.php`, related API/JS | 1.1 (label) |
| **G.3** | R4 | Critical assessment → emergency referral shortcut | `triage.php`, `referrals.php`, guards | 1.3 |
| **G.4** | R7 | Slot/duty-based doctor booking (no Not-Available button) | `DoctorScheduleService.php` (new), `appointments.php`, `triage.php`, appointment API | 1.2(1), 1.2(2) |
| **G.5** | R8 | Immunization & nutrition parallel — remove UX implying nutrition-before-vaccine sequence | `includes/sidebar.php`, immunization module copy/flow guards | 2.1, 2.3 |
| **G.6** | R11 | On consult save, if reportable diagnosis → draft `case_reports` row linked to patient | consultations API/model, `case_reports.php`, disease list (AlertService) | 3.1 |
| **G.7** | R14 | Sanitation OP + record Treasury OR no/date; gate release on `HealthPolicy::requireOfficialReceiptBeforeRelease()` | `permit_applications.php`, `permit_records.php`, reuse wastewater OP print pattern | 0.3 |
| **G.8** | R15 | Allow save **Incomplete**; block **Assign Inspector** until requirements 100% | `permit_applications.php` (PHP + JS) | 4.1 (adjust gate placement) |
| **G.9** | R18 | Move PD 856 structural checkboxes from tank **registration** to **inspection** completion | `septic_tanks.php`, inspection/service form | 5.1 |
| **G.10** | R19 | Due/overdue desludging list + printable notice | `septic_tanks.php` or new panel, `SepticTankPolicy.php` | 5.2 |
| **G.11** | R21 | User-type-per-step matrix (documentation table in repo + optional `docs/USER_TYPE_PROCESS_MATRIX.md`) | `docs/USER_TYPE_PROCESS_MATRIX.md`, cite Task 0.2 when D2 decided | D2 optional |
| **G.12** | R22 | Handoff queues: assessed→consult, complete app→inspector, paid OP→dispatch | `consultations.php` pattern extended per module | 1.4, G.7 |

### G.* — Shared rules
1. **R3 / R5:** When implementing nurse-close or refill logic, read **`HealthPolicy::nurseMidwifeServices()`**, **`refillConsultValidityDays()`**, **`refillMaxSupplyDays()`** — do not hardcode.
2. **R14 / R16:** Sanitary Order compliance defaults from **`HealthPolicy::defaultCompliancePeriodDays()`** etc.
3. **No new DB tables/columns** (C.0) unless the user changes C.0.
4. Cite **research basis** in code comments only where non-obvious (link `docs/RESEARCH_BASIS_LOCAL_POLICIES.md`).

---

## F. ✅ FINAL VERIFICATION & REPORT TEMPLATE

### F.1 Commands (run all; paste outputs in report)
```bash
cd /opt/lampp/htdocs/capstone
git status --short
git diff --name-only | grep '\.php$' | xargs -I{} /opt/lampp/bin/php -l {}
grep -rn "GCash\|processPaymentModal\|paymentModal\|filterMethod" modules/sanitation/permit_applications.php modules/services/wastewater_billing.php
grep -rn "In QC\|South Sanitation Depot\|Central Health Center" modules/ pages/
grep -rn "requestDoctorNotAvailable\|markDoctorNotAvailableModal" modules/
grep -n "Hypertension\|Diabetes" app/services/AlertService.php
grep -n "healthservices/\|immunization/\|<span>Billing" includes/sidebar.php
/opt/lampp/bin/php tests/policies_test.php
```
Expected: all lint "No syntax errors"; every grep above returns 0 lines except the sidebar order check (which must show the target order) and the policies test (must pass).

### F.2 Report Format (use exactly this structure after each Part and at the end)
```
## Report — Part X
### Completed
- Task X.Y: <one line> — files: <list> — acceptance: PASS (<commands run>)
### Blocked (needs user decision)
- Task X.Y — waiting on D# — <what exactly is needed>
### Conflicts / Anchors not found
- <file>: expected `<anchor>`, found <what>
### Placeholders inserted (TODO(PLACEHOLDER))
- <file:line> — <what data is missing>
### Not verified
- <e.g. not browser-tested; server-side guard not added because …>
### Side effects / Callers updated
- <function removed> → callers removed in <files>
```

> **Reminder to the agent:** If you are unsure, **ask**. A paused task is acceptable; a guessed, hallucinated, or silently-assumed change is not.
