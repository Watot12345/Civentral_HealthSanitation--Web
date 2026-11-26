# User Type × Process Step Matrix (R21)

> **Status:** Draft for panel documentation. **Enforcement** (hiding buttons per tier) waits on Decision **D2** in `HEALTH_CENTER_PROCESS_REVISION_PLAN.md`.
>
> **Tiers (target):** System Admin → Admin → Other Staff → Staff (derived from existing `role` / `role_description` — no DB column).

| Module | Step | Staff | Other Staff | Admin | System Admin |
| :--- | :--- | :---: | :---: | :---: | :---: |
| Health Center | Register patient | ● | ● | ● | ● |
| Health Center | Book appointment / check-in to triage | ● | ● | ● | ● |
| Health Center | Nurse assessment (triage) | | ● | ● | ● |
| Health Center | Doctor consultation / nurse-complete service | | ● | ● | ● |
| Health Center | Prescription / referral | | ● | ● | ● |
| Health Center | View visit history (auto-built) | ● | ● | ● | ● |
| Immunization | Register child / record dose | ● | ● | ● | ● |
| Immunization | Nutrition assessment (parallel program) | | ● | ● | ● |
| Surveillance | Verify / classify case report | | ● | ● | ● |
| Surveillance | Outbreak alert response | | ● | ● | ● |
| Sanitation | Accept application (incomplete allowed — R15) | ● | ● | ● | ● |
| Sanitation | Assign inspector / inspect | | ● | ● | ● |
| Sanitation | Record Treasury OR / issue permit | | | ● | ● |
| Wastewater | Register septic tank (details only — R18) | ● | ● | ● | ● |
| Wastewater | Inspect / structural checklist | | ● | ● | ● |
| Wastewater | Issue Order of Payment | ● | ● | ● | ● |
| All | Override strict guard with logged reason (R20) | | | ● | ● |
| All | Edit local policies (Settings → Health Policies) | | | | ● |

● = primary actor (may assist elsewhere). Refine after **D2** role→tier mapping is confirmed with the health center IT/admin lead.
