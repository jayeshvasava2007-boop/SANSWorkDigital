-- =====================================================
-- COMPLETE DOCUMENT REQUIREMENTS SETUP
-- All Services with Professional Document Mapping
-- Sans Digital Work - SDW
-- =====================================================

USE sans_digital_db;

-- Clear ALL existing requirements first
DELETE FROM document_requirements;

-- =====================================================
-- SERVICE 1: PAN Card (New & Changes)
-- =====================================================
INSERT INTO document_requirements 
(service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) 
VALUES
(1, 'Aadhaar Card', 'aadhaar_pan', 'Valid Aadhaar card copy', 1, 'jpg,jpeg,png,pdf', 2, 1),
(1, 'Passport Size Photo', 'photo_pan', 'Recent passport size photograph', 1, 'jpg,jpeg,png', 1, 2),
(1, 'Signature', 'signature_pan', 'Scanned signature on white paper', 1, 'jpg,jpeg,png', 0.5, 3);

-- =====================================================
-- SERVICE 2: Aadhaar Card (New & Update)
-- =====================================================
INSERT INTO document_requirements 
(service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) 
VALUES
(2, 'Aadhaar Card', 'aadhaar_base', 'Existing Aadhaar card (both sides)', 1, 'jpg,jpeg,png,pdf', 2, 1),
(2, 'Address Proof', 'address_proof', 'Light Bill / Ration Card / Rent Agreement', 1, 'jpg,jpeg,png,pdf', 2, 2);

-- =====================================================
-- SERVICE 3: Voter ID Card
-- =====================================================
INSERT INTO document_requirements 
(service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) 
VALUES
(3, 'Aadhaar Card', 'aadhaar_voter', 'Valid Aadhaar card', 1, 'jpg,jpeg,png,pdf', 2, 1),
(3, 'Address Proof', 'address_voter', 'Address proof document', 1, 'jpg,jpeg,png,pdf', 2, 2),
(3, 'Passport Size Photo', 'photo_voter', 'Recent passport size photograph', 1, 'jpg,jpeg,png', 1, 3),
(3, 'Age Proof', 'age_proof_voter', 'Birth Certificate / SSLC / PAN Card (Must be 18+)', 1, 'jpg,jpeg,png,pdf', 2, 4);

-- =====================================================
-- SERVICE 4: Driving License
-- =====================================================
-- Learning License
INSERT INTO document_requirements 
(service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) 
VALUES
(4, 'Aadhaar Card', 'aadhaar_dl', 'Valid Aadhaar card', 1, 'jpg,jpeg,png,pdf', 2, 1),
(4, 'Passport Size Photo', 'photo_dl', 'Recent passport size photograph', 1, 'jpg,jpeg,png', 1, 2),
(4, 'Signature', 'signature_dl', 'Scanned signature', 1, 'jpg,jpeg,png', 0.5, 3),
(4, 'Learner License', 'learner_license', 'Learner License (if applicable)', 0, 'jpg,jpeg,png,pdf', 2, 4),
(4, 'Address Proof', 'address_dl', 'Address proof document', 1, 'jpg,jpeg,png,pdf', 2, 5),
(4, 'Age Proof', 'age_proof_dl', 'Birth Certificate / School Leaving Certificate / PAN Card', 1, 'jpg,jpeg,png,pdf', 2, 6);

-- =====================================================
-- SERVICE 5: Bank & Financial Services
-- =====================================================
INSERT INTO document_requirements 
(service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) 
VALUES
(5, 'PAN Card', 'pan_bank', 'PAN card copy', 1, 'jpg,jpeg,png,pdf', 2, 1),
(5, 'Aadhaar Card', 'aadhaar_bank', 'Valid Aadhaar card', 1, 'jpg,jpeg,png,pdf', 2, 2),
(5, 'Bank Statement', 'bank_statement', 'Last 6 months bank statement', 1, 'pdf', 2, 3),
(5, 'Passport Size Photo', 'photo_bank', 'Recent passport size photograph', 1, 'jpg,jpeg,png', 1, 4);

-- =====================================================
-- SERVICE 6: Job Placement & Online Work
-- =====================================================
INSERT INTO document_requirements 
(service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) 
VALUES
(6, 'Resume / CV', 'cv_job', 'Updated resume/CV with photo', 1, 'pdf,doc,docx', 2, 1),
(6, 'Passport Size Photo', 'photo_job', 'Recent passport size photograph', 1, 'jpg,jpeg,png', 1, 2),
(6, 'Aadhaar Card', 'aadhaar_job', 'Valid Aadhaar card', 1, 'jpg,jpeg,png,pdf', 2, 3),
(6, 'Education Certificates', 'education_job', 'Mark sheets / Degree certificates / Training certificates', 1, 'jpg,jpeg,png,pdf', 2, 4),
(6, 'Mobile Number', 'mobile_job', 'Active mobile number for OTP verification', 1, 'text', 0, 5);

-- =====================================================
-- SERVICE 7: School & College Admission
-- =====================================================
INSERT INTO document_requirements 
(service_id, document_name, document_code, description, is_required, file_types, max_size_mb, display_order) 
VALUES
(7, '10th Marksheet', 'marksheet_10', '10th Standard Mark Sheet', 1, 'jpg,jpeg,png,pdf', 2, 1),
(7, '12th Marksheet', 'marksheet_12', '12th Standard Mark Sheet', 1, 'jpg,jpeg,png,pdf', 2, 2),
(7, 'Transfer Certificate (TC)', 'tc_admission', 'School Leaving Certificate / Transfer Certificate', 1, 'jpg,jpeg,png,pdf', 2, 3),
(7, 'Passport Size Photo', 'photo_admission', 'Recent passport size photographs (2-4 copies)', 1, 'jpg,jpeg,png', 1, 4),
(7, 'Aadhaar Card', 'aadhaar_admission', 'Student Aadhaar card', 1, 'jpg,jpeg,png,pdf', 2, 5);
