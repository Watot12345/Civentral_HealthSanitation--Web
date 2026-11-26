# CHO / Health Center Policy Validation Interview Sheet

**Project:** Web-Based Health & Sanitation MIS — Caloocan City (capstone)  
**Date of interview:** __________________  
**Respondent name & role:** __________________  
**Facility / division:** __________________  

> **Instructions:** Ask the questions below. Write the answer in the "Recorded answer" column. After the interview, update **Management → Settings → Health Policies** and `config/doctor_schedules.json` to match. In your manuscript, state: *"Local policy values were validated on [date] with [role/title]; until validation, research-based defaults in `docs/RESEARCH_BASIS_LOCAL_POLICIES.md` were used."*

---

## R3 — Nurse / midwife scope (no doctor required)

| # | Question | Research default | Recorded answer | Maps to setting |
| :---: | :--- | :--- | :--- | :--- |
| 1 | Which services can a **public health nurse or midwife complete alone** without a doctor consult? (Prenatal? FP? Immunization? BP monitoring?) | List in Settings (PhilPEN / Midwifery / Nursing Act basis) | | `modules.health_center.nurse_midwife_services` |
| 2 | When must a nurse **always refer** to a doctor? (e.g. high BP, danger signs, new prescription) | Abnormal vitals → doctor | | (process rule — document in SOP) |

---

## R5 — Maintenance medicine refills

| # | Question | Research default | Recorded answer | Maps to setting |
| :---: | :--- | :--- | :--- | :--- |
| 3 | For **stable** hypertension/diabetes patients, how long is a doctor consult valid for a **refill** without a new consult? (days/months) | 90 days | | `modules.health_center.refill_consult_validity_days` |
| 4 | Maximum **days' supply** dispensed per refill visit? | 30 days | | `modules.health_center.refill_max_supply_days` |

---

## R7 — Doctor duty & appointment capacity

| # | Question | Research default | Recorded answer | Maps to setting |
| :---: | :--- | :--- | :--- | :--- |
| 5 | Which **days** is each doctor on duty? (per doctor) | Mon–Fri (CSC office hours) | | `config/doctor_schedules.json` |
| 6 | **Morning / afternoon** clinic hours? | 8–12, 1–5 | | `session_am_*`, `session_pm_*` |
| 7 | Approximate **patients per session** (or slot length)? | 8 slots × 30 min | | `slots_per_session`, `consultation_duration` |

---

## R14 — Sanitary permit payment & inspection

| # | Question | Research default | Recorded answer | Maps to setting |
| :---: | :--- | :--- | :--- | :--- |
| 8 | Is the **sanitary permit released only after** the applicant presents the **Treasury Official Receipt**? | Yes (OR recorded in system) | | `modules.sanitation.require_or_before_release` |
| 9 | Is sanitary **inspection before or after** permit issuance in Caloocan? | Post-issuance (JMC 01 s. 2021) | | `modules.sanitation.inspection_timing` |

**Ask:** Sanitation division or licensing staff.

---

## R16 — Failed inspection / compliance deadline

| # | Question | Research default | Recorded answer | Maps to setting |
| :---: | :--- | :--- | :--- | :--- |
| 10 | After a **failed inspection**, how many **days** does the business get to fix violations before re-inspection? | 15 days (inspector may adjust) | | `modules.sanitation.default_compliance_period_days` |
| 11 | Does the deadline **include weekends and holidays**? | Yes (PD 856 IRR) | | `modules.sanitation.compliance_period_calendar_days` |
| 12 | How many **Sanitary Orders** before permit revocation is recommended? | 2 | | `modules.sanitation.max_sanitary_orders` |

**Ask:** Sanitary inspector or sanitation head.

---

## Sign-off (optional)

| | |
| :--- | :--- |
| Interviewer | |
| Respondent signature | |
| Notes | |
