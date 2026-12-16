# Final Capstone Defense Pitch & Revision Review Guide
**Project:** Civentral — LGU Government Service Management System (GSMS): **Health & Sanitation Management Module**  
**Live Deployment:** `https://healthsanitation.civentral.tech`  
**Verification Status:** 9/9 Automated Test Suites Passed (**378/378 Assertions**) | 0 PHP Syntax Errors

---

## 1. 30-Second Elevator Pitch (Opening Hook)

> *"Good morning/afternoon, Honorable Panelists. We present the **Health & Sanitation Management Module** of **Civentral**, an LGU Government Service Management System designed specifically for **Public Health Centers, Environmental Sanitation Units, and Disease Surveillance Officers**. Instead of relying on disconnected paper logbooks, manual outbreak counting, and hospital-style workflows that don't fit barangay/city health centers, our system unifies **Primary Care Operations**, **Immunization & Nutrition**, **Sanitation & Septic Compliance**, and **Automated Epidemiological Surveillance**—helping LGU staff serve citizens faster, safer, and with real-time early warning."*

---

## 2. 2-Minute Full Defense Opening Statement

> *"Public health centers operate with high citizen volume and limited resources. Before this system, health center staff had to re-encode patient details across paper logbooks, doctors lacked structured duty-slot visibility, sanitary permits and septic compliance were tracked manually, and contagious diseases like Dengue or Measles were only noticed after cases had already spread.*
>
> *Following the panel's revisions, we strictly aligned our system to **real Philippine LGU and Public Health Center standards**—not a tertiary hospital:*
> 1. *In **Health Center Services**, we replaced hospital ER triage with **Patient Assessment & Intake** (vital signs, priority lanes for Senior/PWD/Pregnant patients, doctor duty-slot scheduling, longitudinal Patient EHR/ITR history, and outbound hospital referrals).*
> 2. *In **Immunization & Nutrition**, we track child vaccination schedules, defaulters, and WHO-aligned nutrition assessments.*
> 3. *In **Sanitation & Wastewater**, we enforce PD 856 regulated business types, 3-to-5 year septic tank compliance policies, public QR sanitary permit verification, and **decoupled Treasury Order of Payment / Webhook integration**—so the Health Department never handles physical cash.*
> 4. *In **Health Surveillance**, doctor consultations with notifiable diagnoses **automatically feed** into our surveillance pipeline alongside manual field reports—flowing from **Case Reports → Location-Based GIS Mapping & 14-Day Clustering → Automated 12-Week Outbreak Early Warning (DOH PIDSR C-SUM Mean + 2 SD)**.*
>
> *Finally, we backed our business rules and bug fixes with **9 automated test suites totaling 378 passing assertions** so every policy guard, role permission, and surveillance algorithm is verified."*

---

## 3. Module-by-Module Demo Script (What to Say While Clicking)

### A. Health Center Services (Primary Care / Public Health Center)
- **What to show:** Health Center Director Dashboard → **Patient Assessment** → **Appointments** → **Consultations** → **Medical Records (EHR)**.
- **What to say:**
  > *"Because a public health center is a primary care facility with limited resources—not a hospital ER—we use **Patient Assessment** for vital signs intake, priority-lane screening (Senior/PWD/Pregnant/Urgent referrals), and doctor queue assignment. Doctors can only be booked into active duty schedules, and every visit builds a single longitudinal Individual Treatment Record (ITR)."*

### B. Health Surveillance (The 3-Step Pipeline: Input → Map → Alarm)
- **Step 1 — Case Reports** (*"Who is sick & with what?"*):
  > *"Case Reports collects notifiable diseases from two sources: **automated bridging** whenever a doctor saves a notifiable diagnosis in Consultations, plus **manual intake** for external clinic or field reports."*
- **Step 2 — Mapping & Clustering** (*"Where is it spreading?"*):
  > *"Mapping & Clustering plots active cases on a **location-based GIS map** centered dynamically on the staff's area or active cases. Using a streamlined Layers menu, officers can toggle **Case Points**, **14-Day Outbreak Clusters** (≥3 same-disease cases in the same barangay within 14 days), **Attack Rate**, and **Heatmap**, plus scrub across the 6-month timeline."*
- **Step 3 — Outbreak Surveillance** (*"Is this normal or an outbreak?"*):
  > *"Outbreak Surveillance is our early warning engine. It compares current weekly counts against the **past 12-week moving baseline** using the **DOH PIDSR C-SUM formula** ($\text{Alert Threshold} = \max(3, \text{round}(\mu_{12w} + 2\sigma_{12w}))$) to classify zones into Normal, Watch ($\mu + 1\sigma$), Outbreak Alert ($\mu + 2\sigma$), or Epidemic ($\mu + 3\sigma$)."*

### C. Sanitation Permits, Wastewater & Microservices Integration
- **What to show:** Permit Applications / Certificate / Public QR Verify (`verify_permit.php`) + Wastewater Septic Tank Compliance.
- **What to say:**
  > *"We strictly separate duties: the Health Office evaluates sanitation compliance and issues an Order of Payment, while the **Central Treasury** handles payment and notifies our system via webhook. Citizens and inspectors can publicly scan or verify sanitary permits without logging in, and BPLO can query our `clearance_status` API before issuing a Mayor's Permit."*

---

## 4. Panelist Q&A Cheat Sheet (Tough Questions & Strong Answers)

| Panelist Question | Confident, Accurate Answer |
|---|---|
| **"This seems to help staff more than citizens. How does it help the community?"** | *"This web module is intentionally scoped as the **LGU Back-Office Operational System** (with REST APIs for the separate Citizen Portal/Mobile App and public QR permit verification). By removing paper bottlenecks, enforcing real doctor schedules, and automating disease surveillance on the staff side, citizens directly get **shorter queues, safer inspected food establishments, timely child vaccines, and faster outbreak response**."* |
| **"Why did you remove Triage and rename it to Patient Assessment?"** | *"Per public health center realities, Barangay/City Health Centers do not have hospital ER resuscitation units. **Patient Assessment** accurately reflects primary-care vital signs intake, priority-lane screening (Senior/PWD/Pregnant), and immediate referral to district hospitals for emergencies."* |
| **"How do you prevent non-infectious diseases like Hypertension from triggering outbreak alerts?"** | *"Our `SurveillanceService::classifyDiagnosis()` uses **strict word-boundary matching** limited exclusively to DOH-tracked communicable diseases (Dengue, Measles, Leptospirosis, AGE, Influenza, TB, COVID-19). NCDs like Hypertension and Diabetes are excluded, and we have automated unit tests proving words like `'dosage'` or `'stage'` never false-trigger `'AGE'`."* |
| **"Why is the GIS map generalized instead of locked to one city border?"** | *"We removed hardcoded enclave border polygons and camera locks so the GIS map dynamically centers on the **staff/user's GPS location** (via browser Geolocation) or fits active surveillance cases—making the system reusable across any LGU health jurisdiction."* |
| **"How do you prove your business rules and security guards actually work?"** | *"We built a unified automated test runner (`php tests/run_all.php`) with **9 test suites and 378 assertions** covering RBAC, doctor schedules, appointment validation, septic tank policies, sanitation/wastewater rules, disease classification, 14-day spatial clustering, and auth redirects."* |

---

## 5. Summary of Recent Code Changes You Made (For Your Own Review)

### A. Public Health Center Alignment (`Patient Assessment` vs `Triage`)
- `pages/dashboard.php` & `app/services/DashboardService.php`: Replaced `Triage Visits` / `Patients Triaged` / `Triage & Vital Signs` with **Patient Assessments** / **Patients Assessed**; replaced hardcoded hospital ER right panel (`Emergency Priority 1 — Resuscitation`, `125 Active Today`) with a live-data **Patient Assessment & Queue** panel.
- `app/services/AiAnalyticsService.php`: Updated Health Center AI chart labels, module shares, and insights from `triage` to `patient assessment`.
- `includes/reports/generate_form.php`, `modules/healthservices/medical_records.php`, `modules/healthservices/consultations.php`: Aligned report options, EHR tabs, and nurse notices to **Patient Assessment**.

### B. Health Surveillance Cleanup & Location-Based GIS
- `modules/surveillence/outbreak_command.php`: Removed the static read-only `DOH PIDSR C-SUM Anomaly Detection Methodology` banner (so you can explain it naturally during defense) and generalized jurisdiction labels.
- `modules/surveillence/mapping.php`:
  - Removed hardcoded `Whole City / South / North` switcher buttons, Caloocan border polygons, and `maxBounds` camera lock.
  - Added browser geolocation (**My Location** + MapLibre `GeolocateControl`) and generalized headers/legend.
  - Consolidated cluttered map filter checkboxes into a clean **4-group toolbar** with a **Layers (`3`) ▾** dropdown.
  - Fixed **Time Slider off-by-one bug** (`max="6"`, `0..5` = all 6 months including current month, `6` = All Months) and synced `layer-heatmap` filtering with `layer-points`.

### C. TDD Bug Fixes & Automated Verification (`9/9 Suites | 378 Assertions`)
- `app/services/SurveillanceService.php`:
  - Fixed substring false positives in `classifyDiagnosis()` (strict `\b...\b` word boundaries) and excluded NCDs (`Hypertension`, `Diabetes`) from infectious disease surveillance.
  - Implemented deterministic 14-day rolling spatial cluster detection in `detectSpatialClusters(array $cases)` and merged it with `AlertService` in `detectClusters()`.
- `tests/surveillance_mapping_clustering_test.php`: Added 20 TDD assertions verifying disease classification, 14-day clustering thresholds, time slider bounds, heatmap sync, and streamlined UI controls.
- `app/Middleware/AuthorizationMiddleware.php` & `tests/rbac_and_process_test.php`: Fixed unauthenticated redirect bug caught on live production (`case_reports.php` now redirects directly to `/login.php` instead of double-redirecting via `/pages/dashboard.php`, and returns `401` JSON for unauthenticated API calls).

### D. Git & Production Status
- **Commits on `main`:** `c8d16d8` (capstone milestone + TDD surveillance suite) and `2759aae` (unauthenticated department guard redirect fix).
- **Live Site Smoke-Tested:** `https://healthsanitation.civentral.tech` verified (`/` `200`, `/login.php` `200`, `/.env` `404`, `/api/v1/clearance_status.php` valid JSON).
