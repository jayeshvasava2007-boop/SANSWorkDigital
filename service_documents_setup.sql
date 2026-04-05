-- =====================================================
-- DOCUMENT REQUIREMENTS SETUP
-- Sans Digital Work - SDW
-- Complete document requirements for all services
-- =====================================================

USE sans_digital_db;

-- Clear existing requirements (if any)
DELETE FROM document_requirements;

-- =====================================================
-- SERVICE 1: PAN Card (New & Correction) - ID: 1
-- =====================================================

-- New PAN Requirements
INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(1, 'Aadhaar Card', 'aadhaar_pan_new', 'Valid Aadhaar card (both sides)', TRUE, 'jpg,jpeg,png,pdf', 2, 1),
(1, 'Passport Size Photo', 'photo_pan_new', 'Recent passport size photograph', TRUE, 'jpg,jpeg,png', 1, 2),
(1, 'Signature', 'signature_pan_new', 'Scanned signature on white paper', TRUE, 'jpg,jpeg,png', 0.5, 3);

-- =====================================================
-- SERVICE 2: Aadhaar (New & Update) - ID: 2
-- =====================================================

-- New Aadhaar Requirements
INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(2, 'Birth Proof', 'birth_proof_aadhaar_new', 'Birth Certificate or School Leaving Certificate', TRUE, 'jpg,jpeg,png,pdf', 2, 1),
(2, 'Address Proof', 'address_proof_aadhaar_new', 'Light Bill / Ration Card / Rent Agreement', TRUE, 'jpg,jpeg,png,pdf', 2, 2),
(2, "Parents Aadhaar", 'parents_aadhaar_aadhaar_new', 'Parents Aadhaar card (for minors below 18)', FALSE, 'jpg,jpeg,png,pdf', 2, 3),
(2, 'Mobile Number', 'mobile_aadhaar_new', 'Mobile number linked with Aadhaar', TRUE, 'text', 0, 4);

-- Aadhaar Update Requirements
INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(2, 'Existing Aadhaar Card', 'existing_aadhaar_update', 'Front and back of current Aadhaar card', TRUE, 'jpg,jpeg,png,pdf', 2, 1),
(2, 'Supporting Document', 'supporting_doc_update', 'Document for change (Name/Address/DOB proof)', TRUE, 'jpg,jpeg,png,pdf', 2, 2),
(2, 'Mobile Number', 'mobile_aadhaar_update', 'Mobile number for OTP verification', TRUE, 'text', 0, 3);

-- =====================================================
-- SERVICE 3: Voter ID Card - ID: 3
-- =====================================================

INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(3, 'Aadhaar Card', 'aadhaar_voter', 'Valid Aadhaar card', TRUE, 'jpg,jpeg,png,pdf', 2, 1),
(3, 'Address Proof', 'address_proof_voter', 'Light Bill / Ration Card / Rent Agreement', TRUE, 'jpg,jpeg,png,pdf', 2, 2),
(3, 'Passport Size Photo', 'photo_voter', 'Recent passport size photograph', TRUE, 'jpg,jpeg,png', 1, 3),
(3, 'Age Proof', 'age_proof_voter', 'Birth Certificate / SSLC Certificate / PAN Card (must be 18+)', TRUE, 'jpg,jpeg,png,pdf', 2, 4),
(3, 'Mobile Number', 'mobile_voter', 'Active mobile number for OTP', TRUE, 'text', 0, 5);

-- =====================================================
-- SERVICE 4: Driving License - ID: 4
-- =====================================================

-- Learning License Requirements
INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(4, 'Aadhaar Card', 'aadhaar_dl_learning', 'Valid Aadhaar card', TRUE, 'jpg,jpeg,png,pdf', 2, 1),
(4, 'Age Proof', 'age_proof_dl_learning', 'Birth Certificate / School Leaving Certificate / PAN Card', TRUE, 'jpg,jpeg,png,pdf', 2, 2),
(4, 'Address Proof', 'address_proof_dl_learning', 'Aadhaar / Voter ID / Passport / Utility Bill', TRUE, 'jpg,jpeg,png,pdf', 2, 3),
(4, 'Passport Size Photo', 'photo_dl_learning', 'Recent passport size photograph', TRUE, 'jpg,jpeg,png', 1, 4),
(4, 'Mobile Number', 'mobile_dl_learning', 'Active mobile number', TRUE, 'text', 0, 5);

-- Permanent License Requirements (separate entries can be added if needed)
INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(4, 'Learning License', 'learning_license_permanent', 'Original Learning License (minimum 30 days old)', TRUE, 'jpg,jpeg,png,pdf', 2, 1),
(4, 'Aadhaar Card', 'aadhaar_dl_permanent', 'Valid Aadhaar card', TRUE, 'jpg,jpeg,png,pdf', 2, 2),
(4, 'Driving Test Slip', 'test_slip_dl_permanent', 'Driving test appointment slip', TRUE, 'jpg,jpeg,png,pdf', 2, 3);

-- =====================================================
-- SERVICE 5: Bank & Financial Services - ID: 5
-- =====================================================

-- Bank Account Opening
INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(5, 'Aadhaar Card', 'aadhaar_bank', 'Valid Aadhaar card', TRUE, 'jpg,jpeg,png,pdf', 2, 1),
(5, 'PAN Card', 'pan_bank', 'PAN card copy', TRUE, 'jpg,jpeg,png,pdf', 2, 2),
(5, 'Passport Size Photo', 'photo_bank', 'Recent passport size photograph', TRUE, 'jpg,jpeg,png', 1, 3),
(5, 'Mobile Number', 'mobile_bank', 'Active mobile number linked with Aadhaar', TRUE, 'text', 0, 4);

-- Loan / Insurance Services
INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(5, 'Aadhaar Card', 'aadhaar_finance', 'Valid Aadhaar card', TRUE, 'jpg,jpeg,png,pdf', 2, 1),
(5, 'PAN Card', 'pan_finance', 'PAN card copy', TRUE, 'jpg,jpeg,png,pdf', 2, 2),
(5, 'Income Proof', 'income_proof_finance', 'Salary slip / ITR / Form 16 / Bank Statement', TRUE, 'jpg,jpeg,png,pdf', 2, 3),
(5, 'Bank Statement', 'bank_statement_finance', 'Last 6 months bank statement', TRUE, 'jpg,jpeg,png,pdf', 2, 4),
(5, 'Passport Size Photo', 'photo_finance', 'Recent passport size photograph', TRUE, 'jpg,jpeg,png', 1, 5);

-- =====================================================
-- SERVICE 6: Job Placement & Online Work - ID: 6
-- =====================================================

INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(6, 'Resume / CV', 'cv_job', 'Updated resume/CV with photo', TRUE, 'pdf,doc,docx', 2, 1),
(6, 'Aadhaar Card', 'aadhaar_job', 'Valid Aadhaar card', TRUE, 'jpg,jpeg,png,pdf', 2, 2),
(6, 'PAN Card', 'pan_job', 'PAN card copy', TRUE, 'jpg,jpeg,png,pdf', 2, 3),
(6, 'Educational Certificates', 'education_job', 'Mark sheets / Degree certificates / Training certificates', TRUE, 'jpg,jpeg,png,pdf', 2, 4),
(6, 'Bank Details', 'bank_job', 'Bank account details for salary transfer', FALSE, 'jpg,jpeg,png,pdf', 2, 5),
(6, 'Passport Size Photo', 'photo_job', 'Recent passport size photograph', TRUE, 'jpg,jpeg,png', 1, 6);

-- =====================================================
-- SERVICE 7: School / College Admission - ID: 7
-- =====================================================

INSERT INTO document_requirements (service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) VALUES
(7, 'Aadhaar Card', 'aadhaar_admission', 'Student Aadhaar card', TRUE, 'jpg,jpeg,png,pdf', 2, 1),
(7, 'Birth Certificate', 'birth_cert_admission', 'Birth Certificate (for school admission)', TRUE, 'jpg,jpeg,png,pdf', 2, 2),
(7, 'School Leaving Certificate', 'lc_admission', 'Transfer Certificate / School Leaving Certificate', TRUE, 'jpg,jpeg,png,pdf', 2, 3),
(7, 'Marksheet', 'marksheet_admission', 'Previous year marksheet / report card', TRUE, 'jpg,jpeg,png,pdf', 2, 4),
(7, 'Passport Size Photo', 'photo_admission', 'Recent passport size photographs (2-4 copies)', TRUE, 'jpg,jpeg,png', 1, 5),
(7, 'Caste Certificate', 'caste_admission', 'Caste certificate (if applicable for reservation)', FALSE, 'jpg,jpeg,png,pdf', 2, 6),
(7, 'Parent Aadhaar', 'parent_aadhaar_admission', "Father's and Mother's Aadhaar cards", TRUE, 'jpg,jpeg,png,pdf', 2, 7);

-- =====================================================
-- Verification Query
-- =====================================================
SELECT 
    s.service_name,
    dr.document_name,
    dr.document_code,
    dr.description,
    CASE WHEN dr.is_required = 1 THEN 'Required' ELSE 'Optional' END as requirement_type,
    dr.file_types,
    dr.max_size_mb,
    dr.display_order
FROM document_requirements dr
JOIN servicesand s ON dr.service_id = s.id
ORDER BY dr.service_id, dr.display_order;

-- =====================================================
-- Summary
-- =====================================================
SELECT 
    s.service_name,
    COUNT(dr.id) as total_documents,
    SUM(CASE WHEN dr.is_required = 1 THEN 1 ELSE 0 END) as required_count,
    SUM(CASE WHEN dr.is_required = 0 THEN 1 ELSE 0 END) as optional_count
FROM servicesand s
LEFT JOIN document_requirements dr ON s.id = dr.service_id
GROUP BY s.id, s.service_name
ORDER BY s.id;
