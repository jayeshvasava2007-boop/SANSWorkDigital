-- =====================================================
-- Quick Database Setup - Document Requirements
-- SDW SaaS - Fix for missing tables
-- =====================================================

USE sans_digital_db;

-- =====================================================
-- 1. Create document_requirements table
-- =====================================================
CREATE TABLE IF NOT EXISTS document_requirements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    document_name VARCHAR(100) NOT NULL,
    document_code VARCHAR(50) NOT NULL,
    file_types VARCHAR(100) DEFAULT 'jpg,jpeg,png,pdf',
    max_size_mb INT DEFAULT 2,
    is_required BOOLEAN DEFAULT TRUE,
    description TEXT NULL,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES servicesand(id) ON DELETE CASCADE,
    INDEX idx_service (service_id),
    INDEX idx_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. Insert PAN Card documents (Service ID: 1)
-- =====================================================
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(1, 'Passport Size Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent photograph with white background', 1),
(1, 'Signature', 'signature', 'jpg,jpeg,png', 1, 1, 'Clear signature on white paper', 2),
(1, 'Aadhar Card Copy', 'aadhar_copy', 'jpg,pdf', 2, 1, 'Both sides of Aadhar card', 3);

-- =====================================================
-- 3. Insert School Admission documents (Service ID: 2)
-- =====================================================
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(2, '10th Marks Memo', 'marksheet_10', 'jpg,pdf', 2, 1, 'SSC marksheet', 1),
(2, '12th Marks Memo', 'marksheet_12', 'jpg,pdf', 2, 1, 'Intermediate marksheet', 2),
(2, 'Transfer Certificate', 'tc', 'jpg,pdf', 2, 1, 'TC from previous school', 3),
(2, 'Passport Size Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent photograph', 4);

-- =====================================================
-- 4. Insert Voter ID documents (Service ID: 3)
-- =====================================================
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(3, 'Address Proof', 'address_proof', 'jpg,pdf', 2, 1, 'Electricity bill/Rental agreement', 1),
(3, 'Age Proof', 'age_proof', 'jpg,pdf', 2, 1, 'Birth certificate/10th memo', 2),
(3, 'Passport Size Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent photograph', 3);

-- =====================================================
-- 5. Update service_requests to support dynamic fields
-- =====================================================
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS dynamic_fields JSON NULL COMMENT 'JSON of dynamic field values' AFTER personal_data;

-- =====================================================
-- 6. Create service_fields table (Optional - for advanced forms)
-- =====================================================
CREATE TABLE IF NOT EXISTS service_fields (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    field_label VARCHAR(100) NOT NULL,
    field_name VARCHAR(50) NOT NULL,
    field_type ENUM('text','textarea','date','email','number','select','radio','checkbox') NOT NULL DEFAULT 'text',
    options TEXT NULL,
    default_value VARCHAR(255) NULL,
    is_required BOOLEAN DEFAULT FALSE,
    description TEXT NULL,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES servicesand(id) ON DELETE CASCADE,
    INDEX idx_service (service_id),
    INDEX idx_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 7. Create summary view for easy management
-- =====================================================
CREATE OR REPLACE VIEW document_requirements_summary AS
SELECT 
    s.id as service_id,
    s.service_name,
    COUNT(dr.id) as total_documents,
    SUM(CASE WHEN dr.is_required = 1 THEN 1 ELSE 0 END) as required_documents,
    GROUP_CONCAT(CONCAT(dr.document_name, ' (', dr.file_types, ')') ORDER BY dr.display_order SEPARATOR ', ') as documents_list
FROM servicesand s
LEFT JOIN document_requirements dr ON s.id = dr.service_id
GROUP BY s.id, s.service_name;

-- =====================================================
-- Verification Queries
-- =====================================================

-- Check if tables exist
SELECT 'Tables created successfully!' as status;

-- View all document requirements
SELECT * FROM document_requirements ORDER BY service_id, display_order;

-- View summary
SELECT * FROM document_requirements_summary;
