-- Citizen/Staff boundary hardening for the shared Supabase project.
-- Run before deploying the CitizenApp Edge Function.

ALTER TABLE public.patients ADD COLUMN IF NOT EXISTS citizen_user_id BIGINT;
ALTER TABLE public.appointments ADD COLUMN IF NOT EXISTS citizen_user_id BIGINT;
ALTER TABLE public.permits ADD COLUMN IF NOT EXISTS citizen_user_id BIGINT;
ALTER TABLE public.service_requests ADD COLUMN IF NOT EXISTS citizen_user_id BIGINT;
ALTER TABLE public.children ADD COLUMN IF NOT EXISTS citizen_user_id BIGINT;
ALTER TABLE public.surveillance_cases ADD COLUMN IF NOT EXISTS citizen_user_id BIGINT;

ALTER TABLE public.patients ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.appointments ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.permits ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.service_requests ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.children ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.surveillance_cases ENABLE ROW LEVEL SECURITY;

DO $$
DECLARE
    tbl text;
BEGIN
    FOREACH tbl IN ARRAY ARRAY['patients','appointments','permits','service_requests','children','surveillance_cases','wastewater_invoices','immunizations','nutrition_assessments','growth_measurements','maintenance_records','consent_logs','consultations','prescriptions','medical_records']
    LOOP
        IF to_regclass('public.' || tbl) IS NOT NULL THEN
            EXECUTE format('DROP POLICY IF EXISTS "anon_read" ON public.%I', tbl);
            EXECUTE format('DROP POLICY IF EXISTS "anon_all" ON public.%I', tbl);
            EXECUTE format('DROP POLICY IF EXISTS "public_read" ON public.%I', tbl);
            EXECUTE format('DROP POLICY IF EXISTS "public_all" ON public.%I', tbl);
            EXECUTE format('REVOKE ALL ON TABLE public.%I FROM anon', tbl);
        END IF;
    END LOOP;
END $$;

CREATE INDEX IF NOT EXISTS idx_patients_citizen_user_id ON public.patients (citizen_user_id);
CREATE INDEX IF NOT EXISTS idx_appointments_citizen_user_id ON public.appointments (citizen_user_id);
CREATE INDEX IF NOT EXISTS idx_permits_citizen_user_id ON public.permits (citizen_user_id);
CREATE INDEX IF NOT EXISTS idx_service_requests_citizen_user_id ON public.service_requests (citizen_user_id);
CREATE INDEX IF NOT EXISTS idx_children_citizen_user_id ON public.children (citizen_user_id);
CREATE INDEX IF NOT EXISTS idx_surveillance_cases_citizen_user_id ON public.surveillance_cases (citizen_user_id);
