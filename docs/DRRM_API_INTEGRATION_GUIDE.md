# DRRM Health Surveillance API Integration Guide

Read-only, **RA 10173-compliant** anonymized epidemiological feed from **City Health Department — Health Surveillance** for the **Disaster Risk Reduction & Management (CDRRMO / DRRM)** team.

> **Data Privacy Guarantee (RA 10173):** This endpoint returns **only barangay-level aggregates and outbreak alerts**. It never exposes patient names, contact numbers, emails, street addresses, or patient IDs.

---

## Endpoint

- **Method:** `GET` (read-only)
- **URL:** `https://<your-health-domain>/api/v1/surveillance_drrm.php`
- **Authentication:** `X-API-Key: <DRRM_API_KEY>` *(or `Authorization: Bearer <DRRM_API_KEY>`)*
- **Rate Limit:** 60 requests / minute per IP

> **Server Setup (Health & Sanitation `.env`):**
> Add `DRRM_API_KEY=<generate-a-32-char-random-secret>` to your `.env` file and share that key securely with the DRRM dev team.

---

## Optional Query Parameters

| Parameter | Format | Default | Description |
| :--- | :--- | :--- | :--- |
| `from` | `YYYY-MM-DD` | 30 days ago | Start date of surveillance window |
| `to` | `YYYY-MM-DD` | Today | End date of surveillance window |
| `barangay` | string | *(all)* | Filter by barangay name/number (e.g., `176`) |
| `disease` | string | *(all)* | Filter by disease name (e.g., `Leptospirosis`, `Dengue`) |

---

## Sample Request

```bash
curl -X GET "https://<your-health-domain>/api/v1/surveillance_drrm.php?from=2026-12-01&to=2026-12-31" \
  -H "X-API-Key: YOUR_DRRM_API_KEY"
```

## Sample Response (`200 OK`)

```json
{
  "status": "success",
  "source_department": "City Health Department - Health Surveillance",
  "privacy_compliance": "RA 10173 - Anonymized Barangay-Level Aggregates Only (Zero PII)",
  "generated_at": "2026-12-18T22:30:00+08:00",
  "filters": {
    "barangay": null,
    "disease": null,
    "from": "2026-12-01",
    "to": "2026-12-31"
  },
  "summary": {
    "total_cases": 14,
    "affected_barangays": 3,
    "disaster_relevant_cases": 11,
    "active_outbreaks": 1,
    "active_watches": 1,
    "top_diseases": {
      "Leptospirosis": 6,
      "Dengue": 5,
      "Acute Watery Diarrhea": 3
    }
  },
  "active_alerts": [
    {
      "barangay": "Barangay 176",
      "disease": "Leptospirosis",
      "alert_status": "Outbreak Alert",
      "severity": "Critical",
      "case_count": 6
    }
  ],
  "barangay_risk_matrix": [
    {
      "barangay": "Barangay 176",
      "total_cases": 9,
      "disaster_relevant_cases": 9,
      "diseases": {
        "Leptospirosis": 6,
        "Dengue": 3
      },
      "severity_counts": {
        "Critical": 2,
        "Severe": 1,
        "Moderate": 5,
        "Mild": 1
      },
      "latest_onset_date": "2026-12-18",
      "risk_level": "Critical"
    }
  ]
}
```

## Error Codes

| HTTP Status | Meaning |
| :--- | :--- |
| `401` | Missing or invalid `X-API-Key` |
| `405` | Non-`GET` HTTP method attempted |
| `429` | Rate limit exceeded (60 req/min) |
| `503` | `DRRM_API_KEY` not yet configured in production `.env` |
