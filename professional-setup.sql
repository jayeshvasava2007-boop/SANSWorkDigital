-- =====================================================
-- PROFESSIONAL DOCUMENT MANAGEMENT SYSTEM - COMPLETE SETUP
-- SDW SaaS - Enterprise-Grade Configuration
-- =====================================================

USE sans_digital_db;

-- =====================================================
-- SECTION 1: CORE TABLES CREATION
-- =====================================================

-- 1.1 Document Requirements Table (if not exists)
CREATE TABLE IF NOT EXISTS document_requirements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    document_name VARCHAR(100) NOT NULL,
    document_code VARCHAR(50) NOT NULL,
    file_types VARCHAR(100) DEFAULT 'jpg,jpeg,png,pdf',
    max_size_mb INT DEFAULT 2,
    is_required TINYINT(1) DEFAULT 1,
    description TEXT NULL,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES servicesand(id) ON DELETE CASCADE,
    INDEX idx_service (service_id),
    INDEX idx_order (display_order),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.2 Service Fields Table (for dynamic form fields)
CREATE TABLE IF NOT EXISTS service_fields (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    field_label VARCHAR(100) NOT NULL,
    field_name VARCHAR(50) NOT NULL,
    field_type ENUM('text','textarea','date','email','number','select','radio','checkbox') NOT NULL DEFAULT 'text',
    options TEXT NULL,
    default_value VARCHAR(255) NULL,
    is_required TINYINT(1) DEFAULT 0,
    description TEXT NULL,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES servicesand(id) ON DELETE CASCADE,
    INDEX idx_service (service_id),
    INDEX idx_order (display_order),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- SECTION 2: SERVICE REQUESTS TABLE ENHANCEMENT
-- =====================================================

-- Add dynamic_fields column if not exists
SET @dbname = DATABASE();
SET @tablename = 'service_requests';
SET @columnname = 'dynamic_fields';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' JSON NULL COMMENT \'JSON of dynamic field values\' AFTER personal_data')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Add uploaded_documents column if not exists
SET @columnname = 'uploaded_documents';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' JSON NULL COMMENT \'JSON array of uploaded file paths\' AFTER dynamic_fields')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- =====================================================
-- SECTION 3: COMPREHENSIVE DOCUMENT DATA INSERTION
-- =====================================================

-- 3.1 PAN Card Services (Service ID: 1)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order) VALUES
(1, 'Passport Size Photograph', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent color photograph with white background (2x2 inch)', 1),
(2, 'Scanned Signature', 'signature', 'jpg,jpeg,png', 1, 1, 'Clear signature on plain white paper', 2),
(1, 'Aadhar Card Copy', 'aadhar_copy', 'jpg,pdf', 2, 1, 'Both front and back sides of Aadhar card', 3)
ON DUPLICATE KEY UPDATE document_name=document_name;

-- 3.2 School Admission (Service ID: 2)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order) VALUES
(2, 'SSC/10th Marks Memo', 'marksheet_10', 'jpg,pdf', 2, 1, 'Original or attested copy of 10th class marksheet', 1),
(2, 'Intermediate/12th Marks Memo', 'marksheet_12', 'jpg,pdf', 2, 1, 'Original or attested copy of 12th class marksheet', 2),
(2, 'Transfer Certificate', 'tc', 'jpg,pdf', 2, 1, 'TC from last attended institution', 3),
(2, 'Passport Size Photograph', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent color photographs (minimum 4)', 4)
ON DUPLICATE KEY UPDATE document_name=document_name;

-- 3.3 Voter ID Services (Service ID: 3)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order) VALUES
(3, 'Address Proof', 'address_proof', 'jpg,pdf', 2, 1, 'Electricity bill / Water bill / Rental agreement (not older than 3 months)', 1),
(3, 'Age Proof', 'age_proof', 'jpg,pdf', 2, 1, 'Birth certificate / 10th memo / PAN card', 2),
(3, 'Passport Size Photograph', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent color photograph', 3)
ON DUPLICATE KEY UPDATE document_name=document_name;

-- 3.4 Passport Seva (Service ID: 4)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order) VALUES
(4, 'Birth Certificate', 'birth_cert', 'jpg,pdf', 2, 1, 'Municipal corporation issued birth certificate', 1),
(4, '10th Class Marks Memo', 'marksheet_10', 'jpg,pdf', 2, 1, 'For date of birth verification', 2),
(4, 'Aadhar Card Copy', 'aadhar_card', 'jpg,pdf', 2, 1, 'Valid Aadhar card (both sides)', 3),
(4, 'Passport Size Photograph', 'photo', 'jpg,jpeg,png', 1, 1, 'White background, 2x2 inch size, matte finish', 4),
(4, 'Address Proof', 'address_proof', 'jpg,pdf', 2, 1, 'Electricity bill / Water bill / Rental agreement', 5)
ON DUPLICATE KEY UPDATE document_name=document_name;

-- 3.5 Driving License (Service ID: 5)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order) VALUES
(5, 'Learner License Original', 'learner_license', 'jpg,pdf', 2, 1, 'Valid learner license (minimum 30 days old)', 1),
(5, 'Medical Certificate Form 1A', 'medical_cert', 'jpg,pdf', 2, 1, 'Form 1A from registered medical practitioner', 2),
(5, 'Address Proof', 'address_proof', 'jpg,pdf', 2, 1, 'Electricity bill / Water bill / Rental agreement / Aadhar', 3),
(5, 'Age Proof', 'age_proof', 'jpg,pdf', 2, 1, 'Birth certificate / 10th memo / PAN card / Passport', 4),
(5, 'Passport Size Photograph', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent color photographs (minimum 6)', 5)
ON DUPLICATE KEY UPDATE document_name=document_name;

-- 3.6 Bank & Financial Services (Service ID: 6)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order) VALUES
(6, 'PAN Card Copy', 'pan_card', 'jpg,pdf', 2, 1, 'Self-attested PAN card copy', 1),
(6, 'Aadhar Card Copy', 'aadhar_card', 'jpg,pdf', 2, 1, 'Both sides of Aadhar card', 2),
(6, 'Passport Size Photograph', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent color photographs', 3),
(6, 'Income Proof', 'income_proof', 'jpg,pdf', 2, 0, 'Salary slip / ITR acknowledgement / Form 16 (Optional)', 4),
(6, 'Bank Account Statement', 'bank_statement', 'pdf', 2, 0, 'Last 6 months account statement (Optional)', 5),
(6, 'Scanned Signature', 'signature', 'jpg,jpeg,png', 1, 1, 'Clear signature on white paper', 6)
ON DUPLICATE KEY UPDATE document_name=document_name;

-- 3.7 Job Placement & Online Work (Service ID: 7)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order) VALUES
(7, 'Resume / Curriculum Vitae', 'resume_cv', 'pdf,doc,docx', 2, 1, 'Updated resume in PDF or MS Word format', 1),
(7, 'Educational Certificates', 'education_certs', 'jpg,pdf', 2, 1, 'All marksheets and degree certificates', 2),
(7, 'Experience / Relieving Letters', 'experience_letters', 'jpg,pdf', 2, 0, 'Previous employment documents (if applicable)', 3),
(7, 'Government ID Proof', 'id_proof', 'jpg,pdf', 2, 1, 'Any valid government issued ID', 4),
(7, 'Professional Photograph', 'photo', 'jpg,jpeg,png', 1, 1, 'Formal attire, white background', 5),
(7, 'Skills / Training Certificates', 'skills_cert', 'jpg,pdf', 2, 0, 'Relevant course completion certificates (Optional)', 6)
ON DUPLICATE KEY UPDATE document_name=document_name;

-- 3.8 School & College Admission (Service ID: 8)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order) VALUES
(8, 'SSC/10th Marks Memo', 'marksheet_10', 'jpg,pdf', 2, 1, 'Original or attested copy', 1),
(8, 'Intermediate/12th Marks Memo', 'marksheet_12', 'jpg,pdf', 2, 1, 'Original or attested copy', 2),
(8, 'Transfer Certificate', 'tc', 'jpg,pdf', 2, 1, 'From last attended institution', 3),
(8, 'Migration Certificate', 'migration_cert', 'jpg,pdf', 2, 0, 'If applicable for inter-state admissions', 4),
(8, 'Caste / Category Certificate', 'caste_cert', 'jpg,pdf', 2, 0, 'SC/ST/OBC/EWS certificate (if applicable)', 5),
(8, 'Income Certificate', 'income_cert', 'jpg,pdf', 2, 0, 'For fee concession purposes', 6),
(8, 'Passport Size Photographs', 'photo', 'jpg,jpeg,png', 1, 1, 'Minimum 8 recent color photographs', 7),
(8, 'Student Aadhar Card Copy', 'aadhar_copy', 'jpg,pdf', 2, 1, 'Valid Aadhar card of student', 8)
ON DUPLICATE KEY UPDATE document_name=document_name;

-- =====================================================
-- SECTION 4: DYNAMIC FORM FIELDS DATA
-- =====================================================

-- 4.1 PAN Card Dynamic Fields
INSERT INTO service_fields (service_id, field_label, field_name, field_type, options, is_required, description, display_order) VALUES
(1, "Father's Full Name", 'father_name', 'text', NULL, 1, 'As mentioned in Aadhar card', 1),
(1, "Mother's Full Name", 'mother_name', 'text', NULL, 1, 'As mentioned in Aadhar card', 2),
(1, 'Marital Status', 'marital_status', 'select', 'Single,Married,Divorced,Widowed', 1, '', 3),
(1, 'Are you a Government Employee?', 'is_govt_employee', 'radio', 'Yes,No', 1, '', 4)
ON DUPLICATE KEY UPDATE field_label=field_label;

-- 4.2 School Admission Dynamic Fields
INSERT INTO service_fields (service_id, field_label, field_name, field_type, options, is_required, description, display_order) VALUES
(2, 'Student Full Name', 'student_name', 'text', NULL, 1, 'As per birth certificate', 1),
(2, 'Previous School Name', 'previous_school', 'text', NULL, 1, 'Name of last attended school', 2),
(2, 'Class Applying For', 'class_applying', 'select', 'Nursery,LKG,UKG,Class 1,Class 2,Class 3,Class 4,Class 5,Class 6,Class 7,Class 8,Class 9,Class 10,Class 11,Class 12', 1, '', 3),
(2, "Date of Birth", 'dob_student', 'date', NULL, 1, 'As per birth certificate', 4),
(2, 'Blood Group', 'blood_group', 'select', 'A+,A-,B+,B-,AB+,AB-,O+,O-', 0, 'If known', 5),
(2, 'Any Medical Conditions?', 'medical_conditions', 'textarea', NULL, 0, 'Please specify allergies or chronic conditions', 6)
ON DUPLICATE KEY UPDATE field_label=field_label;

-- 4.3 Voter ID Dynamic Fields
INSERT INTO service_fields (service_id, field_label, field_name, field_type, options, is_required, description, display_order) VALUES
(3, 'Applicant Full Name', 'applicant_name', 'text', NULL, 1, 'As per Aadhar card', 1),
(3, 'Husband/Wife/Father Name', 'spouse_name', 'text', NULL, 1, 'Relationship details', 2),
(3, 'Relation Type', 'relation_type', 'select', 'Husband,Wife,Father,Mother,Guardian', 1, '', 3),
(3, 'Current Age (years)', 'age', 'number', NULL, 1, 'Complete years', 4),
(3, 'Already have Voter ID?', 'has_voter_id', 'radio', 'Yes,No', 1, 'Select if previously registered', 5)
ON DUPLICATE KEY UPDATE field_label=field_label;

-- =====================================================
-- SECTION 5: ANALYTICS VIEWS
-- =====================================================

-- 5.1 Document Requirements Summary View
CREATE OR REPLACE VIEW document_requirements_summary AS
SELECT 
    s.id as service_id,
    s.service_name,
    s.status as service_status,
    COUNT(dr.id) as total_documents,
    SUM(CASE WHEN dr.is_required = 1 THEN 1 ELSE 0 END) as required_documents,
    SUM(CASE WHEN dr.is_required = 0 THEN 1 ELSE 0 END) as optional_documents,
    GROUP_CONCAT(
        CONCAT(dr.document_name, ' (', dr.file_types, ', ', dr.max_size_mb, 'MB)') 
        ORDER BY dr.display_order 
        SEPARATOR ', '
    ) as documents_list
FROM servicesand s
LEFT JOIN document_requirements dr ON s.id = dr.service_id AND dr.is_active = 1
GROUP BY s.id, s.service_name, s.status;

-- 5.2 Service Fields Summary View
CREATE OR REPLACE VIEW service_fields_summary AS
SELECT 
    s.id as service_id,
    s.service_name,
    COUNT(sf.id) as total_fields,
    SUM(CASE WHEN sf.is_required = 1 THEN 1 ELSE 0 END) as required_fields,
    GROUP_CONCAT(
        CONCAT(sf.field_label, ' [', sf.field_type, ']') 
        ORDER BY sf.display_order 
        SEPARATOR ', '
    ) as fields_list
FROM servicesand s
LEFT JOIN service_fields sf ON s.id = sf.service_id AND sf.is_active = 1
GROUP BY s.id, s.service_name;

-- =====================================================
-- SECTION 6: VERIFICATION QUERIES
-- =====================================================

-- Verify all configurations
SELECT 
    'Document Requirements by Service' as report_title,
    service_name,
    total_documents,
    required_documents,
    optional_documents
FROM document_requirements_summary
ORDER BY service_id;

SELECT 
    'Dynamic Form Fields by Service' as report_title,
    service_name,
    total_fields,
    required_fields
FROM service_fields_summary
ORDER BY service_id;

-- Final status message
SELECT '✅ PROFESSIONAL DOCUMENT MANAGEMENT SYSTEM - SETUP COMPLETED SUCCESSFULLY!' as status;
