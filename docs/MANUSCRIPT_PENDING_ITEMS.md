# Manuscript Pending Field Items & Action Tracker

This file compiles all **required** field-data items, verification checks, and pre-final-defense actions removed from `/home/your/Pictures/4203 - #144 FInalized.docx` so the manuscript stays formal and publication-ready while you track every remaining gate.

---

## 1. REQUIRED: City Health Office (CHO) Policy Validation Interview & Endorsement
- **Status:** **REQUIRED** before final defense (replaces statutory defaults & proves client validation).
- **Where in Manuscript:** Chapter 4 — Section 4.1.2 (**Table 4.2**).
- **Instrument File:** `docs/CHO_POLICY_VALIDATION_INTERVIEW_SHEET.md` (12 questions covering R3, R5, R7, R14, R16).
- **What to Complete:**
  - Conduct and sign off the 12-item CHO Policy Validation Interview.
  - Replace `_placeholder: true` in `config/doctor_schedules.json` with real Caloocan physician rosters.
  - Attach signed interview sheet and company endorsement/MOA in **Appendix C**.

---

## 2. REQUIRED: N = 40 ISO/IEC 25010:2011 User Acceptance Testing (UAT)
- **Status:** **REQUIRED** for Objectives **O5** and **O7** to move from *Partially Met* to *Met*.
- **Where in Manuscript:** Chapter 4 — Sections 4.9.1 (**Table 4.13**), 4.10.1 (**Table 4.18** + Qualitative Feedback), and Chapter 5 — Section 5.2 (O5, O7, SOP 6).
- **Instrument File:** `QUESTIONNAIRE_ISO25010_SAMPLE.md` (22 items, 5-point Likert scale; 30 Caloocan residents testing `/home/your/CitizenApp-HealthSanitation` + 10 Health & Sanitation staff testing the web MIS).
- **What to Complete:**
  - Run live UAT sessions using the React Native/Expo Citizen Mobile App (`CitizenApp-HealthSanitation`) for the 30 residents and the Web MIS for the 10 staff.
  - Tabulate Weighted Means (Residents $n=30$, Staff $n=10$, Overall $N=40$) for Functional Suitability, Usability, Performance Efficiency, and Grand Mean.
  - Record As-Is vs. To-Be pilot timings in **Table 4.5** (Section 4.3.3) and attach signed UAT acceptance sheets in **Appendix C.5**.

---

## 3. Code, Live API & Production Load Verification
- **Live Gemini API Key & Prompt-Injection Retest:** `GeminiAiService.php` has been updated to primary **`gemini-3.6-flash`** (GA) with `gemini-3.5-flash-lite` fallback (`BUG-005` closed). Verify live responses with your production `GEMINI_API_KEY` and re-run the 5/5 prompt-injection suite (`AI_SECURITY_REPORT.md`).
- **Production Multi-Worker Load Test (`k6`):** Per-request timing (`CURLINFO_TOTAL_TIME`) in `run-load-test.php` confirmed sub-300 ms p95 up to 25 VUs on single-threaded `php -S`, and queueing timeouts at 50–100 VUs on remote Supabase endpoints. Run `k6` (`tests_archive_do_not_deploy/load/k6-load-test.js`) against multi-worker **PHP-FPM / Apache** on Dokploy to verify 100-VU production headroom.
- **Remaining 2 Open QA Defects & Security Headers:**
  - `BUG-010` (High): Add explicit trusted reverse-proxy IP allowlist in `app/services/RateLimiterService.php`.
  - `BUG-004` (Medium): Implement actual word-count truncation in `GeminiAiService::limitWords()`.
  - `SEC-04` (Medium): Configure `HSTS`, `CSP`, and `X-Frame-Options` headers on Dokploy reverse proxy.
  - `SEC-05` (Build-time only): Run `npm audit fix` on frontend build dependencies.

---

## 4. Administrative & Reference Checks (For Researchers)
- **Panel Dual Role Check:** Confirm with your Program Research Coordinator whether **Mr. Ronald G. Roldan Jr.** is permitted to serve as both *Technical Adviser* and *Capstone Review Panel Member*.
- **Source PDFs / DOIs:** Keep local PDFs/DOIs on hand for **Lloyd (2025)** and **Reyna (2023)** in case panelists request verification of those two literature sources.
- **Word TOC Refresh:** Open `/home/your/Pictures/4203 - #144 FInalized.docx` in Microsoft Word, right-click the Table of Contents → *Update Field* → *Update entire table* to lock final pagination to your Word printer driver.
