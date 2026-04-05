-- =====================================================
-- Service-Wise Document Requirements System
-- SDW SaaS - Dynamic Document Upload
-- =====================================================

USE sans_digital_db;

-- =====================================================
-- Table: document_requirements (Service-wise doc list)
-- =====================================================
CREATE TABLE IF NOT EXISTS document_requirements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    document_name VARCHAR(100) NOT NULL COMMENT 'Display name of document',
    document_code VARCHAR(50) NOT NULL COMMENT 'Internal code e.g., photo, sign, aadhar',
    file_types VARCHAR(100) DEFAULT 'jpg,jpeg,png,pdf' COMMENT 'Allowed extensions',
    max_size_mb INT DEFAULT 2 COMMENT 'Max file size in MB',
    is_required BOOLEAN DEFAULT TRUE,
    description TEXT NULL,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES servicesand(id) ON DELETE CASCADE,
    INDEX idx_service (service_id),
    INDEX idx_code (document_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Update service_requests for multiple documents
-- =====================================================
ALTER TABLE service_requests 
ADD COLUMN uploaded_documents JSON NULL COMMENT 'JSON array of uploaded file paths' AFTER aadhar_image_path;

-- =====================================================
-- Insert default document requirements for services
-- =====================================================

-- PAN Card Service (Assuming service_id = 1)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(1, 'Passport Size Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent passport-sized photograph with white background', 1),
(1, 'Signature', 'signature', 'jpg,jpeg,png', 1, 1, 'Scan of signature on white paper', 2),
(1, 'Aadhar Card Copy', 'aadhar_copy', 'jpg,jpeg,png,pdf', 2, 1, 'Both sides of Aadhar card', 3);

-- School Admission (Assuming service_id = 2)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(2, '10th Marksheet', 'marksheet_10', 'jpg,jpeg,png,pdf', 2, 1, 'Clear scan of 10th standard marksheet', 1),
(2, '12th Marksheet', 'marksheet_12', 'jpg,jpeg,png,pdf', 2, 1, 'Clear scan of 12th standard marksheet', 2),
(2, 'Leaving Certificate', 'leaving_cert', 'jpg,jpeg,png,pdf', 2, 1, 'TC/College leaving certificate', 3),
(2, 'Passport Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent passport-sized photograph', 4);

-- Voter ID (Assuming service_id = 3)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(3, 'Address Proof', 'address_proof', 'jpg,jpeg,png,pdf', 2, 1, 'Electricity bill/Rental agreement/Aadhar', 1),
(3, 'Age Proof', 'age_proof', 'jpg,jpeg,png,pdf', 2, 1, 'Birth certificate/10th marksheet/PAN', 2),
(3, 'Passport Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent passport-sized photograph', 3);

-- Passport Seva (Assuming service_id = 4)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(4, 'Birth Certificate', 'birth_cert', 'jpg,jpeg,png,pdf', 2, 1, 'Municipal corporation birth certificate', 1),
(5, '10th Marksheet', 'marksheet_10', 'jpg,jpeg,png,pdf', 2, 1, 'For address and date of birth proof', 2),
(4, 'Aadhar Card', 'aadhar', 'jpg,jpeg,png,pdf', 2, 1, 'Both sides of Aadhar card', 3),
(4, 'Passport Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent passport-sized photograph with white background', 4);

-- Driving License (Assuming service_id = 5)
INSERT INTO document_requirements (service_id, document_name, document_code, file_types, max_size_mb, is_required, description, display_order)
VALUES 
(5, 'Learner License', 'learner_license', 'jpg,jpeg,png,pdf', 2, 1, 'Valid learner license copy', 1),
(5, 'Medical Certificate', 'medical_cert', 'jpg,jpeg,png,pdf', 2, 1, 'Form 1A from doctor', 2),
(5, 'Address Proof', 'address_proof', 'jpg,jpeg,png,pdf', 2, 1, 'Ration card/Electricity bill/Aadhar', 3),
(5, 'Age Proof', 'age_proof', 'jpg,jpeg,png,pdf', 2, 1, 'Birth certificate/10th marksheet', 4),
(5, 'Passport Photo', 'photo', 'jpg,jpeg,png', 1, 1, 'Recent passport-sized photograph', 5);

-- =====================================================
-- View: Service Documents Summary
-- =====================================================
CREATE OR REPLACE VIEW service_document_summary AS
SELECT 
    s.id as service_id,
    s.service_name,
    COUNT(dr.id) as total_documents_required,
    GROUP_CONCAT(dr.document_name ORDER BY dr.display_order SEPARATOR ', ') as required_documents_list
FROM servicesand s
LEFT JOIN document_requirements dr ON s.id = dr.service_id
WHERE s.status = 'active'
GROUP BY s.id, s.service_name;
