-- =====================================================
-- Complete Document Requirements Setup
-- SDW SaaS - All Services Document Configuration
-- =====================================================

USE sans_digital_db;

-- =====================================================
-- 1. Driving License (Service ID: 5)
-- =====================================================
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(5, 'Learner License', 'learner_license', 'jpg,pdf', 2, 1, 'Valid learner license copy', 1),
(5, 'Medical Certificate', 'medical_cert', 'jpg,pdf', 2, 1, 'Form 1A from doctor', 2),
(5, 'Address Proof', 'address_proof', 'jpg,pdf', 2, 1, 'Electricity bill/Rental agreement', 3),
(5, 'Age Proof', 'age_proof', 'jpg,pdf', 2, 1, 'Birth certificate/10th memo', 4),
(5, 'Passport Size Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent photograph', 5);

-- =====================================================
-- 2. Bank & Financial Services (Service ID: 6)
-- =====================================================
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(6, 'PAN Card', 'pan_card', 'jpg,pdf', 2, 1, 'Self-attested PAN copy', 1),
(6, 'Aadhar Card', 'aadhar_card', 'jpg,pdf', 2, 1, 'Both sides of Aadhar', 2),
(6, 'Passport Size Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent photograph', 3),
(6, 'Income Proof', 'income_proof', 'jpg,pdf', 2, 0, 'Salary slip/ITR/Form 16', 4),
(6, 'Bank Statement', 'bank_statement', 'pdf', 2, 0, 'Last 6 months statement', 5),
(6, 'Signature', 'signature', 'jpg,jpeg,png', 1, 1, 'On white paper', 6);

-- =====================================================
-- 3. Job Placement & Online Work (Service ID: 7)
-- =====================================================
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(7, 'Resume/CV', 'resume_cv', 'pdf,doc,docx', 2, 1, 'Updated resume in PDF or Word format', 1),
(7, 'Educational Certificates', 'education_certs', 'jpg,pdf', 2, 1, 'All marksheet and certificates', 2),
(7, 'Experience Letters', 'experience_letters', 'jpg,pdf', 2, 0, 'Previous employment letters if any', 3),
(7, 'ID Proof', 'id_proof', 'jpg,pdf', 2, 1, 'Any government ID', 4),
(7, 'Passport Size Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'Professional photograph', 5),
(7, 'Skills Certificate', 'skills_cert', 'jpg,pdf', 2, 0, 'Training/course certificates', 6);

-- =====================================================
-- 4. School & College Admission (Service ID: 8)
-- =====================================================
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(8, '10th Marks Memo', 'marksheet_10', 'jpg,pdf', 2, 1, 'SSC marksheet', 1),
(8, '12th Marks Memo', 'marksheet_12', 'jpg,pdf', 2, 1, 'Intermediate marksheet', 2),
(8, 'Transfer Certificate', 'tc', 'jpg,pdf', 2, 1, 'TC from last institution', 3),
(8, 'Migration Certificate', 'migration_cert', 'jpg,pdf', 2, 0, 'If applicable', 4),
(8, 'Caste Certificate', 'caste_cert', 'jpg,pdf', 2, 0, 'SC/ST/OBC if applicable', 5),
(8, 'Income Certificate', 'income_cert', 'jpg,pdf', 2, 0, 'For fee concession', 6),
(8, 'Passport Size Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent photograph', 7),
(8, 'Aadhar Card Copy', 'aadhar_copy', 'jpg,pdf', 2, 1, 'Student Aadhar card', 8);

-- =====================================================
-- 5. Passport Seva (Service ID: 4) - Additional documents
-- =====================================================
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(4, 'Birth Certificate', 'birth_cert', 'jpg,pdf', 2, 1, 'Municipal corporation issued', 1),
(4, '10th Marks Memo', 'marksheet_10', 'jpg,pdf', 2, 1, 'For date of birth proof', 2),
(4, 'Aadhar Card', 'aadhar_card', 'jpg,pdf', 2, 1, 'Valid Aadhar copy', 3),
(4, 'Passport Size Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'White background, 2x2 inch', 4),
(4, 'Address Proof', 'address_proof', 'jpg,pdf', 2, 1, 'Electricity bill/Rental agreement', 5);

-- =====================================================
-- Verification Query
-- =====================================================
SELECT 
    s.service_name,
    COUNT(dr.id) as total_documents,
    SUM(CASE WHEN dr.is_required = 1 THEN 1 ELSE 0 END) as required_docs
FROM servicesand s
LEFT JOIN document_requirements dr ON s.id = dr.service_id
WHERE s.id IN (4, 5, 6, 7, 8)
GROUP BY s.id, s.service_name;
