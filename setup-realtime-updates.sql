-- =====================================================
-- REAL-TIME UPDATE SYSTEM - Database Setup
-- Creates tables for notifications and activity logging
-- =====================================================

USE sans_digital_db;

-- Create notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50) NOT NULL COMMENT 'Type: new_customer, customer_login, form_submission, etc.',
    title VARCHAR(255) NOT NULL COMMENT 'Notification title',
    message TEXT NOT NULL COMMENT 'Notification message',
    user_id INT NULL COMMENT 'Related user ID',
    admin_id INT NULL COMMENT 'Target admin ID (NULL = all admins)',
    metadata JSON NULL COMMENT 'Additional data in JSON format',
    is_read TINYINT(1) DEFAULT 0 COMMENT '0 = unread, 1 = read',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    INDEX idx_type (type),
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create activity log table
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL COMMENT 'User who performed action',
    admin_id INT NULL COMMENT 'Admin who performed action',
    action VARCHAR(100) NOT NULL COMMENT 'Action performed',
    details TEXT NULL COMMENT 'Additional details',
    ip_address VARCHAR(45) NULL COMMENT 'IP address',
    user_agent VARCHAR(255) NULL COMMENT 'Browser user agent',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_admin_id (admin_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add last_login column to users if not exists
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS last_login TIMESTAMP NULL COMMENT 'Last login timestamp' AFTER updated_at;

-- Create index for last_login
CREATE INDEX IF NOT EXISTS idx_last_login ON users(last_login);

-- =====================================================
-- Sample Notifications for Testing
-- =====================================================

INSERT INTO notifications (type, title, message, user_id, is_read, created_at)
SELECT 'new_customer', 'New Customer Registered', 'Akash Mehta has just registered', 1, 0, NOW()
WHERE NOT EXISTS (SELECT 1 FROM notifications WHERE user_id = 1 AND type = 'new_customer');

INSERT INTO notifications (type, title, message, user_id, is_read, created_at)
SELECT 'customer_login', 'Customer Login', 'Priya Sharma just logged in', 2, 0, NOW()
WHERE NOT EXISTS (SELECT 1 FROM notifications WHERE user_id = 2 AND type = 'customer_login');

-- =====================================================
-- Verify Tables Created
-- =====================================================

SELECT 
    TABLE_NAME,
    TABLE_ROWS,
    CREATE_TIME
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = 'sans_digital_db'
AND TABLE_NAME IN ('notifications', 'activity_log')
ORDER BY TABLE_NAME;

-- Show columns in notifications table
DESCRIBE notifications;

-- Show columns in activity_log table
DESCRIBE activity_log;

-- =====================================================
-- Create View for Recent Activities
-- =====================================================

CREATE OR REPLACE VIEW vw_recent_activities AS
SELECT 
    al.id,
    al.user_id,
    u.name as user_name,
    u.email as user_email,
    al.action,
    al.details,
    al.ip_address,
    al.created_at
FROM activity_log al
LEFT JOIN users u ON al.user_id = u.id
ORDER BY al.created_at DESC
LIMIT 50;

-- =====================================================
-- End of Real-Time Update System Setup
-- =====================================================
