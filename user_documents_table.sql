-- =====================================================
-- User Documents Table
-- For tracking uploaded documents and admin verification
-- =====================================================

USE sans_digital_db;

-- Create user_documents table if not exists
CREATE TABLE IF NOT EXISTS user_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    service_request_id INT NOT NULL,
    document_id INT NOT NULL COMMENT 'References document_requirements.id',
    file_name VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) COMMENT 'Original uploaded filename',
    file_path VARCHAR(500) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_remark TEXT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    verified_at TIMESTAMP NULL,
    verified_by INT COMMENT 'Admin ID who verified',
    INDEX idx_user (user_id),
    INDEX idx_service_request (service_request_id),
    INDEX idx_document (document_id),
    INDEX idx_status (status),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_request_id) REFERENCES service_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (document_id) REFERENCES document_requirements(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add columns to service_requests if not exists (for document tracking)
ALTER TABLE service_requests 
ADD COLUMN documents_verified BOOLEAN DEFAULT FALSE COMMENT 'All documents verified?',
ADD COLUMN verified_at TIMESTAMP NULL;
