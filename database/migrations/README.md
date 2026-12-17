# Database migrations

Migrations in this directory are additive and must be reviewed on a copy of the production database before execution. They are not executed by Git deployment.

## 001 category and approval foundation

`001_category_approval_foundation.sql` seeds the eight official categories and adds officer profiles, account approval requests, category assignments, category service types, beneficiary registration requests, assistance applications, approval histories, and assistance releases.

Before production execution:

1. Create a verified database backup outside `public_html`.
2. Test the migration against a staging database using the same MySQL/MariaDB version.
3. Confirm existing foreign-key and collation compatibility.
4. Execute it once through phpMyAdmin or cPanel Terminal.
5. Verify row counts and foreign keys before enabling application routes.

The migration does not drop tables, delete records, or modify the existing production database automatically. Rollback should be performed only from the verified backup after reviewing dependent records; do not blindly drop the new tables in production.

## 005 beneficiary accounts

`005_beneficiary_accounts.sql` adds beneficiary-owned login accounts and extends membership applications with the applicant account and assigned officer. Run it after the existing foundation migrations, including `004_assignment_removal_reason.sql`.

## 006 beneficiary profile and barangays

`006_beneficiary_profile_and_barangays.sql` adds father, mother, and spouse fields and updates the barangay catalog to Mahayag's current 29 barangays. Run it after `005_beneficiary_accounts.sql`.

## 007 normalize Tuboran

`007_normalize_tuboran_barangay.sql` removes the duplicate `Tuburan` spelling and normalizes existing beneficiary addresses to `Tuboran`, keeping the catalog at 29 barangays.

## 008 expand beneficiary details

`008_expand_beneficiary_details.sql` increases field capacity and adds employer/business, employment status, occupation details, and monthly income fields. Run it after `007_normalize_tuboran_barangay.sql`.

## 009 beneficiary birth details

`009_beneficiary_birth_details.sql` adds place of birth, nationality, and religion fields. Run it after `008_expand_beneficiary_details.sql`.

## 010 beneficiary application assistance

`010_beneficiary_application_assistance.sql` records who filled out or assisted with the application, their relationship, contact details, and assistance notes. Run it after `009_beneficiary_birth_details.sql`.

## 011 beneficiary two-stage approval

`011_beneficiary_two_stage_approval.sql` adds the explicit officer-first then Administrator-final approval states and separate reviewer timestamps, remarks, and reviewer IDs. Run it after `010_beneficiary_application_assistance.sql` before enabling the updated membership approval flow.

## 012 development beneficiary portal account

`012_seed_beneficiary_portal_account.sql` creates or updates the requested development beneficiary fixture, links it to AICS, and marks its membership as `Admin Approved`. Run it only in the intended development/production database for portal testing, and rotate the supplied password before real use.

## 013 beneficiary assistance workflow

`013_beneficiary_assistance_workflow.sql` lets approved beneficiaries request active services under their category, then routes each request through assigned officer review and Administrator final approval. Run it after `012_seed_beneficiary_portal_account.sql`.

## 014 normalize AICS beneficiary category

`014_normalize_aics_beneficiary_category.sql` moves the development beneficiary and related workflow records to the official `Assistance to Individuals in Crisis Situation (AICS)` category, synchronizes active officer assignments, and deactivates the shortened legacy `AICS` duplicate. Run it after `013_beneficiary_assistance_workflow.sql`.

## 015 AICS assistance intake requirements

`015_aics_assistance_intake_requirements.sql` adds the AICS general intake fields, secure assistance proof-document linkage, payment details, and category-specific documentary requirements. Run it after `014_normalize_aics_beneficiary_category.sql`.

## 016 AICS medical assistance requirements 2026

`016_aics_medical_assistance_requirements_2026.sql` adds medical-need metadata and conditional AICS medical proofs for hospital bills, medicines, laboratory procedures, implants, therapy, and requests of ₱10,000 or more. Run it after `015_aics_assistance_intake_requirements.sql`.

## 017 AICS service catalog

`017_normalize_aics_service_catalog.sql` ensures the AICS beneficiary portal offers Medical, Funeral, Transportation, Material, Food, and Cash Relief Assistance under the canonical AICS category. Run it after `016_aics_medical_assistance_requirements_2026.sql`.

## 018 AICS medical module

`018_aics_medical_module.sql` adds the configurable medical-assistance types and document requirements, profile/patient/medical/financial fields, controlled medical statuses, assessments, status history, releases, and secure document verification metadata. Run it after `017_normalize_aics_service_catalog.sql`.

`019_aics_funeral_assistance_module.sql` adds configurable Funeral Assistance types and document requirements, deceased/funeral/expense details, duplicate-review flags, funeral releases, and secure document linkage. Run it after `018_aics_medical_module.sql`.

`020_aics_cash_relief_module.sql` adds configurable Cash Relief crisis categories and alternative requirements, household/crisis/expense details, officer assessments, referrals, duplicate flags, releases, and secure document linkage. Run it after `019_aics_funeral_assistance_module.sql`.

`021_aics_food_assistance_module.sql` adds the strictly non-monetary Food Assistance catalog, configurable crisis and document requirements, beneficiary applications, officer assessments, food inventory batches and transactions, food pack templates, allocations, schedules, and distribution records. Run it after `020_aics_cash_relief_module.sql`.

`022_aics_material_assistance_module.sql` adds strictly non-monetary Material Assistance categories, non-food catalog items, crisis/document requirements, item-level beneficiary requests, officer assessments, material inventory batches, and allocation records. Run it after `021_aics_food_assistance_module.sql`.

## 023 AICS Transportation Assistance

`023_aics_transportation_assistance_module.sql` adds configurable monetary Transportation Assistance categories and documentary requirements, traveler/companion and travel-segment details, officer assessments, financial releases, controlled release statuses, and secure document linkage. Run it after `022_aics_material_assistance_module.sql`.

## 024 AICS official intake forms

`024_aics_official_intake_forms.sql` adds immutable approved-application intake-form references and snapshots used by the beneficiary's printable official AICS form. Run it after `023_aics_transportation_assistance_module.sql`.

## 025 development beneficiary category

`025_change_lanzaderasjezamae_category.sql` moves the development beneficiary account `lanzaderasjezamae@gmail.com` and its linked registration and assistance records to `Children in Need of Special Protection`. It is scoped to that account and preserves all existing records. Run it after `024_aics_official_intake_forms.sql`.

## 026 CNSP Counseling Assistance

`026_cnsp_counseling_assistance_module.sql` adds the CNSP Counseling Assistance service catalog, configurable non-monetary requirements, confidential child intake, assessment, intervention plan, appointment, session, referral, follow-up, intake-form, completion, consent, and access-audit tables. Run it after `025_change_lanzaderasjezamae_category.sql`.

## 027 remove duplicate CNSP counseling card

`027_remove_cnsp_duplicate_counseling.sql` deactivates the legacy `Counseling` card only for `Children in Need of Special Protection`, leaving `Counseling Assistance` as the single active service choice. Historical records are preserved. Run it after `026_cnsp_counseling_assistance_module.sql`.

## 028 rename CNSP counseling service

`028_rename_cnsp_counseling_service.sql` renames the active CNSP service card from `Counseling Assistance` to `Counseling` and keeps the inactive duplicate under a legacy label. Run it after `027_remove_cnsp_duplicate_counseling.sql`.

## 029 CNSP Educational Support

`029_cnsp_educational_support.sql` adds the CNSP Educational Support non-monetary service, configurable document requirements, child/education details, requested materials, officer assessment, release records, interventions, and follow-up tracking. Run it after `028_rename_cnsp_counseling_service.sql`.

## 030 CNSP Family Intervention

`030_cnsp_family_intervention.sql` adds the CNSP Family Intervention social service, confidential family intake, guardians, assessments, intervention plans, sessions, home visits, referrals, follow-ups, and non-monetary status workflow. Run it after `029_cnsp_educational_support.sql`.

## 031 CNSP Medical Referral

`031_cnsp_medical_referral.sql` adds the CNSP Medical Referral health/social service, verified healthcare facilities, confidential referral assessment, referral letters, appointment tracking, outcomes, and follow-ups. It is separate from AICS Medical Assistance and contains no monetary fields. Run it after `030_cnsp_family_intervention.sql`.

## 032 CNSP Protective Services

`032_cnsp_protective_services.sql` adds the confidential CNSP Protective Services non-monetary service, optional reporting documents, protection assessments, intervention plans, interventions, referrals, monitoring, and closure records. Urgent reports may be submitted with limited information and are routed for confidential review. Run it after `031_cnsp_medical_referral.sql`.

## 033 CNSP Temporary Shelter

`033_cnsp_temporary_shelter.sql` adds the CNSP Temporary Shelter non-monetary service, confidential shelter requests, verified facility/referral/admission records, care plans, stay monitoring, extensions, and discharge records. Run it after `032_cnsp_protective_services.sql`.

## 034 Move development beneficiary to CICL/CAR

`034_change_lanzaderasjezamae_to_cicl_car.sql` creates or reuses the official `CICL/CAR` category and moves only `lanzaderasjezamae@gmail.com`, its linked membership request, and linked assistance applications to that category. Run it after `033_cnsp_temporary_shelter.sql`.

## 035 CICL/CAR Case Monitoring

`035_cicl_car_case_monitoring.sql` adds the CICL/CAR Case Monitoring non-monetary service, confidential case records, assessments/classifications, monitoring plans and activities, appointments, referrals, evaluations, aftercare, and closure records. Run it after `034_change_lanzaderasjezamae_to_cicl_car.sql`.

## 036 CICL/CAR Counseling

`036_cicl_car_counseling.sql` adds the separate CICL/CAR Counseling non-monetary service, confidential counseling applications, assessments, plans, appointments, sessions, restricted notes, evaluations, extensions, referrals, and aftercare records. Run it after `035_cicl_car_case_monitoring.sql`.

## 037 CICL/CAR Educational Reintegration

`037_cicl_car_educational_reintegration.sql` adds the separate CICL/CAR Educational Reintegration non-monetary service, educational intake, assessments, reintegration plans, school coordination, referrals, enrollment records, progress monitoring, evaluations, and aftercare records. Run it after `036_cicl_car_counseling.sql`.

## 038 CICL/CAR Family Intervention

`038_cicl_car_family_intervention.sql` adds the separate CICL/CAR Family Intervention non-monetary service, family participants, assessments, intervention plans, sessions, home visits, referrals, progress, evaluations, and aftercare records. Run it after `037_cicl_car_educational_reintegration.sql`.

## 039 CICL/CAR Legal Referral

`039_cicl_car_legal_referral.sql` adds the separate CICL/CAR Legal Referral non-monetary service, confidential legal intake, assessments, provider referral records, letters, appointments, tracking, follow-ups, and outcomes. Run it after `038_cicl_car_family_intervention.sql`.

## 040 CICL/CAR Psychological Support

`040_cicl_car_psychological_support.sql` adds the separate CICL/CAR Psychological Support non-monetary service, confidential intake, psychosocial assessments, support plans, provider directory, appointments, administrative session records, separate professional notes, referrals, evaluations, and aftercare. Run it after `039_cicl_car_legal_referral.sql`.

## 041 CICL/CAR Psychosocial Support

`041_cicl_car_psychosocial_support.sql` adds the separate CICL/CAR Psychosocial Support social/developmental service, strengths and interests intake, psychosocial assessments, support plans, developmental activities, attendance, progress sessions, referrals, evaluations, and aftercare. It remains distinct from Counseling and Psychological Support and contains no monetary fields. Run it after `040_cicl_car_psychological_support.sql`.

## 042 Move development beneficiary to Disaster-Affected Families/Individuals

`042_change_lanzaderasjezamae_to_disaster_affected.sql` creates or reuses the exact `Disaster-Affected Families/Individuals` category and moves only `lanzaderasjezamae@gmail.com`, the linked registration request, and linked assistance applications. Run it after `041_cicl_car_psychosocial_support.sql`.

## 043 Disaster Clothing and Hygiene Kit

`043_disaster_clothing_hygiene_kit.sql` adds the strictly non-monetary Clothing and Hygiene Kit service, disaster incidents, household impact intake, clothing/hygiene item requests, officer assessment, inventory allocation, distribution, and acknowledgment records. Run it after `042_change_lanzaderasjezamae_to_disaster_affected.sql`.

## 044 Remove Clothing and Hygiene Kit service

`044_remove_clothing_hygiene_kit_service.sql` keeps the functional singular Clothing and Hygiene Kit service active and deactivates only the duplicate legacy plural card, while preserving historical applications and review records. Run it after `043_disaster_clothing_hygiene_kit.sql`.

## 045 Disaster Emergency Relief Assistance

`045_disaster_emergency_relief_assistance.sql` adds the monetary Emergency Relief Assistance service under Disaster-Affected Families/Individuals, its disaster-specific extension record, and payroll, payout, and receipt tables. It reuses the existing configurable Cash Relief intake and officer/Administrator review flow. Run it after `044_remove_clothing_hygiene_kit_service.sql`.

## 046 Disaster Food Packs Assistance

`046_disaster_food_packs_assistance.sql` repairs/activates the existing Disaster Food Packs catalog entry and adds its idempotent documentary requirements; routes it through the existing non-monetary AICS Food workflow. Run it after `045_disaster_emergency_relief_assistance.sql`.
- `046_disaster_food_packs_assistance.sql` — repairs/activates the existing Disaster Food Packs catalog entry and adds its idempotent documentary requirements; routes it through the existing non-monetary AICS Food workflow.

## 048 Senior Citizens category for the development beneficiary

Run `048_change_lanzaderasjezamae_to_senior_citizens.sql` after `047_disaster_shelter.sql`. Following migration 042, it updates the category for `lanzaderasjezamae@gmail.com`, its linked registration requests and all linked assistance applications, including historical applications.
