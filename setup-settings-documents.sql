-- =====================================================
-- SETTINGS & DOCUMENTS TABLES - Database Setup
-- Required for settings management and document uploads
-- =====================================================

USE sans_digital_db;

-- Create settings table
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE COMMENT 'Setting identifier',
    setting_value TEXT NULL COMMENT 'Setting value',
    description VARCHAR(255) NULL COMMENT 'Setting description',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create documents table
CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL COMMENT 'Reference to users table',
    document_type VARCHAR(50) DEFAULT 'general' COMMENT 'Type: aadhar, pan, photo, etc.',
    file_path VARCHAR(500) NOT NULL COMMENT 'Relative path to file',
    file_name VARCHAR(255) NOT NULL COMMENT 'Original filename',
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_customer_id (customer_id),
    INDEX idx_document_type (document_type),
    
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO settings (setting_key, setting_value, description) VALUES
('site_name', 'SANS DIGITAL WORKS', 'Website name'),
('primary_color', '#667eea', 'Primary theme color'),
('secondary_color', '#764ba2', 'Secondary theme color'),
('maintenance_mode', '0', 'Enable/disable maintenance mode (0=off, 1=on)'),
('contact_phone', '9327830280', 'Contact phone number'),
('contact_email', 'sansdigitalworks@gmail.com', 'Contact email address'),
('whatsapp_number', '919327830280', 'WhatsApp number for reminders'),
('registration_fee', '50', 'Default registration fee in INR'),
('currency_symbol', '₹', 'Currency symbol'),
('timezone', 'Asia/Kolkata', 'Server timezone')
ON DUPLICATE KEY UPDATE setting_value = setting_value;

-- Verify tables created
SHOW TABLES LIKE 'settings';
SHOW TABLES LIKE 'documents';

-- Show default settings
SELECT * FROM settings ORDER BY setting_key;

-- =====================================================
-- End of Settings & Documents Setup
-- =====================================================
