# Government Service Management System (GSMS)
## Health & Sanitation Management Module

Welcome to the **Health & Sanitation Management Module** for the LGU Government Service Management System (GSMS). This project is designed as an independent, decoupled microservice that handles clinical patient management, sanitation inspections, and wastewater regulation, while securely integrating with external government subsystems.

---

## 🛠️ Technology Stack
- **Backend:** PHP 8+ (Custom MVC Architecture)
- **Database:** Supabase (PostgreSQL with PostgREST RESTful APIs)
- **Frontend UI:** Tailwind CSS, Vanilla JavaScript
- **Icons & Assets:** FontAwesome 6
- **Architecture:** Microservices with Asynchronous Webhooks

---

## 🏥 Core Modules

### 1. Health Center Services
*   **Patient Management:** Registers citizens and stores their clinical history, vital signs, and diagnoses.
*   **Immunization & Prenatal:** Tracks vaccine schedules for children and maternal care records.
*   **Inventory:** Manages the dispensing of free government medicines.

### 2. Sanitation Permits & Inspections
*   **Sanitary Clearances:** Issues digital clearance certificates for commercial businesses.
*   **Field Inspections:** Allows sanitary inspectors to log health code violations.

### 3. Wastewater & Septic Management
*   **Desludging Quotations:** Computes and schedules septic siphoning services for households and businesses.

---

## 🔗 Microservices Integration Architecture (Tier 1 Core)

To ensure this module remains highly decoupled and resilient, we strictly adhere to a **Tiered Integration Strategy** that relies on HTTP REST APIs and Webhooks, preventing direct database coupling with other departments.

### Integration 1: Master Citizen Registry (API Client)
*   **Purpose:** Eliminates duplicate data entry and prevents human error.
*   **Mechanism:** When registering a patient, our system sends a `GET` request to `api/v1/citizens.php?citizen_id={id}`. The registry returns verified demographic data (Name, DOB, Address), which is parsed to instantly auto-fill our clinical registration forms.

### Integration 2: Central Treasury / Revenue (`https://revenue.civentral.tech`)
*   **Purpose:** Enforces strict separation of duties. Health & Sanitation handles **applications, inspections, and Order of Payment assessments only** — City Treasury owns payment collection and Official Receipt (OR) issuance.
*   **Mechanism:**
    *   **Automated Reconciliation:** `SchedulerService::reconcileTreasuryPayments()` polls `GET https://revenue.civentral.tech/api/citizen/treasury/payments.php?citizen_id={id}` every 5 minutes (deduplicated per citizen) to verify paid Sanitary Permits (`permits`) and Wastewater Invoices (`wastewater_invoices`), recording Treasury's OR and unlocking permits or scheduling hauler dispatch.
    *   **Manual Verification Endpoint:** Authenticated staff can trigger verification via `POST /api/treasury/sync.php` (`action=verify_status`).
    *   **Webhook Receiver (Optional):** `POST /api/treasury-webhook.php` accepts `payment.paid` callbacks signed with `X-Civentral-Signature: sha256=<HMAC>` (`TREASURY_WEBHOOK_SECRET` required in production; fails closed with HTTP `503` if unset).

### Integration 3: Business Permits / BPLO (API Provider)
*   **Purpose:** Acts as the digital gatekeeper for commercial operations.
*   **Mechanism:** The BPLO system `GET`s our `api/v1/clearance_status.php` API. If our system returns `clearance_valid: false`, the BPLO automatically blocks the issuance of the Mayor's Business Permit.

### Integration 4: Disaster Risk Reduction & Management (DRRM / CDRRMO) — Health Surveillance API (API Provider)
*   **Purpose:** Shares real-time, **RA 10173-compliant anonymized barangay-level disease surveillance & outbreak data** (e.g., Leptospirosis, Dengue, Cholera, Acute Watery Diarrhea, Measles) with the DRRM dev team for flood/evacuation risk mapping — **zero patient PII** (`patient_name`, `contact_number`, `address`, `email`, and `citizen_user_id` are never exposed).
*   **Endpoint:** `GET /api/v1/surveillance_drrm.php` (read-only, rate-limited to 60 req/min)
*   **Authentication:** Pass `X-API-Key: <DRRM_API_KEY>` (or `Authorization: Bearer <DRRM_API_KEY>`). Configure `DRRM_API_KEY` in `.env` (fails closed with HTTP `503` in production if unset).
*   **Query Parameters (Optional):** `from=YYYY-MM-DD`, `to=YYYY-MM-DD`, `barangay=<name/number>`, `disease=<name>`
*   **Quick Start (`curl`):**
    ```bash
    curl -X GET "https://<your-health-domain>/api/v1/surveillance_drrm.php?from=2026-12-01&to=2026-12-31" \
      -H "X-API-Key: YOUR_DRRM_API_KEY"
    ```
*   **Full Documentation & Sample JSON Payload:** See [docs/DRRM_API_INTEGRATION_GUIDE.md](docs/DRRM_API_INTEGRATION_GUIDE.md).

---

## 🚀 Installation & Setup

1. **Clone the repository:**
   ```bash
   git clone https://github.com/your-repo/capstone.git
   cd capstone
   ```

2. **Database Configuration:**
   * Open `config/database.php`
   * Update your Supabase **URL** and **Anon/Service Keys**.

3. **Local Server setup:**
   * Place the folder in your `htdocs` (XAMPP/LAMPP) or `www` directory.
   * Start Apache.
   * Access via `http://localhost/capstone/`.

4. **Running the Integrations Simulator:**
   * Navigate to `http://localhost/capstone/management/integration_simulator.php` to visually demonstrate the API handshakes in real-time.

---
*Developed for Capstone Defense 2026. Microservices Architecture strictly implemented.*