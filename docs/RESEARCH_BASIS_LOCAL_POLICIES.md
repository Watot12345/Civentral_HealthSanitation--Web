# Research Basis for Local Health & Sanitation Policy Defaults

> **Purpose:** The capstone system is an **internal LGU tool**. Citizens never log in. Several workflows depend on rules that are normally set by the **City Health Office (CHO)** / licensing staff, not by software defaults alone.
>
> **Project stance (manuscript):** All values below are **research-based defaults** drawn from national laws and issuances. They are **configurable** in **Management → Settings → Health Policies** (`HealthPolicy.php` + `system_settings`). They should be **validated with Caloocan CHO** before defense; until then, cite this document and the Settings screen as the stated assumption.

---

## How settings map to recommendations

| Setting key | Revision | Admin UI label |
| :--- | :---: | :--- |
| `modules.health_center.nurse_midwife_services` | R3 | Services a Nurse / Midwife May Complete Without a Doctor |
| `modules.health_center.refill_consult_validity_days` | R5 | Refill Consult Validity (days) |
| `modules.health_center.refill_max_supply_days` | R5 | Max Supply per Refill (days) |
| `modules.health_center.session_*`, `default_duty_days`, `slots_per_session` | R7 | Sessions, duty days, slots |
| `config/doctor_schedules.json` | R7 | Per-doctor duty overrides (by `employee_id`) |
| `modules.sanitation.require_or_before_release` | R14 | Require Treasury OR before permit release |
| `modules.sanitation.inspection_timing` | R14 | Post- vs pre-issuance inspection |
| `modules.sanitation.sanitary_order_service_hours` | R16 | Serve report / Sanitary Order within (hours) |
| `modules.sanitation.default_compliance_period_days` | R16 | Default compliance period (days) |
| `modules.sanitation.compliance_period_calendar_days` | R16 | Count weekends & holidays |
| `modules.sanitation.max_sanitary_orders` | R16 | Sanitary Orders before revocation |

**Code entry point:** `app/helpers/HealthPolicy.php` (must stay in sync with `SettingsService::$defaultSeedValues`).

---

## R3 — Nurse / midwife services without physician consult

**Default:** Prenatal Care, Postnatal Care, Immunization, Family Planning, Blood Pressure Monitoring, Nutrition Counseling (comma-separated list).

**Sources (research):**

- **RA 7392** (Midwifery Act) — scope of midwifery practice including prenatal/postnatal care and related primary care functions when authorized.
- **RA 9173**, **Sec. 28** (Philippine Nursing Act) — independent nursing functions and community health nursing.
- **DOH Administrative Order No. 2012-0029** (PhilPEN) — package of essential NCD services (BP monitoring, risk assessment, follow-up) deliverable at primary care with physician referral when uncontrolled.

**Assumption:** Abnormal findings, new diagnoses requiring prescription changes, and complicated cases are still **referred to a physician**. The list is editable by Admin after CHO confirms which services their nurses/midwives close locally.

---

## R5 — Maintenance medicine refills

**Defaults:** Consultation valid for refills **90 days**; max **30 days** supply per refill event.

**Sources (research):**

- **DOH AO 2012-0029 (PhilPEN)** — stable hypertension/diabetes patients are followed up on a **1–3 month** cycle; newly started or uncontrolled patients require more frequent physician review.

**Assumption:** 90 days is the **upper bound** of the PhilPEN follow-up window for stable patients, used as a conservative system default until the health center states their exact interval (often monthly at barangay health station level).

---

## R7 — Doctor duty sessions and appointment slots

**Defaults:**

| Parameter | Value | Basis |
| :--- | :--- | :--- |
| Morning session | 08:00–12:00 | CSC MC No. 21 s. 1991 / Omnibus Rules on Book V of EO 292 (typical LGU office hours) |
| Afternoon session | 13:00–17:00 | Same |
| Default duty days | Mon–Fri | Same |
| Slots per session | **8** | 4-hour session ÷ **30 min** consultation duration (`modules.health_center.consultation_duration`) |

**Per-doctor overrides:** `config/doctor_schedules.json`, keyed by `employee_id` (seed examples: `HMP-0001`, `HMP-0003`). File is marked `"_placeholder": true` until CHO provides real rosters.

**Assumption:** Slot counting uses existing appointment records; telemedicine and walk-ins may use separate queues (see R1 in `recommended_process_revisions.md`).

---

## R14 — Sanitary permit payment proof and inspection timing

**Defaults:**

- `require_or_before_release` = **true** — permit issuance blocked until Treasury **Official Receipt (OR)** number and date are recorded (no payment gateway in-system).
- `inspection_timing` = **`post_issuance`**.

**Sources (research):**

- **ARTA-DTI-DILG-DICT Joint Memorandum Circular No. 01, Series of 2021** — streamlines business permits: **one-time assessment and payment**; **inspections conducted after issuance**; violations are grounds for suspension/revocation (not necessarily a pre-issuance gate).

**Assumption:** Many LGUs still require OR presentation before releasing the physical sanitary permit even when inspection is post-issuance; the checkbox allows CHO to turn off OR gating if their local one-stop shop process differs. **Confirm with sanitation/licensing staff.**

---

## R16 — Failed inspection / Sanitary Order compliance

**Defaults:**

| Parameter | Value | Basis |
| :--- | :--- | :--- |
| Serve report / order within | **48 hours** | PD 856 IRR, Chapter III (Food Establishments) — inspection report served promptly |
| Default compliance period | **15 days** | PD 856 IRR — health officer sets a **reasonable period** to correct defects (no fixed national day count) |
| Calendar days incl. weekends/holidays | **true** | PD 856 IRR — period runs inclusive of Saturdays, Sundays, and holidays |
| Max Sanitary Orders before revocation track | **2** | PD 856 IRR — second order before recommendation to revoke |

**Assumption:** **15 days** is a **starting value** pre-filled on Sanitary Orders; inspectors may change it per case after CHO confirms local practice (7, 15, or 30 days are common LGU choices).

---

## Validation checklist (bring to CHO)

Use **`docs/CHO_POLICY_VALIDATION_INTERVIEW_SHEET.md`** when interviewing the health center. Record answers by updating **Settings → Health Policies** and `config/doctor_schedules.json`; note the validation date in your manuscript assumptions section.

---

## Related documents

- `recommended_process_revisions.md` — full R1–R23 list with feasibility and priority
- `HEALTH_CENTER_PROCESS_REVISION_PLAN.md` — Section G (P1 implementation tasks for agents)
- `PANEL_REVISIONS.md` — panel comments traceability (if present)
