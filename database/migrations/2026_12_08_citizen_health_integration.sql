-- ==============================================================================
-- CITIZEN APP HEALTH & SANITATION INTEGRATION MIGRATION
-- Purpose: Link Health & Sanitation records to verified CIVentral citizens
--          (citizen_user_id) for strict own-records-only isolation via
--          the `citizen-health` Supabase Edge Function while keeping all
--          table RLS policies locked down for `anon`.
-- Execution: Run in Supabase SQL Editor on project fenezpgytgeriefzbtal
-- ==============================================================================

ALTER TABLE public.patients
    ADD COLUMN IF NOT EXISTS citizen_user_id BIGINT;
CREATE INDEX IF NOT EXISTS idx_patients_citizen_user_id
    ON public.patients (citizen_user_id);

ALTER TABLE public.appointments
    ADD COLUMN IF NOT EXISTS citizen_user_id BIGINT;
CREATE INDEX IF NOT EXISTS idx_appointments_citizen_user_id
    ON public.appointments (citizen_user_id);

ALTER TABLE public.permits
    ADD COLUMN IF NOT EXISTS citizen_user_id BIGINT;
CREATE INDEX IF NOT EXISTS idx_permits_citizen_user_id
    ON public.permits (citizen_user_id);

ALTER TABLE public.service_requests
    ADD COLUMN IF NOT EXISTS citizen_user_id BIGINT;
CREATE INDEX IF NOT EXISTS idx_service_requests_citizen_user_id
    ON public.service_requests (citizen_user_id);

ALTER TABLE public.children
    ADD COLUMN IF NOT EXISTS citizen_user_id BIGINT;
CREATE INDEX IF NOT EXISTS idx_children_citizen_user_id
    ON public.children (citizen_user_id);

ALTER TABLE public.surveillance_cases
    ADD COLUMN IF NOT EXISTS citizen_user_id BIGINT;
CREATE INDEX IF NOT EXISTS idx_surveillance_cases_citizen_user_id
    ON public.surveillance_cases (citizen_user_id);
