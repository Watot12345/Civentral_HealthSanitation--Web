# Recommended Process Revisions: Why, Purpose, Feasibility & Benefit

> [!NOTE]
> **Scope:** This system is an **internal LGU tool**, and citizens never log in. So "citizen benefit" here always means an **indirect** benefit: shorter waits, fewer trips, safer care, faster permits, or a problem caught earlier.
>
> **Feasibility ratings** come from what was checked in the codebase at commit `5b799b0` (updated for policy settings at later commits):
> - 🟢 **Easy**: UI or wiring change; the data already exists
> - 🟡 **Medium**: new logic, but uses existing tables and files
> - 🔴 **Hard**: needs data that doesn't exist yet, or deep changes across modules
>
> **Priority levels:**
> - **P1**: the panel will likely ask about it; do it first
> - **P2**: strengthens the system
> - **P3**: nice to have if there's time
>
> **Local policies (R3, R5, R7, R14, R16):** Defaults are **research-based** and configurable — see `docs/RESEARCH_BASIS_LOCAL_POLICIES.md` and **Settings → Health Policies**. Do not present defaults as confirmed Caloocan CHO rules until validated (`docs/CHO_POLICY_VALIDATION_INTERVIEW_SHEET.md`).

---

## Module 1: Health Center Services

### R1. Walk-in and scheduled patients go into one Nurse Assessment queue

| | |
| :--- | :--- |
| **Problem** | The flow shows Appointments as "Step 2" after registration. In reality, walk-ins and booked patients are two separate ways in. |
| **Purpose** | Every patient, booked or walk-in, passes through nurse assessment before seeing the doctor. |
| **Feasibility** | 🟢 **Easy.** `appointments.php` check-in → `api/triage-queue.php`; `triage.php` holds the queue. |
| **Staff benefit** | One queue for nurses. Booked patients can't skip vital signs. |
| **Citizen benefit** | Fair order; every patient gets vital signs checked. |
| **Priority** | **P1** |

### R2. Visit history is built automatically, not entered by staff

| | |
| :--- | :--- |
| **Problem** | Medical Records is listed as a manual step. |
| **Purpose** | Assemble history from assessments, consultations, prescriptions, referrals (panel: visit history, not a separate encoding step). |
| **Feasibility** | 🟢 **Easy.** `medical_records.php` / API timeline — display as table. |
| **Staff benefit** | No duplicate encoding. |
| **Citizen benefit** | Doctors see past illnesses and allergies. |
| **Priority** | **P1** |

### R3. Nurse/midwife services don't require a doctor consultation

| | |
| :--- | :--- |
| **Problem** | Flow forces every patient to a doctor. |
| **Purpose** | Match real division of work at primary care. |
| **Feasibility** | 🟡 **Medium.** Assessment outcome + guards in consultations. **Policy list:** `HealthPolicy::nurseMidwifeServices()`. |
| **Staff benefit** | Doctors not flooded with routine visits. |
| **Citizen benefit** | Shorter waits when no doctor on duty. |
| **Priority** | **P2** |

### R4. Emergency referral straight from assessment

| | |
| :--- | :--- |
| **Problem** | Strict consultation-before-referral delays critical patients. |
| **Purpose** | Critical/Emergency → refer immediately with audit trail. |
| **Feasibility** | 🟢 **Easy.** Critical shortcut on triage/referrals. |
| **Staff benefit** | Clear protocol. |
| **Citizen benefit** | **Life-saving** — no doctor slot wait in emergency. |
| **Priority** | **P1** |

### R5. Maintenance medicine refills linked to a recent consultation

| | |
| :--- | :--- |
| **Problem** | Consultation required before every prescription blocks refills. |
| **Purpose** | Refill if consult within configured days (`HealthPolicy::refillConsultValidityDays()`). |
| **Feasibility** | 🟡 **Medium.** |
| **Staff benefit** | No fake consults for refills. |
| **Citizen benefit** | Fewer trips for chronic patients. |
| **Priority** | **P2** |

### R6. A prescription takes medicine out of the health center's stock

| | |
| :--- | :--- |
| **Problem** | Prescription without stock link is incomplete. |
| **Purpose** | Accurate formulary count and low-stock warnings. |
| **Feasibility** | 🟡 **Medium (verified).** Inventory exists via `api/drugs.php` / `medicine_inventory.json` on `prescriptions.php` — wire deduction on dispense. |
| **Staff benefit** | Less manual stock-taking. |
| **Citizen benefit** | Fewer "out of stock" return visits. |
| **Priority** | **P3** |

### R7. Doctor availability based on duty schedule and slots (panel requirement)

| | |
| :--- | :--- |
| **Problem** | "Mark Doctor Not Available" rejected by panel. |
| **Purpose** | Book only into real duty days and open slots. |
| **Feasibility** | 🟡 **Medium.** `HealthPolicy::sessions()`, `config/doctor_schedules.json`, appointment counts. |
| **Staff benefit** | No double-booking; visible capacity. |
| **Citizen benefit** | No wasted trips on non-duty days. |
| **Priority** | **P1** |

---

## Module 2: Immunization & Nutrition

### R8. Treat immunization and nutrition as two parallel programs sharing one child registry

| | |
| :--- | :--- |
| **Problem** | Nutrition required before every vaccination. |
| **Purpose** | Match DOH programs; pre-vaccination screening already captures weight/temp. |
| **Feasibility** | 🟢 **Easy.** Flow/docs/sidebar — no nutrition gate on every dose. |
| **Priority** | **P1** |

### R9. Recording a dose takes that vaccine out of inventory

| | |
| :--- | :--- |
| **Feasibility** | 🟡 **Medium.** `vaccine_inventory.php` — verify auto-deduct on dose save. |
| **Priority** | **P2** |

### R10. List of children due or overdue for vaccines

| | |
| :--- | :--- |
| **Feasibility** | 🟡 **Medium.** Birth date + DOH schedule + recorded doses. |
| **Citizen benefit** | **High** — outbreak prevention. |
| **Priority** | **P2** |

---

## Module 3: Health Surveillance

### R11. Auto-draft a case report from a consultation diagnosis

| | |
| :--- | :--- |
| **Feasibility** | 🟡 **Medium.** Match diagnosis to tracked diseases → draft case. |
| **Citizen benefit** | **High** — faster outbreak response. |
| **Priority** | **P1** |

### R12. Add a response step after an outbreak alert

| | |
| :--- | :--- |
| **Feasibility** | 🟢🟡 **Easy–Medium.** `surveillance_cluster_actions` migration exists. |
| **Priority** | **P2** |

### R13. Use DOH case classification (Suspect → Probable → Confirmed)

| | |
| :--- | :--- |
| **Priority** | **P3** |

---

## Module 4: Sanitation Permits

### R14. Order of Payment and receipt-number checkpoint (no payment gateway)

| | |
| :--- | :--- |
| **Feasibility** | 🟡 **Medium.** Reuse wastewater OP pattern; gate via `HealthPolicy::requireOfficialReceiptBeforeRelease()`. |
| **Priority** | **P1** |

### R15. Save incomplete applications; block inspector assignment instead

| | |
| :--- | :--- |
| **Feasibility** | 🟢 **Easy.** |
| **Priority** | **P1** |

### R16. Failed inspection → Notice of Violation → re-inspection loop

| | |
| :--- | :--- |
| **Feasibility** | 🟡 **Medium.** Defaults from `HealthPolicy` (compliance days, max orders). |
| **Priority** | **P2** |

### R17. Separate flow for annual renewals

| | |
| :--- | :--- |
| **Priority** | **P3** |

---

## Module 5: Wastewater Services

### R18. Move structural checklist from registration to inspection

| | |
| :--- | :--- |
| **Priority** | **P1** |

### R19. Proactive desludging due list and notices

| | |
| :--- | :--- |
| **Feasibility** | 🟢🟡 **Easy–Medium.** `SepticTankPolicy.php`. |
| **Priority** | **P1** |

---

## Cross-Cutting

### R20. Admin override with logged reason — **P2**

### R21. Table showing which user type does each step — **P1** (docs), **P2** (enforcement)

### R22. Each step's output becomes the next step's queue — **P1** (health center), **P2** (other modules)

### R23. Due & Overdue dashboard — **P3**

---

## Summary Table

| ID | Revision | Feasibility | Staff | Citizen | Priority |
| :--- | :--- | :---: | :---: | :---: | :---: |
| R1 | One assessment queue for walk-in and scheduled patients | 🟢 | ●●● | ●●○ | **P1** |
| R2 | Visit history auto-built as a table | 🟢 | ●●● | ●●○ | **P1** |
| R4 | Emergency referral from assessment | 🟢 | ●●○ | ●●● | **P1** |
| R7 | Schedule/slot-based doctor availability | 🟡 | ●●● | ●●● | **P1** |
| R8 | Immunization and nutrition as parallel programs | 🟢 | ●●○ | ●●○ | **P1** |
| R11 | Auto-draft case report from diagnosis | 🟡 | ●●● | ●●● | **P1** |
| R14 | Order of Payment + receipt checkpoint (sanitation) | 🟡 | ●●● | ●●○ | **P1** |
| R15 | Save incomplete; gate at inspector assignment | 🟢 | ●●● | ●●○ | **P1** |
| R18 | Structural checklist moved to inspection | 🟢 | ●●○ | ●●○ | **P1** |
| R19 | Proactive desludging due list | 🟢🟡 | ●●● | ●●● | **P1** |
| R21 | User-type-per-step table (documentation) | 🟢 | ●●○ | ●○○ | **P1** |
| R22 | Handoff queues (Health Center) | 🟡 | ●●● | ●●○ | **P1** |
| R3 | Nurse/midwife services skip doctor | 🟡 | ●●● | ●●● | P2 |
| R5 | Refill linked to recent consultation | 🟡 | ●●○ | ●●● | P2 |
| R9 | Vaccination deducts inventory | 🟡 | ●●○ | ●●○ | P2 |
| R10 | Vaccine due/overdue list | 🟡 | ●●● | ●●● | P2 |
| R12 | Outbreak response step | 🟢🟡 | ●●○ | ●●● | P2 |
| R16 | Failed inspection → notice → re-inspection | 🟡 | ●●○ | ●●○ | P2 |
| R20 | Admin override with logged reason | 🟡 | ●●● | ●●○ | P2 |
| R6 | Prescription deducts medicine stock | 🟡 | ●●○ | ●●○ | P3 |
| R13 | DOH Suspect/Probable/Confirmed statuses | 🟡 | ●○○ | ●○○ | P3 |
| R17 | Permit renewal flow | 🟡 | ●●○ | ●●○ | P3 |
| R23 | Due & Overdue dashboard | 🟡 | ●●● | ●●○ | P3 |

> [!IMPORTANT]
> **Local policy defaults are research-based**, not confirmed CHO rules. Validate with `docs/CHO_POLICY_VALIDATION_INTERVIEW_SHEET.md` and update Settings / `doctor_schedules.json`.

> [!TIP]
> **P1 items** reuse triage queue, `$pendingAssessments`, `SepticTankPolicy`, wastewater OP pattern, and `HealthPolicy` — realistic for a capstone timeline.

**Agent tasks for P1:** see **Section G** in `HEALTH_CENTER_PROCESS_REVISION_PLAN.md`.
