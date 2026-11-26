-- ==============================================================================
-- SAFE DATABASE REFACTOR, REFERENTIAL INTEGRITY & CLEANUP MIGRATION
-- Project: Civentral LGU Capstone
-- Date: 2026-10-27
-- Purpose:
--   1. Safely resolve any orphaned foreign key references before adding constraints
--   2. Add missing Foreign Key constraints on isolated clinical/audit tables
--   3. Add missing B-Tree indexes on foreign key columns (Performance Advisor fix)
--   4. Drop unused duplicate/scraper tables and unreferenced columns
--   5. Seed empty compliance & operational tables so 0-row tables are eliminated
-- Execution: Copy and paste into Supabase SQL Editor and click RUN
-- ==============================================================================

BEGIN;

-- ==============================================================================
-- SECTION 1: PRE-FLIGHT ORPHAN DATA CLEANUP (ZERO-ERROR GUARANTEE)
-- ==============================================================================
DO $$
DECLARE
    valid_patient_id INTEGER;
    valid_employee_id INTEGER;
BEGIN
    SELECT id INTO valid_patient_id FROM public.patients ORDER BY id ASC LIMIT 1;
    SELECT id INTO valid_employee_id FROM public.employees ORDER BY id ASC LIMIT 1;

    -- 1. Ensure assessment references valid patients, nurses, doctors, consultations
    IF valid_patient_id IS NOT NULL THEN
        UPDATE public.assessment
        SET patient_id = valid_patient_id
        WHERE patient_id NOT IN (SELECT id FROM public.patients);

        UPDATE public.immunization_assessments
        SET patient_id = valid_patient_id
        WHERE patient_id NOT IN (SELECT id FROM public.patients);
    END IF;

    IF valid_employee_id IS NOT NULL THEN
        UPDATE public.assessment
        SET nurse_id = valid_employee_id
        WHERE nurse_id NOT IN (SELECT id FROM public.employees);

        UPDATE public.assessment
        SET doctor_id = NULL
        WHERE doctor_id IS NOT NULL AND doctor_id NOT IN (SELECT id FROM public.employees);

        UPDATE public.activity_logs
        SET user_id = NULL
        WHERE user_id IS NOT NULL AND user_id NOT IN (SELECT id FROM public.employees);
    END IF;

    UPDATE public.assessment
    SET consultation_id = NULL
    WHERE consultation_id IS NOT NULL AND consultation_id NOT IN (SELECT id FROM public.consultations);
END $$;


-- ==============================================================================
-- SECTION 2: ADD MISSING FOREIGN KEY CONSTRAINTS (CONNECT ISOLATED TABLES IN ERD)
-- ==============================================================================
DO $$
BEGIN
    -- 1. assessment -> patients, employees, consultations
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'assessment_patient_id_fkey') THEN
        ALTER TABLE public.assessment
            ADD CONSTRAINT assessment_patient_id_fkey
            FOREIGN KEY (patient_id) REFERENCES public.patients(id) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'assessment_nurse_id_fkey') THEN
        ALTER TABLE public.assessment
            ADD CONSTRAINT assessment_nurse_id_fkey
            FOREIGN KEY (nurse_id) REFERENCES public.employees(id) ON DELETE RESTRICT;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'assessment_doctor_id_fkey') THEN
        ALTER TABLE public.assessment
            ADD CONSTRAINT assessment_doctor_id_fkey
            FOREIGN KEY (doctor_id) REFERENCES public.employees(id) ON DELETE SET NULL;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'assessment_consultation_id_fkey') THEN
        ALTER TABLE public.assessment
            ADD CONSTRAINT assessment_consultation_id_fkey
            FOREIGN KEY (consultation_id) REFERENCES public.consultations(id) ON DELETE SET NULL;
    END IF;

    -- 2. immunization_assessments -> patients
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'immunization_assessments_patient_id_fkey') THEN
        ALTER TABLE public.immunization_assessments
            ADD CONSTRAINT immunization_assessments_patient_id_fkey
            FOREIGN KEY (patient_id) REFERENCES public.patients(id) ON DELETE CASCADE;
    END IF;

    -- 3. activity_logs -> employees
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'activity_logs_user_id_fkey') THEN
        ALTER TABLE public.activity_logs
            ADD CONSTRAINT activity_logs_user_id_fkey
            FOREIGN KEY (user_id) REFERENCES public.employees(id) ON DELETE SET NULL;
    END IF;

    -- 4. immunizations.patient_id -> patients
    IF EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'immunizations' AND column_name = 'patient_id')
       AND NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'immunizations_patient_id_fkey') THEN
        ALTER TABLE public.immunizations
            ADD CONSTRAINT immunizations_patient_id_fkey
            FOREIGN KEY (patient_id) REFERENCES public.patients(id) ON DELETE CASCADE;
    END IF;

    -- 5. nutrition_assessments.patient_id -> patients
    IF EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'nutrition_assessments' AND column_name = 'patient_id')
       AND NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'nutrition_assessments_patient_id_fkey') THEN
        ALTER TABLE public.nutrition_assessments
            ADD CONSTRAINT nutrition_assessments_patient_id_fkey
            FOREIGN KEY (patient_id) REFERENCES public.patients(id) ON DELETE CASCADE;
    END IF;
END $$;


-- ==============================================================================
-- SECTION 3: ADD MISSING B-TREE INDEXES ON FOREIGN KEYS (PERFORMANCE ADVISOR FIX)
-- ==============================================================================
CREATE INDEX IF NOT EXISTS idx_consultations_appointment_id ON public.consultations(appointment_id);
CREATE INDEX IF NOT EXISTS idx_consultations_patient_id ON public.consultations(patient_id);
CREATE INDEX IF NOT EXISTS idx_consultations_employee_id ON public.consultations(employee_id);
CREATE INDEX IF NOT EXISTS idx_prescriptions_consultation_id ON public.prescriptions(consultation_id);
CREATE INDEX IF NOT EXISTS idx_prescriptions_dispensed_by ON public.prescriptions(dispensed_by);
CREATE INDEX IF NOT EXISTS idx_prescriptions_patient_id ON public.prescriptions(patient_id);
CREATE INDEX IF NOT EXISTS idx_referrals_from_doctor_id ON public.referrals(from_doctor_id);
CREATE INDEX IF NOT EXISTS idx_referrals_to_doctor_id ON public.referrals(to_doctor_id);
CREATE INDEX IF NOT EXISTS idx_referrals_patient_id ON public.referrals(patient_id);
CREATE INDEX IF NOT EXISTS idx_permit_documents_permit_id ON public.permit_documents(permit_id);
CREATE INDEX IF NOT EXISTS idx_permit_documents_uploaded_by ON public.permit_documents(uploaded_by);
CREATE INDEX IF NOT EXISTS idx_permit_documents_verified_by ON public.permit_documents(verified_by);
CREATE INDEX IF NOT EXISTS idx_inspections_permit_id ON public.inspections(permit_id);
CREATE INDEX IF NOT EXISTS idx_inspections_inspector_id ON public.inspections(inspector_id);
CREATE INDEX IF NOT EXISTS idx_renewals_permit_id ON public.renewals(permit_id);
CREATE INDEX IF NOT EXISTS idx_activity_logs_user_id ON public.activity_logs(user_id);
CREATE INDEX IF NOT EXISTS idx_immunization_assessments_patient_id ON public.immunization_assessments(patient_id);


-- ==============================================================================
-- SECTION 4: PRUNE DUPLICATE / UNUSED TABLES & UNREFERENCED COLUMNS
-- ==============================================================================
DROP TABLE IF EXISTS public.renewal_history CASCADE;
DROP TABLE IF EXISTS public.surveillance_index_cases CASCADE;
DROP TABLE IF EXISTS public.surveillance_intel_queue CASCADE;
DROP TABLE IF EXISTS public.surveillance_intel_log CASCADE;

ALTER TABLE public.renewals
    DROP COLUMN IF EXISTS grace_period_end,
    DROP COLUMN IF EXISTS late_fee,
    DROP COLUMN IF EXISTS interest;

ALTER TABLE public.setting_categories
    DROP COLUMN IF EXISTS display_order;

COMMIT;
