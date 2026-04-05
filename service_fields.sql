-- =====================================================
-- Service Fields - Dynamic Form Fields System
-- SDW SaaS - Custom fields per service
-- =====================================================

USE sans_digital_db;

-- =====================================================
-- Table: service_fields (Dynamic form fields)
-- =====================================================
CREATE TABLE IF NOT EXISTS service_fields (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    field_label VARCHAR(100) NOT NULL COMMENT 'Display label',
    field_name VARCHAR(50) NOT NULL COMMENT 'Internal field name (no spaces)',
    field_type ENUM('text', 'textarea', 'date', 'email', 'number', 'select', 'radio', 'checkbox') NOT NULL DEFAULT 'text',
    options TEXT NULL COMMENT 'Comma-separated options for select/radio',
    default_value VARCHAR(255) NULL,
    is_required BOOLEAN DEFAULT FALSE,
    description TEXT NULL COMMENT 'Help text/description',
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES servicesand(id) ON DELETE CASCADE,
    INDEX idx_service (service_id),
    INDEX idx_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Update service_requests to support dynamic fields
-- =====================================================
ALTER TABLE service_requests 
ADD COLUMN dynamic_fields JSON NULL COMMENT 'JSON of dynamic field values' AFTER personal_data;

-- =====================================================
-- Insert sample fields for PAN Card service (ID: 1)
-- =====================================================
INSERT INTO service_fields (service_id, field_label, field_name, field_type, is_required, description, display_order)
VALUES 
(1, 'Father''s Name', 'father_name', 'text', 1, 'As per Aadhar card', 1),
(1, 'Mother''s Name', 'mother_name', 'text', 1, 'As per Aadhar card', 2),
(1, 'Marital Status', 'marital_status', 'select', 1, '', 3),
(1, 'Are you a Government Employee?', 'is_govt_employee', 'radio', 1, 'Select Yes or No', 4);

-- Add options for marital status
UPDATE service_fields 
SET options = 'Single,Married,Divorced,Widowed' 
WHERE service_id = 1 AND field_name = 'marital_status';

-- Add options for government employee
UPDATE service_fields 
SET options = 'Yes,No' 
WHERE service_id = 1 AND field_name = 'is_govt_employee';

-- =====================================================
-- Sample fields for School Admission (ID: 2)
-- =====================================================
INSERT INTO service_fields (service_id, field_label, field_name, field_type, is_required, description, display_order)
VALUES 
(2, 'Student Name', 'student_name', 'text', 1, 'Full name of student', 1),
(2, 'Previous School Name', 'previous_school', 'text', 1, 'Name of last attended school', 2),
(2, 'Class Applying For', 'class_applying', 'select', 1, '', 3),
(2, 'Date of Birth', 'dob_student', 'date', 1, 'As per birth certificate', 4),
(2, 'Blood Group', 'blood_group', 'select', 0, 'If known', 5),
(2, 'Any Medical Conditions?', 'medical_conditions', 'textarea', 0, 'Please specify if any', 6);

-- Add class options
UPDATE service_fields 
SET options = 'Nursery,LKG,UKG,Class 1,Class 2,Class 3,Class 4,Class 5,Class 6,Class 7,Class 8,Class 9,Class 10,Class 11,Class 12' 
WHERE service_id = 2 AND field_name = 'class_applying';

-- Add blood group options
UPDATE service_fields 
SET options = 'A+,A-,B+,B-,AB+,AB-,O+,O-' 
WHERE service_id = 2 AND field_name = 'blood_group';

-- =====================================================
-- Sample fields for Voter ID (ID: 3)
-- =====================================================
INSERT INTO service_fields (service_id, field_label, field_name, field_type, is_required, description, display_order)
VALUES 
(3, 'Full Name', 'applicant_name', 'text', 1, 'As per Aadhar', 1),
(3, 'Husband/Wife Name', 'spouse_name', 'text', 1, 'Relationship details', 2),
(3, 'Relation Type', 'relation_type', 'select', 1, '', 3),
(3, 'Age', 'age', 'number', 1, 'Current age in years', 4),
(3, 'Already have Voter ID?', 'has_voter_id', 'radio', 1, 'Select if previously registered', 5),
(3, 'Disability (if any)', 'disability', 'text', 0, 'Specify if applicable', 6);

-- Add relation options
UPDATE service_fields 
SET options = 'Husband,Wife,Father,Mother,Guardian' 
WHERE service_id = 3 AND field_name = 'relation_type';

-- =====================================================
-- View: Service Fields Summary
-- =====================================================
CREATE OR REPLACE VIEW service_fields_summary AS
SELECT 
    s.id as service_id,
    s.service_name,
    COUNT(sf.id) as total_fields,
    SUM(CASE WHEN sf.is_required = 1 THEN 1 ELSE 0 END) as required_fields,
    GROUP_CONCAT(CONCAT(sf.field_label, ' (', sf.field_type, ')') ORDER BY sf.display_order SEPARATOR ', ') as fields_list
FROM servicesand s
LEFT JOIN service_fields sf ON s.id = sf.service_id
GROUP BY s.id, s.service_name;
