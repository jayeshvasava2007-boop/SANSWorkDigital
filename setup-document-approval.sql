-- =====================================================
-- DOCUMENT APPROVAL SYSTEM - Database Setup
-- Adds approval workflow for admin-uploaded documents
-- =====================================================

USE sans_digital_db;

-- Add approval columns to service_requests table if not exist
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS documents_json JSON NULL COMMENT 'Uploaded documents in JSON format' AFTER personal_data;

ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending' COMMENT 'Document approval status' AFTER documents_json;

ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS approved_by INT NULL COMMENT 'Admin who approved' AFTER approval_status;

ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS approved_at TIMESTAMP NULL COMMENT 'Approval timestamp' AFTER approved_by;

ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS rejection_reason TEXT NULL COMMENT 'Reason for rejection' AFTER approved_at;

-- Create indexes for approval queries
CREATE INDEX IF NOT EXISTS idx_approval_status ON service_requests(approval_status);
CREATE INDEX IF NOT EXISTS idx_approved_by ON service_requests(approved_by);
CREATE INDEX IF NOT EXISTS idx_approved_at ON service_requests(approved_at);

-- Create document approval log table
CREATE TABLE IF NOT EXISTS document_approval_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    admin_id INT NOT NULL,
    action ENUM('approved', 'rejected', 'revision_requested') NOT NULL,
    previous_status VARCHAR(50) NULL,
    new_status VARCHAR(50) NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_request_id (request_id),
    INDEX idx_admin_id (admin_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create view for pending approvals
CREATE OR REPLACE VIEW vw_pending_approvals AS
SELECT 
    sr.id as request_id,
    u.name as customer_name,
    u.email as customer_email,
    u.phone as customer_phone,
    s.service_name,
    sr.documents_json,
    sr.approval_status,
    sr.created_at as submission_date,
    DATEDIFF(NOW(), sr.created_at) as days_pending,
    COUNT(dal.id) as revision_count
FROM service_requests sr
JOIN users u ON sr.user_id = u.id
JOIN servicesand s ON sr.service_id = s.id
LEFT JOIN document_approval_log dal ON sr.id = dal.request_id
WHERE sr.approval_status = 'pending'
GROUP BY sr.id
ORDER BY sr.created_at ASC;

-- Create view for approved documents (public view)
CREATE OR REPLACE VIEW vw_approved_documents AS
SELECT 
    sr.id as request_id,
    u.name as customer_name,
    s.service_name,
    sr.documents_json,
    sr.approved_at,
    a.full_name as approved_by_name
FROM service_requests sr
JOIN users u ON sr.user_id = u.id
JOIN servicesand s ON sr.service_id = s.id
JOIN admins a ON sr.approved_by = a.id
WHERE sr.approval_status = 'approved'
ORDER BY sr.approved_at DESC;

-- Verify columns added
SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    IS_NULLABLE, 
    COLUMN_DEFAULT,
    COLUMN_COMMENT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'sans_digital_db'
AND TABLE_NAME = 'service_requests'
AND COLUMN_NAME IN ('documents_json', 'approval_status', 'approved_by', 'approved_at', 'rejection_reason')
ORDER BY ORDINAL_POSITION;

-- Show approval statistics
SELECT 
    approval_status,
    COUNT(*) as count,
    MIN(created_at) as oldest,
    MAX(created_at) as newest
FROM service_requests
GROUP BY approval_status;

-- =====================================================
-- Sample Data for Testing
-- =====================================================

-- Update existing records to have approval status
UPDATE service_requests 
SET approval_status = 'approved',
    approved_by = 1,
    approved_at = NOW()
WHERE approval_status = 'pending' 
AND id <= 3;

-- Insert sample pending approval
INSERT INTO service_requests (user_id, service_id, payment_status, application_status, amount, approval_status, documents_json, created_at)
SELECT 
    u.id,
    1,
    'success',
    'Pending',
    450.00,
    'pending',
    JSON_OBJECT(
        'aadhar_front', 'front_123456.jpg',
        'aadhar_back', 'back_123456.jpg',
        'pan_card', 'pan_123456.pdf'
    ),
    NOW()
FROM users u 
WHERE u.email = 'test@example.com'
LIMIT 1;

-- =====================================================
-- End of Document Approval System Setup
-- =====================================================
