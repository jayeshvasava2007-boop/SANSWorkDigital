-- =====================================================
-- SDW SaaS Upgrade - Additional Tables
-- Multi-Admin, Wallet, Commission System
-- =====================================================

USE sans_digital_db;

-- =====================================================
-- Table: sub_admins (Shop/Branch Admins)
-- =====================================================
CREATE TABLE IF NOT EXISTS sub_admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    shop_name VARCHAR(150),
    shop_address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    role ENUM('super_admin', 'admin', 'staff') DEFAULT 'admin',
    commission_rate DECIMAL(5, 2) DEFAULT 0.00 COMMENT 'Commission percentage',
    is_active BOOLEAN DEFAULT TRUE,
    wallet_balance DECIMAL(10, 2) DEFAULT 0.00,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: wallets (Balance Management)
-- =====================================================
CREATE TABLE IF NOT EXISTS wallets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('user', 'admin', 'sub_admin') NOT NULL,
    user_id INT NOT NULL,
    balance DECIMAL(10, 2) DEFAULT 0.00,
    total_recharged DECIMAL(10, 2) DEFAULT 0.00,
    total_spent DECIMAL(10, 2) DEFAULT 0.00,
    last_transaction_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user (user_type, user_id),
    INDEX idx_balance (balance)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: transactions (Wallet History)
-- =====================================================
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    wallet_id INT NOT NULL,
    transaction_type ENUM('credit', 'debit') NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    balance_after DECIMAL(10, 2) NOT NULL,
    description TEXT,
    reference_type ENUM('recharge', 'service_booking', 'commission', 'refund', 'penalty') NULL,
    reference_id INT NULL,
    payment_id VARCHAR(100) NULL,
    remarks TEXT,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (wallet_id) REFERENCES wallets(id) ON DELETE CASCADE,
    INDEX idx_wallet (wallet_id),
    INDEX idx_type (transaction_type),
    INDEX idx_reference (reference_type, reference_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: commissions (Profit Tracking)
-- =====================================================
CREATE TABLE IF NOT EXISTS commissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_request_id INT NOT NULL,
    admin_id INT NOT NULL COMMENT 'Who earned commission',
    commission_amount DECIMAL(10, 2) NOT NULL,
    commission_rate DECIMAL(5, 2) NOT NULL COMMENT 'Percentage applied',
    service_fees DECIMAL(10, 2) NOT NULL,
    platform_fees DECIMAL(10, 2) NOT NULL COMMENT 'Your platform cut',
    status ENUM('pending', 'credited', 'cancelled') DEFAULT 'pending',
    credited_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_request_id) REFERENCES service_requests(id) ON DELETE CASCADE,
    INDEX idx_admin (admin_id),
    INDEX idx_status (status),
    INDEX idx_request (service_request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Update existing tables
-- =====================================================

-- Add processed_by_sub_admin to service_requests
ALTER TABLE service_requests 
ADD COLUMN processed_by_sub_admin INT NULL AFTER admin_id,
ADD COLUMN wallet_used BOOLEAN DEFAULT FALSE COMMENT 'Was wallet used for payment',
ADD COLUMN commission_deducted DECIMAL(10, 2) DEFAULT 0.00,
ADD INDEX idx_sub_admin (processed_by_sub_admin);

-- Add invoice fields
ALTER TABLE service_requests
ADD COLUMN invoice_generated BOOLEAN DEFAULT FALSE,
ADD COLUMN invoice_path VARCHAR(255) NULL;

-- Add service image for better display
ALTER TABLE servicesand
ADD COLUMN service_image VARCHAR(255) NULL AFTER description,
ADD COLUMN commission_percentage DECIMAL(5, 2) DEFAULT 0.00 COMMENT 'Default commission for this service';

-- =====================================================
-- Insert default data
-- =====================================================

-- Create default super admin (if not exists)
INSERT INTO sub_admins (username, password_hash, full_name, email, role, commission_rate, is_active)
SELECT 'superadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@sansdigitalwork.com', 'super_admin', 0.00, TRUE
WHERE NOT EXISTS (SELECT 1 FROM sub_admins WHERE username = 'superadmin');

-- Insert sample services with commission
UPDATE servicesand SET commission_percentage = 10.00 WHERE status = 'active';

-- =====================================================
-- Views for Analytics
-- =====================================================

-- Daily Revenue View
CREATE OR REPLACE VIEW daily_revenue AS
SELECT 
    DATE(created_at) as date,
    COUNT(*) as total_applications,
    SUM(CASE WHEN payment_status = 'success' THEN fees + registration_fees ELSE 0 END) as total_revenue,
    SUM(commission_deducted) as total_commission_paid
FROM service_requests
GROUP BY DATE(created_at)
ORDER BY date DESC;

-- Monthly Performance View
CREATE OR REPLACE VIEW monthly_performance AS
SELECT 
    DATE_FORMAT(created_at, '%Y-%m') as month,
    COUNT(*) as total_applications,
    SUM(CASE WHEN payment_status = 'success' THEN fees + registration_fees ELSE 0 END) as total_revenue,
    AVG(fees + registration_fees) as average_order_value
FROM service_requests
GROUP BY DATE_FORMAT(created_at, '%Y-%m')
ORDER BY month DESC;
