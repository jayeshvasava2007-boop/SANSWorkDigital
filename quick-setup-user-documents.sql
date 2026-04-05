-- Quick Setup for User Documents Table
-- Run this in phpMyAdmin to fix the error

USE sans_digital_db;

-- Create user_documents table
CREATE TABLE IF NOT EXISTS user_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    service_request_id INT NOT NULL,
    document_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255),
    file_path VARCHAR(500) NOT NULL DEFAULT 'uploads/documents/',
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_remark TEXT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    verified_at TIMESTAMP NULL,
    verified_by INT,
    INDEX idx_user (user_id),
    INDEX idx_service_request (service_request_id),
    INDEX idx_document (document_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add documents_verified column to service_requests if not exists
ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS documents_verified BOOLEAN DEFAULT FALSE;

ALTER TABLE service_requests 
ADD COLUMN IF NOT EXISTS verified_at TIMESTAMP NULL;

-- Verify table was created
SHOW TABLES LIKE 'user_documents';
